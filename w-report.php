<?php


/**
 * Plugin Name: WP Report Web
 * Description: 
 * Version: 1.0.1
 * Author: Long Huynh
 */

if (!defined('ABSPATH')) exit;

define('LARK_WEBHOOK', 'https://open.larksuite.com/open-apis/bot/v2/hook/'); // 26381d2c-0b20-4d0c-aab2-f0db024f2ebf
define('LARK_SECRET', '');
define('PLUGIN_UPDATE_SECRET', 'CHANGE_ME');
define('EST_WF_SCAN_STALE', 15 * MINUTE_IN_SECONDS);
define('EST_WF_SCAN_TIMEOUT', 2 * HOUR_IN_SECONDS);
define('EST_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EST_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('EST_MAINTENANCE_API_URL_DEFAULT', 'https://enosta-tool.vercel.app');

require_once plugin_dir_path(__FILE__) . 'helper.php';
require_once plugin_dir_path(__FILE__) . 'class-plugins.php';
require_once plugin_dir_path(__FILE__) . 'class-setting.php';
require_once  plugin_dir_path(__FILE__)  . 'class-plugin-updater.php';

// Trang admin "chạy thử" module quét malware tự viết. KHÔNG đụng tới check_speed,
// check_broken_links, check_seo_analytics hay bất kỳ step/cron weekly-monthly nào — xem
// comment đầu file malware-scan/admin-test-page.php để biết phạm vi cô lập cụ thể.
require_once plugin_dir_path(__FILE__) . 'malware-scan/admin-test-page.php';

/**
 * 🔥 Run when plugin is ACTIVATED
 */
register_activation_hook(__FILE__, 'est_plugin_activate');
function est_plugin_activate()
{

    add_option('est_redirect_install_plugins', true);

    if (get_option('maintenance_log') === false) {
        add_option('maintenance_log', []);
    }
}

/**
 * 🔥 Run when plugin is DEACTIVATED (optional)
 */
register_deactivation_hook(__FILE__, 'est_plugin_deactivate');
function est_plugin_deactivate()
{
    delete_option('maintenance_log');
}

add_action('admin_init', 'est_redirect_after_activation');
function est_redirect_after_activation()
{
    if (!get_option('est_redirect_install_plugins')) {
        return;
    }

    delete_option('est_redirect_install_plugins');

    if (isset($_GET['activate-multi'])) {
        return;
    }

    wp_safe_redirect(admin_url('admin.php?page=est-required-plugins'));
    exit;
}

/**
 * 
 */
register_activation_hook(__FILE__, 'est_create_backup_table');
// Bump mỗi khi schema của maintenance_logs/maintenance_backups đổi, để est_maybe_upgrade_db()
// chạy lại dbDelta() trên các site đã cài từ trước (không chỉ lúc activate plugin lần đầu).
define('EST_DB_SCHEMA_VERSION', 2);
add_action('plugins_loaded', 'est_maybe_upgrade_db');
function est_maybe_upgrade_db()
{
    if ((int) get_option('est_db_schema_version', 0) >= EST_DB_SCHEMA_VERSION) {
        return;
    }
    est_create_backup_table();
    update_option('est_db_schema_version', EST_DB_SCHEMA_VERSION, false);
}
function est_create_backup_table()
{
    global $wpdb;

    $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table_backups = $wpdb->prefix . 'maintenance_backups';
    $sql_backups = "CREATE TABLE $table_backups (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        file_path TEXT NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        type VARCHAR(50) DEFAULT 'full',
        status VARCHAR(20) DEFAULT 'success',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";
    dbDelta($sql_backups);

    // `step` (key ổn định: speed, broken_links, permission...) và `message` (chi tiết kết quả,
    // ví dụ điểm PageSpeed mobile/desktop) được thêm cho mọi step ghi log, không chỉ Speed.
    // dbDelta tự ALTER thêm cột này trên các site đã có bảng maintenance_logs từ trước.
    $table_logs = $wpdb->prefix . 'maintenance_logs';
    $sql_logs = "CREATE TABLE $table_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        step VARCHAR(50) DEFAULT '',
        action VARCHAR(255) NOT NULL,
        status VARCHAR(20) DEFAULT 'success',
        message LONGTEXT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_status (status),
        KEY idx_step (step),
        KEY idx_created_at (created_at)
    ) $charset_collate;";
    dbDelta($sql_logs);
}

/**
 * Ghi 1 dòng vào bảng {prefix}maintenance_logs — cùng bảng mà các step bảo trì khác
 * (permission, clean_database, update_plugin...) đang dùng.
 *
 * @param string $action  Tiêu đề ngắn hiển thị trong log (bắt buộc, giữ tương thích với các
 *                        lệnh gọi est_add_log($action, $status) có sẵn).
 * @param string $status  success | error
 * @param string $message Chi tiết đầy đủ của lần ghi (tùy chọn); rỗng nếu không truyền.
 * @param string $step    Key ổn định của step (speed, broken_links...), rỗng nếu không truyền.
 */
function est_add_log($action, $status = 'success', $message = '', $step = '')
{
    global $wpdb;

    $table = $wpdb->prefix . 'maintenance_logs';

    $data = array(
        'step'    => $step,
        'action'  => $action,
        'status'  => $status,
        'message' => $message,
    );

    return $wpdb->insert($table, $data);
}

function est_get_logs($limit = 50, $status = '')
{
    global $wpdb;

    $table = $wpdb->prefix . 'maintenance_logs';
    $where = '';

    if (!empty($status)) {
        $where = $wpdb->prepare(" WHERE status = %s", $status);
    }

    $sql = "SELECT * FROM $table $where ORDER BY created_at DESC LIMIT %d";
    return $wpdb->get_results($wpdb->prepare($sql, $limit));
}

function est_log_backup($file_path, $file_name, $type = 'full', $status = 'success')
{
    global $wpdb;

    $wpdb->insert(
        $wpdb->prefix . 'maintenance_backups',
        [
            'file_path' => $file_path,
            'file_name' => $file_name,
            'type'      => $type,
            'status'    => $status,
            'created_at' => current_time('mysql'),
        ],
        ['%s', '%s', '%s', '%s', '%s']
    );
}

// Thêm link Settings vào trang plugin
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {

    $settings_link = '<a href="/wp-admin/tools.php?page=est-required-plugins">Settings</a>';
    array_unshift($links, $settings_link);

    return $links;
});


/**
 * Handle delete backup file or restore site
 */
add_action('wp_ajax_est_backup_action', 'est_backup_action_handler');
function est_backup_action_handler()
{
    if (!current_user_can('manage_options')) {
        wp_send_json([
            'success' => false,
            'message' => 'Permission denied'
        ]);
    }

    $backup_id = intval($_POST['backup_id'] ?? 0);
    $action    = sanitize_text_field($_POST['backup_action'] ?? '');

    if (!$backup_id || !in_array($action, ['restore', 'delete'], true)) {
        wp_send_json([
            'success' => false,
            'message' => 'Invalid request'
        ]);
    }

    if ($action === 'delete') {
        $res = est_delete_backup($backup_id);
    }

    if ($action === 'restore') {
        $res = est_restore_backup($backup_id);
    }

    wp_send_json($res);
}

/**
 * Redirect sang trang Settings sau khi active plugin
 */
add_action('activated_plugin', function ($plugin) {

    if ($plugin === plugin_basename(__FILE__)) {
        if (!isset($_GET['activate-multi'])) {
            wp_safe_redirect(
                admin_url('admin.php?page=est-maintenance')
            );
            exit;
        }
    }
});

/**
 * Giờ hiện tại theo giờ Việt Nam (Asia/Ho_Chi_Minh), không phụ thuộc timezone của site.
 * Dùng cho mọi mốc thời gian hiển thị trong log/timeline.
 */
function est_vn_now($format = 'Y-m-d H:i:s')
{
    return wp_date($format, time(), new DateTimeZone('Asia/Ho_Chi_Minh'));
}

function est_get_maintenance_log()
{
    $log = get_option('maintenance_log', []);
    return is_array($log) ? $log : [];
}

function est_add_maintenance_step($step, $status, $message = '', $title = "")
{
    $log = est_get_maintenance_log();

    if (empty($log)) {
        return;
    }

    $log['steps'][] = [
        'step'    => $step,
        'title'   => $title,
        'status'  => (bool) $status,
        'message' => $message,
        'time'    => est_vn_now(),
    ];

    update_option('maintenance_log', $log, false);

    // Thời gian chạy của bước (mốc bắt đầu do est_run_step / est_step_begin ghi).
    $started  = get_option('maintenance_step_started', []);
    $duration = '';
    if (is_array($started) && !empty($started[$step])) {
        $duration = ' (' . est_format_duration(time() - (int) $started[$step]) . ')';
    }

    est_timeline(
        ($status ? 'Hoàn thành: ' : 'Lỗi: ') . ($title ?: $step) . $duration,
        $status ? 'success' : 'error',
        false,
        est_message_to_details($message)
    );
}

/**
 * Tách message nhiều dòng của một bước thành danh sách chi tiết cho timeline.
 *
 * @return string[]
 */
function est_message_to_details($message)
{
    $lines = preg_split('/\r\n|\r|\n/', (string) $message);
    $lines = array_map(function ($line) {
        return trim(preg_replace('/^\s*-\s*/', '', $line));
    }, $lines);

    return array_values(array_filter($lines, 'strlen'));
}

function est_format_duration($seconds)
{
    $seconds = max(0, (int) $seconds);
    if ($seconds < 60) {
        return $seconds . 's';
    }
    return floor($seconds / 60) . 'm ' . ($seconds % 60) . 's';
}

/**
 * Ghi mốc "đang làm" của một bước và lưu thời điểm bắt đầu để tính thời gian chạy.
 */
function est_step_begin($step, $label)
{
    $started = get_option('maintenance_step_started', []);
    if (!is_array($started)) {
        $started = [];
    }
    $started[$step] = time();
    update_option('maintenance_step_started', $started, false);

    est_timeline($label);
}

/**
 * Chạy một bước bảo trì: ghi mốc bắt đầu, bắt mọi exception/error để timeline chỉ rõ
 * lỗi ở file:dòng nào, rồi ghi kết quả vào maintenance_log.
 *
 * @param string   $step     key của bước (backup_website, update_plugin...)
 * @param string   $title    tên hiển thị trong báo cáo
 * @param string   $label    dòng "đang làm" trên timeline
 * @param callable $callback trả về ['status' => bool, 'message' => string]
 * @return array
 */
function est_run_step($step, $title, $label, callable $callback)
{
    est_step_begin($step, $label);

    try {
        $result = call_user_func($callback);
    } catch (\Throwable $e) {
        $result = [
            'status'  => false,
            'message' => sprintf(
                '- Exception: %s (%s:%d)',
                $e->getMessage(),
                str_replace(ABSPATH, '', $e->getFile()),
                $e->getLine()
            ),
        ];
    }

    if (!is_array($result)) {
        $result = ['status' => false, 'message' => '- Step returned no result'];
    }

    est_add_maintenance_step(
        $step,
        $result['status'] ?? false,
        $result['message'] ?? '',
        $title
    );

    return $result;
}

/**
 * Ghi lỗi PHP nghiêm trọng (hết memory, timeout, fatal) vào timeline.
 * Không có hàm này thì job chết im lặng và timeline dừng ở bước đang dở.
 */
function est_register_fatal_logger()
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    register_shutdown_function(function () {
        $error = error_get_last();
        if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        $log = est_get_maintenance_log();
        if (($log['status'] ?? '') !== 'running') {
            return;
        }

        est_timeline(
            'Lỗi nghiêm trọng, tiến trình bị dừng',
            'error',
            false,
            [sprintf(
                '%s (%s:%d)',
                $error['message'],
                str_replace(ABSPATH, '', $error['file']),
                $error['line']
            )]
        );

        $log['status'] = 'failed';
        update_option('maintenance_log', $log, false);
    });
}

/**
 * Timeline thời gian thực của lần chạy cron hiện tại (option `maintenance_timeline`).
 * Ghi ngay vào DB sau mỗi mốc nên trang admin đọc được trong lúc job đang chạy.
 *
 * @param string $message
 * @param string $level   info | success | error | done
 * @param bool     $dedupe  bỏ qua nếu dòng cuối trùng nội dung (tránh spam khi polling scan)
 * @param string[] $details các dòng chi tiết hiển thị bên dưới (plugin nào, file nào, lỗi gì)
 */
function est_timeline($message, $level = 'info', $dedupe = false, $details = [])
{
    $items = get_option('maintenance_timeline', []);
    if (!is_array($items)) {
        $items = [];
    }

    if ($dedupe && !empty($items) && end($items)['message'] === $message) {
        return;
    }

    $item = [
        'time'    => est_vn_now(),
        'level'   => $level,
        'message' => $message,
    ];

    $details = array_values(array_filter(array_map('strval', (array) $details), 'strlen'));
    if (!empty($details)) {
        $item['details'] = array_slice($details, 0, 50);
    }

    $items[] = $item;

    // Giới hạn kích thước để option không phình to.
    update_option('maintenance_timeline', array_slice($items, -200), false);
}

function est_timeline_reset()
{
    update_option('maintenance_timeline', [], false);
}

/**
 * Đánh dấu lần chạy đã xong để UI ngừng polling.
 */
function est_finish_run()
{
    $log = est_get_maintenance_log();
    if (empty($log)) {
        return;
    }

    $log['status'] = 'completed';
    update_option('maintenance_log', $log, false);

    // Tổng kết: bước nào thành công, bước nào lỗi.
    $steps   = $log['steps'] ?? [];
    $failed  = [];
    foreach ($steps as $step) {
        if (empty($step['status'])) {
            $failed[] = 'Lỗi: ' . ($step['title'] ?: $step['step']);
        }
    }
    $ok = count($steps) - count($failed);

    $started = get_option('maintenance_time_run_start');
    $total   = $started ? ' trong ' . est_format_duration(time() - (int) $started) : '';

    est_timeline(
        sprintf('Hoàn tất bảo trì%s: %d/%d bước thành công', $total, $ok, count($steps)),
        empty($failed) ? 'done' : 'error',
        false,
        $failed
    );
}

/**
 * HTML danh sách timeline (dùng cho lần render đầu và AJAX polling).
 */
function est_render_timeline_html()
{
    $items = get_option('maintenance_timeline', []);
    if (!is_array($items)) {
        $items = [];
    }

    if (empty($items)) {
        return '<p style="color:#777;">Chưa có lần chạy nào.</p>';
    }

    $icons = ['info' => '⏳', 'success' => '✅', 'error' => '❌', 'done' => '🏁'];

    $html = '<ul style="margin:0;padding:0;list-style:none;">';
    foreach ($items as $item) {
        $level = $item['level'] ?? 'info';
        $color = $level === 'error' ? '#b32d2e' : ($level === 'success' || $level === 'done' ? '#1a7f37' : '#1d2327');
        $details_html = '';
        if (!empty($item['details']) && is_array($item['details'])) {
            $details_html = '<ul style="margin:4px 0 0 92px;padding:0;list-style:disc;font-size:12px;">';
            foreach ($item['details'] as $detail) {
                // Dòng chi tiết có dấu hiệu lỗi được tô đỏ để dễ thấy cái nào hỏng.
                $is_bad = preg_match('/fail|error|lỗi|invalid|not |cannot|missing|exception|\(HTTP|recommended/i', $detail);
                $details_html .= sprintf(
                    '<li style="color:%s;">%s</li>',
                    $is_bad ? '#b32d2e' : '#50575e',
                    esc_html($detail)
                );
            }
            $details_html .= '</ul>';
        }

        $html .= sprintf(
            '<li style="padding:6px 0;border-bottom:1px solid #f0f0f1;color:%s;"><code style="margin-right:8px;">%s</code>%s %s%s</li>',
            esc_attr($color),
            esc_html(substr($item['time'] ?? '', 11)),
            $icons[$level] ?? '•',
            esc_html($item['message'] ?? ''),
            $details_html
        );
    }
    $html .= '</ul>';

    return $html;
}

add_action('wp_ajax_est_get_timeline', function () {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Permission denied'], 403);
    }

    $log = est_get_maintenance_log();

    wp_send_json_success([
        'running' => ($log['status'] ?? '') === 'running',
        'html'    => est_render_timeline_html(),
    ]);
});

require_once plugin_dir_path(__FILE__) . 'class-weekly.php';
require_once plugin_dir_path(__FILE__) . 'class-month.php';
require_once plugin_dir_path(__FILE__) . 'class-middle-year.php';

/**
 * Chuyển tiếp sau khi bước check_security xong: weekly gửi báo cáo, monthly chạy tiếp các bước tháng.
 * Giống phần cuối của est_scan_done() (Wordfence đã bỏ, bản cũ backup ở backup/wordfence-security-step/).
 */
function est_security_scan_finish()
{
    $is_scan = est_get_schedule();
    $type = $is_scan['type'] ?? '';

    if ($type === 'weekly') {
        est_report();
    }

    if ($type === 'monthly') {
        $month = new Month();
        $month->run();
    }
}

/**
 * Start job
 */
function est_start_scan()
{

    $schedule = est_get_schedule();

    if (empty($schedule)) return;

    // Chỉ xóa timeline/log cũ khi hôm nay thật sự là ngày bảo trì.
    est_timeline_reset();
    update_option('maintenance_step_started', [], false);
    update_option('maintenance_time_run_start', time(), false);
    update_option('maintenance_speed_history', [], false);
    // Dọn lịch kiểm tra Wordfence cũ (nếu còn sót từ phiên bản trước).
    wp_clear_scheduled_hook('est_scan_monitor');
    est_register_fatal_logger();

    est_timeline(
        'Cron kích hoạt: bắt đầu bảo trì ' . ($schedule['type'] === 'monthly' ? 'tháng' : 'hằng tuần'),
        'info',
        false,
        [
            'Site: ' . home_url('/'),
            'WordPress ' . get_bloginfo('version') . ', PHP ' . PHP_VERSION,
            'Memory limit: ' . ini_get('memory_limit') . ', max_execution_time: ' . ini_get('max_execution_time') . 's',
        ]
    );

    update_option('maintenance_log', [
        'action'   => $schedule['type'], // weekly | monthly
        'status'   => 'running',
        'last_run' => est_vn_now(),
        'steps'    => [],
    ], false);

    $weekly = new Weekly();
    $weekly->run();
}

/**
 * Đọc và parse date + time từ option 'maintenance_options'
 *
 * @return array [year, month, day, hour, minute, second]
 */
function lp_cron_get_datetime_from_options()
{
    $options = get_option('maintenance_options', array());

    $date = isset($options['date']) ? trim((string) $options['date']) : '';
    $time = isset($options['time']) ? trim((string) $options['time']) : '';

    // --- Parse date "Y-m-d" ---
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $date, $dm)) {
        $year  = (int) $dm[1];
        $month = (int) $dm[2];
        $day   = (int) $dm[3];
    } else {
        // Fallback: ngày hôm nay theo giờ VN
        $vn_tz = new DateTimeZone('Asia/Ho_Chi_Minh');
        $now   = new DateTime('now', $vn_tz);
        $year  = (int) $now->format('Y');
        $month = (int) $now->format('n');
        $day   = (int) $now->format('j');
    }

    // --- Parse time "H:i:s" hoặc "H:i" ---
    if (preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $time, $tm)) {
        $hour   = (int) $tm[1];
        $minute = (int) $tm[2];
        $second = isset($tm[3]) ? (int) $tm[3] : 0;
    } else {
        $hour   = 0;
        $minute = 0;
        $second = 0;
    }

    // --- Validate ---
    $year   = max(1970, min(2099, $year));
    $month  = max(1,    min(12,   $month));
    $day    = max(1,    min(31,   $day));
    $hour   = max(0,    min(23,   $hour));
    $minute = max(0,    min(59,   $minute));
    $second = max(0,    min(59,   $second));

    return array($year, $month, $day, $hour, $minute, $second);
}


/**
 * Lấy signature hiện tại của option (để phát hiện thay đổi)
 *
 * @return string
 */
function lp_cron_get_option_signature()
{
    $options = get_option('maintenance_options', array());
    $date    = isset($options['date']) ? (string) $options['date'] : '';
    $time    = isset($options['time']) ? (string) $options['time'] : '';
    return $date . '|' . $time;
}


/**
 * Tính timestamp UTC cho lần chạy tiếp theo
 *
 * @return int
 */
function lp_cron_get_next_run_timestamp()
{
    list($year, $month, $day, $hour, $minute, $second) = lp_cron_get_datetime_from_options();

    $vn_tz = new DateTimeZone('Asia/Ho_Chi_Minh');
    $now   = new DateTime('now', $vn_tz);

    // Tạo target = date + time từ option
    $target = new DateTime('now', $vn_tz);
    $target->setDate($year, $month, $day);
    $target->setTime($hour, $minute, $second);

    // Nếu target đã qua → chuyển sang NGÀY MAI, giữ nguyên giờ
    if ($target <= $now) {
        $target = new DateTime('tomorrow', $vn_tz);
        $target->setTime($hour, $minute, $second);
    }

    return $target->getTimestamp();
}


/**
 * =====================================================
 * PHẦN 2: CALLBACK — code chạy khi cron kích hoạt
 * =====================================================
 */

add_action('lp_cron_hook', 'lp_cron_function');

function lp_cron_function()
{
    // --- Lock tránh chạy trùng (WP-Cron có thể trigger nhiều lần) ---
    if (get_transient('lp_cron_running')) {
        est_timeline('Bỏ qua: một tiến trình cron khác đang chạy', 'error', true);
        return;
    }

    set_transient('lp_cron_running', 1, 5 * MINUTE_IN_SECONDS);

    $vn_tz   = new DateTimeZone('Asia/Ho_Chi_Minh');
    $vn_time = wp_date('Y-m-d H:i:s', time(), $vn_tz);

    lp_cron_update_option_date_to_next_run();

    est_start_scan();

    delete_transient('lp_cron_running');
}


/**
 * Cập nhật maintenance_options['date'] thành ngày chạy kế tiếp
 * (ngày mai theo giờ VN, giữ nguyên 'time')
 *
 * @return void
 */
function lp_cron_update_option_date_to_next_run()
{
    $options = get_option('maintenance_options', array());

    $vn_tz = new DateTimeZone('Asia/Ho_Chi_Minh');

    // Lấy giờ từ option (giữ nguyên)
    $time = isset($options['time']) ? trim((string) $options['time']) : '';

    if (preg_match('/^(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?$/', $time, $tm)) {
        $hour = (int) $tm[1];
        $min  = (int) $tm[2];
        $sec  = isset($tm[3]) ? (int) $tm[3] : 0;

        // Chuẩn hoá lại time thành "H:i:s"
        $options['time'] = sprintf('%02d:%02d:%02d', $hour, $min, $sec);
    } else {
        // Fallback: giờ hiện tại VN
        $now  = new DateTime('now', $vn_tz);
        $hour = (int) $now->format('G');
        $min  = (int) $now->format('i');
        $sec  = (int) $now->format('s');

        $options['time'] = sprintf('%02d:%02d:%02d', $hour, $min, $sec);
    }

    // Ngày mai theo giờ VN
    $tomorrow = new DateTime('tomorrow', $vn_tz);
    $tomorrow->setTime($hour, $min, $sec);

    // Ghi lại date mới (Y-m-d)
    $options['date'] = $tomorrow->format('Y-m-d');

    update_option('maintenance_options', $options);
}


/**
 * =====================================================
 * PHẦN 3: ĐĂNG KÝ VÀ RESET CRON
 * =====================================================
 */

add_action('init', 'lp_cron_maybe_schedule');

function lp_cron_maybe_schedule()
{
    $current_signature = lp_cron_get_option_signature();
    $stored_signature  = get_option('lp_cron_signature', '');
    $scheduled_ts      = wp_next_scheduled('lp_cron_hook');

    // --- Kiểm tra xem có cần đăng ký lại không ---
    $need_reschedule = false;

    // Trường hợp 1: chưa có cron
    if (! $scheduled_ts) {
        $need_reschedule = true;
    }
    // Trường hợp 2: option thay đổi
    elseif ($current_signature !== $stored_signature) {
        $need_reschedule = true;
    }
    // KHÔNG kiểm tra lệch timestamp nữa:
    // - callback tự update option date sau khi chạy
    // - signature sẽ đổi → init kế tiếp tự reschedule

    if (! $need_reschedule) {
        return;
    }

    // --- Xóa sạch tất cả event cũ của hook này ---
    lp_cron_unschedule_all();

    // --- Đăng ký lại với timestamp mới ---
    $expected_ts = lp_cron_get_next_run_timestamp();

    wp_schedule_event(
        $expected_ts,
        'daily',
        'lp_cron_hook'
    );

    // --- Lưu signature mới ---
    update_option('lp_cron_signature', $current_signature);
}


/**
 * Hủy toàn bộ event của cron hook
 */
function lp_cron_unschedule_all()
{
    $ts = wp_next_scheduled('lp_cron_hook');
    while ($ts) {
        wp_unschedule_event($ts, 'lp_cron_hook');
        $ts = wp_next_scheduled('lp_cron_hook');
    }
}

add_action('plugins_loaded', function () {
    new Lp_Report_Updater(__FILE__);
});
