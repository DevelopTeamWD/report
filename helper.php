<?php

/**
 * Gọi API của app "maintenance" (Next.js, d:\develop\maintenance). URL gốc được cấu hình ở
 * Settings → Maintenance API URL (Tools → EST Maintenance), mặc định là deployment public
 * EST_MAINTENANCE_API_URL_DEFAULT, không cần API key. Nếu URL bị tắt (lưu rỗng có chủ đích),
 * trả về ['ok' => false, 'error' => 'not_configured'] để các hàm check_* có thể bỏ qua êm.
 *
 * @param string $path  đường dẫn route, ví dụ '/api/' hoặc '/api/check/broken-links'
 * @param array  $query tham số query, ví dụ ['url' => home_url('/')]
 * @param array  $args  override cho wp_remote_get (timeout, ...)
 * @return array ['ok' => bool, 'status' => int, 'data' => array|null, 'error' => string]
 */
function est_maintenance_api_get($path, $query = [], $args = [])
{
    $options = get_option('maintenance_options', []);
    $saved   = trim($options['maintenance_api_url'] ?? '');

    // Chưa từng lưu setting (site mới) → dùng URL mặc định public.
    // Lưu setting với giá trị rỗng có chủ đích ('') → tắt hẳn các tính năng gọi maintenance.
    $base = array_key_exists('maintenance_api_url', $options)
        ? $saved
        : EST_MAINTENANCE_API_URL_DEFAULT;

    if (empty($base)) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'not_configured'];
    }

    $endpoint = rtrim($base, '/') . $path;
    if (!empty($query)) {
        $endpoint = add_query_arg(array_map('rawurlencode', $query), $endpoint);
    }

    $response = wp_remote_get($endpoint, array_merge([
        'timeout'   => 120,
        'headers'   => ['Accept' => 'application/json'],
        'sslverify' => true,
    ], $args));

    if (is_wp_error($response)) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => $response->get_error_message()];
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    $body   = wp_remote_retrieve_body($response);
    $data   = json_decode($body, true);

    if ($status < 200 || $status >= 300) {
        $message = is_array($data) && !empty($data['message']) ? $data['message'] : ('HTTP ' . $status);
        return ['ok' => false, 'status' => $status, 'data' => $data, 'error' => $message];
    }

    if (!is_array($data)) {
        return ['ok' => false, 'status' => $status, 'data' => null, 'error' => 'Invalid JSON response'];
    }

    return ['ok' => true, 'status' => $status, 'data' => $data, 'error' => ''];
}

/**
 * Get scheduled
 */
function est_get_schedule()
{
    $options = get_option('maintenance_options', []);
    $today = isset($options['test']) && !empty($options['test'])
        ? $options['test']
        : date('Y-m-d');

    $year = date('Y', strtotime($today));

    $start = new DateTime("$year-01-01");
    // FIX: end phải là 01/01 năm sau để bao gồm 31/12
    $end   = new DateTime(($year + 1) . "-01-01");

    if ($start->format('N') != 4) {
        $start->modify('next thursday');
    }

    // Bước 1: đếm số thứ 5 của từng tháng
    $thursdaysPerMonth = [];
    $period = new DatePeriod($start, new DateInterval('P1W'), $end);
    foreach ($period as $date) {
        $m = $date->format('Y-m');
        $thursdaysPerMonth[$m] = ($thursdaysPerMonth[$m] ?? 0) + 1;
    }

    // Bước 2: gán type
    $result = [];
    $seenPerMonth = [];
    $period = new DatePeriod($start, new DateInterval('P1W'), $end);

    foreach ($period as $date) {
        $current  = clone $date;
        $monthKey = $current->format('Y-m');

        $seenPerMonth[$monthKey] = ($seenPerMonth[$monthKey] ?? 0) + 1;
        $isLast = $seenPerMonth[$monthKey] === $thursdaysPerMonth[$monthKey];

        $result[$current->format('Y-m-d')] = [
            'date'    => $current->format('Y-m-d'),
            'type'    => $isLast ? 'monthly' : 'weekly',
            'week'    => $current->format('W'),
            'month'   => $current->format('m'),
            'is_last' => $isLast,
        ];
    }

    return $result[$today] ?? [];
}

/**
 * Remove unnecessary files from the WordPress installation for security purposes.
 */
function est_remove_files()
{
    $files_to_remove = [
        ABSPATH . 'readme.html',
        ABSPATH . 'license.txt',
        ABSPATH . 'phpinfo.php',
        ABSPATH . 'wp-config-sample.php',
        ABSPATH . 'error_log',
        ABSPATH . '/wp-content/debug.log',
    ];

    foreach ($files_to_remove as $file) {
        if (file_exists($file)) {
            @unlink($file);

            est_add_log($file . ' file deleted', 'success');
        }
    }
}

/**
 * Disable auto update plugins
 */
function est_disable_auto_update_plugins($update, $item)
{
    return false;
}
add_filter('auto_update_plugin', 'est_disable_auto_update_plugins', 10, 2);

/**
 * Delete backup file
 */
function est_delete_backup($backup_id)
{
    global $wpdb;
    $table = $wpdb->prefix . 'maintenance_backups';

    $backup = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $backup_id),
        ARRAY_A
    );

    if (!$backup) {
        est_add_log('Backup not found', 'error');

        return [
            'success' => false,
            'message' => 'Backup not found'
        ];
    }

    if (file_exists($backup['file_path'])) {
        unlink($backup['file_path']);
    }

    $wpdb->delete($table, ['id' => $backup_id]);

    est_add_log('Backup deleted successfully', 'success');

    return [
        'success' => true,
        'message' => 'Backup deleted successfully'
    ];
}

/**
 * Restore WordPress backup
 * - Extract source files
 * - Restore database
 */
function est_restore_backup($backup_id)
{
    global $wpdb;

    // ===== BACKUP TABLE =====
    $table = $wpdb->prefix . 'maintenance_backups';

    // ===== GET BACKUP INFO =====
    $backup = $wpdb->get_row(
        $wpdb->prepare("SELECT * FROM $table WHERE id = %d", $backup_id),
        ARRAY_A
    );

    if (!$backup) {
        est_add_log('Backup record not found', 'error');

        return [
            'success' => false,
            'message' => '- Backup record not found'
        ];
    }

    $backup_file = $backup['file_path'];

    if (!file_exists($backup_file)) {
        est_add_log('Backup file not found', 'error');

        return [
            'success' => false,
            'message' => '- Backup file not found'
        ];
    }

    if (!class_exists('ZipArchive')) {
        est_add_log('ZipArchive not installed', 'error');

        return [
            'success' => false,
            'message' => '- ZipArchive not installed'
        ];
    }

    $zip = new ZipArchive();

    if ($zip->open($backup_file) !== true) {
        est_add_log('Cannot open backup file', 'error');

        return [
            'success' => false,
            'message' => '- Cannot open backup file'
        ];
    }

    $sql_file = null;

    // ===== EXTRACT SOURCE =====
    for ($i = 0; $i < $zip->numFiles; $i++) {

        $entry = $zip->getNameIndex($i);

        // detect database file
        if (preg_match('/\.sql$/', $entry)) {
            $sql_file = $entry;
            continue;
        }

        $dest = ABSPATH . $entry;

        // create directory
        if (substr($entry, -1) === '/') {

            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }

            continue;
        }

        $dir = dirname($dest);

        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        $content = $zip->getFromIndex($i);

        if ($content !== false) {
            file_put_contents($dest, $content);
        }
    }

    if (!$sql_file) {

        $zip->close();

        est_add_log('SQL file not found in backup', 'error');

        return [
            'success' => false,
            'message' => '- SQL file not found in backup'
        ];
    }

    // ===== EXTRACT SQL FILE =====
    $tmp_sql = WP_CONTENT_DIR . '/backups/tmp_restore.sql';

    file_put_contents(
        $tmp_sql,
        $zip->getFromName($sql_file)
    );

    $zip->close();

    // ===== RESTORE DATABASE =====
    $cmd = sprintf(
        'mysql --user=%s --password=%s --host=%s %s < %s',
        escapeshellarg(DB_USER),
        escapeshellarg(DB_PASSWORD),
        escapeshellarg(DB_HOST),
        escapeshellarg(DB_NAME),
        escapeshellarg($tmp_sql)
    );

    exec($cmd, $out, $result);

    unlink($tmp_sql);

    if ($result !== 0) {
        est_add_log('Database restore failed', 'error');

        return [
            'success' => false,
            'message' => '- Database restore failed'
        ];
    }

    if (file_exists($backup_file)) {
        unlink($backup_file);
    }

    est_add_log('Restore completed successfully', 'success');

    return [
        'success' => true,
        'message' => '- Restore completed successfully'
    ];
}

/**
 * Test mail
 */
function est_send_test_mail($to, $subject, $message)
{

    if (!function_exists('is_plugin_active')) {
        include_once(ABSPATH . 'wp-admin/includes/plugin.php');
    }

    $form_plugins = [
        'contact-form-7/wp-contact-form-7.php' => 'Contact Form 7',
        'woocommerce/woocommerce.php'          => 'WooCommerce',
        'wpforms-lite/wpforms.php'             => 'WPForms',
        'ninja-forms/ninja-forms.php'          => 'Ninja Forms',
    ];

    $active_forms = [];

    foreach ($form_plugins as $plugin => $name) {
        if (is_plugin_active($plugin)) {
            $active_forms[] = $name;
        }
    }

    if (empty($active_forms)) {
        return [
            'status' => true,
            'message' => "- No form plugin detected (CF7, WPForms, Woo...)"
        ];
    }

    if (!is_email($to)) {
        return [
            'status' => false,
            'message' => "- Invalid email address"
        ];
    }


    global $phpmailer;

    $headers = ['Content-Type: text/html; charset=UTF-8'];
    $subject .= " Site: " . home_url('/');

    $sent = wp_mail($to, $subject, $message, $headers);

    if ($sent) {
        return [
            'status' => true,
            'message' => "- Email sent successfully"
        ];
    }

    $error_message = 'Unknown error';
    if (isset($phpmailer) && !empty($phpmailer->ErrorInfo)) {
        $error_message = $phpmailer->ErrorInfo;
    }

    return [
        'status' => false,
        'message' => "- Email send failed: {$error_message}"
    ];
}

/**
 * Report email to client
 * Email report template 
 * @author Long Huynh
 */
function est_report_mail($tasks)
{
    $options = get_option('maintenance_options', []);
    $logs = get_option('maintenance_log');
    $to = $options['mail_report'] ? $options['mail_report'] : "";
    $mail_test = $options['mail_test'] ? $options['mail_test'] : "";
    $language = $options['language'] ? $options['language'] : "en";

    if (isset($logs['action']) && $logs['action'] === 'monthly') {

        if (empty($to)) {
            return false;
        }

        $subject = 'Website Maintenance Report - ' . current_time('M Y');
        $headers = ['Content-Type: text/html; charset=UTF-8'];

        ob_start();

        if ($language == 'en') {
            include plugin_dir_path(__FILE__) . '/templates/email-report.php';
        } else {
            include plugin_dir_path(__FILE__) . '/templates/email-report-vi.php';
        }

        $message = ob_get_clean();

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        $subject .= " Site: " . home_url('/');

        // Brevo API configuration
        $api_key = $options['token'];

        if (empty($api_key)) {
            return false;
        }

        $body = [
            'sender' => [
                'name' => 'Maintenance Report',
                'email' => 'services@enosta.com',
            ],
            'to' => [
                [
                    'email' => $to,
                ],
            ],
            'subject' => 'Website Maintenance',
            'htmlContent' => $message,
        ];

        if (!empty($mail_test)) {
            $body['to'][] = [
                'email' => $mail_test,
            ];
        }

        // Call Brevo API
        $response = wp_remote_post(
            'https://api.brevo.com/v3/smtp/email',
            [
                'timeout' => 30,
                'headers' => [
                    'accept' => 'application/json',
                    'api-key' => $api_key,
                    'content-type' => 'application/json',
                ],
                'body' => wp_json_encode($body),
            ]
        );

        // Check request error
        if (is_wp_error($response)) {
            return false;
        }

        // Check response
        $status_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        if ($status_code < 200 || $status_code >= 300) {
            return false;
        }

        return true;
    }

    return true;
}

/**
 * Export sql
 */
function export_sql($file_path)
{
    global $wpdb;

    $file_path = explode('/', $file_path);
    $filename = end($file_path);

    // Lấy danh sách tất cả bảng
    $tables = $wpdb->get_col("SHOW TABLES");

    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    foreach ($tables as $table) {
        // --- Cấu trúc bảng ---
        $create_table_query = $wpdb->get_row("SHOW CREATE TABLE `$table`", ARRAY_N);
        echo "DROP TABLE IF EXISTS `$table`;\n";
        echo $create_table_query[1] . ";\n\n";

        // --- Dữ liệu ---
        $rows = $wpdb->get_results("SELECT * FROM `$table`", ARRAY_A);
        if (!empty($rows)) {
            foreach ($rows as $row) {
                $values = array_map(function ($value) {
                    if (is_null($value)) {
                        return "NULL";
                    }

                    return "'" . str_replace("'", "''", $value) . "'";
                }, array_values($row));
                $values = implode(", ", $values);
                echo "INSERT INTO `$table` VALUES ($values);\n";
            }
        }

        echo "\n\n";
    }
}

/**
 * Backup Source
 */
function est_backup_site()
{

    set_time_limit(0);
    ignore_user_abort(true);
    ini_set('memory_limit', '1024M');

    // ===== 1️⃣ CREATE BACKUP DIR =====
    $backup_dir = WP_CONTENT_DIR . '/backups';

    if (!file_exists($backup_dir)) {
        mkdir($backup_dir, 0755, true);
    }

    if (!is_writable($backup_dir)) {
        return [
            'status' => false,
            'message' => '🚨 Backup directory not writable'
        ];
    }

    $time = date('Ymd_His');
    $db_file  = "{$backup_dir}/db_{$time}.sql";
    $zip_file = "{$backup_dir}/backup_{$time}.zip";

    // ===== 2️⃣ EXPORT DATABASE =====
    est_timeline('Backup: đang xuất database', 'info', false, ['File: ' . str_replace(ABSPATH, '', $db_file)]);
    $db_started = time();
    try {
        // Capture output của hàm export_sql
        ob_start();
        export_sql($db_file);
        $sql_content = ob_get_clean();

        // Ghi nội dung SQL vào file
        if (empty($sql_content)) {
            return [
                'status' => false,
                'message' => '🚨 Database export failed - empty content'
            ];
        }

        if (file_put_contents($db_file, $sql_content) === false) {
            return [
                'status' => false,
                'message' => '🚨 Failed to write database file'
            ];
        }
    } catch (Exception $e) {
        return [
            'status' => false,
            'message' => '🚨 Database export error: ' . $e->getMessage()
        ];
    }

    global $wpdb;
    est_timeline('Backup: xuất database xong', 'success', false, [
        count((array) $wpdb->get_col('SHOW TABLES')) . ' bảng',
        'Dung lượng SQL: ' . size_format(strlen($sql_content)),
        'Thời gian: ' . est_format_duration(time() - $db_started),
    ]);

    if (!class_exists('ZipArchive')) {
        @unlink($db_file);
        return [
            'status' => false,
            'message' => '- ZipArchive not installed (PHP extension zip is disabled)'
        ];
    }

    // ===== 2️⃣ ZIP SOURCE CODE + DB =====
    $zip = new ZipArchive();
    $open = $zip->open($zip_file, ZipArchive::CREATE);
    if ($open !== true) {
        @unlink($db_file);
        return [
            'status' => false,
            'message' => " 🚨 Cannot create zip file " . str_replace(ABSPATH, '', $zip_file) . " (ZipArchive error code {$open})"
        ];
    }

    est_timeline('Backup: đang nén mã nguồn', 'info', false, ['File: ' . str_replace(ABSPATH, '', $zip_file)]);
    $zip_started    = time();
    $added_files    = 0;
    $excluded_files = 0;
    $failed_files   = [];

    // Add WordPress files
    // ===== 4️⃣ ZIP FILES =====
    $root = rtrim(ABSPATH, '/');

    $options = get_option('maintenance_options', []);
    $exclude_from_options = isset($options['explode']) ? trim($options['explode']) : '';

    // Parse exclude patterns từ textarea (mỗi dòng 1 pattern)
    $custom_excludes = [];
    if (!empty($exclude_from_options)) {
        $lines = explode("\n", $exclude_from_options);
        foreach ($lines as $line) {
            $line = trim($line);
            if (!empty($line)) {
                $custom_excludes[] = $line;
            }
        }
    }

    $default_excludes = [
        // System & Cache
        '/wp-content/cache',
        '/wp-content/backups',
        '/wp-content/uploads',
        '/node_modules',
        '/.git',
        '/.svn',
        '/vendor',
        '/tmp',
        '/temp',
        '/logs',
        '/storage',

        // File patterns (regex)
        '/\.log$/',
        '/\.tmp$/',
        '/\.cache$/',
        '/\.sql$/',
        '/\.DS_Store$/',
        '/composer\.json$/',
        '/composer\.lock$/',
        '/package-lock\.json$/',
        '/yarn\.lock$/',
    ];

    // Merge default + custom từ options
    $all_excludes = array_merge($default_excludes, $custom_excludes);

    $directory = new RecursiveDirectoryIterator(
        $root,
        RecursiveDirectoryIterator::SKIP_DOTS
    );

    $files = new RecursiveIteratorIterator(
        $directory,
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $file) {
        $file_path = $file->getRealPath();
        $relative  = str_replace($root, '', $file_path);

        // Normalize path
        $relative = str_replace('\\', '/', $relative);

        // Kiểm tra loại trừ
        $exclude = false;

        foreach ($all_excludes as $pattern) {
            // Nếu pattern bắt đầu và kết thúc bằng / => regex
            if (preg_match('#^/.*/$#', $pattern)) {
                if (preg_match($pattern, $relative)) {
                    $exclude = true;
                    break;
                }
            }
            // Nếu pattern có dấu * (wildcard)
            else if (strpos($pattern, '*') !== false) {
                $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
                if (preg_match($regex, $relative)) {
                    $exclude = true;
                    break;
                }
            }
            // Path cụ thể
            else {
                // Kiểm tra exact match hoặc bắt đầu bằng pattern
                if (strpos($relative, $pattern) === 0) {
                    $exclude = true;
                    break;
                }
            }
        }

        if ($exclude) {
            $excluded_files++;
            continue;
        }

        if ($file->isDir()) {
            $zip->addEmptyDir($relative);
        } elseif ($file_path === false || !is_readable($file_path)) {
            $failed_files[] = $relative;
        } elseif ($zip->addFile($file_path, $relative)) {
            $added_files++;
        } else {
            $failed_files[] = $relative;
        }
    }

    // Add DB file
    $zip->addFile($db_file, basename($db_file));
    $closed = $zip->close();

    // ===== DELETE SQL FILE =====
    @unlink($db_file);

    if (!$closed || !file_exists($zip_file)) {
        return [
            'status'  => false,
            'message' => '- Failed to write zip file (disk full or permission denied): ' . str_replace(ABSPATH, '', $zip_file),
        ];
    }

    $zip_details = [
        "Đã nén {$added_files} file, bỏ qua {$excluded_files} file theo danh sách loại trừ",
        'Dung lượng: ' . size_format(filesize($zip_file)),
        'Thời gian: ' . est_format_duration(time() - $zip_started),
    ];
    foreach (array_slice($failed_files, 0, 10) as $failed) {
        $zip_details[] = 'Cannot read file: ' . $failed;
    }
    if (count($failed_files) > 10) {
        $zip_details[] = '... và ' . (count($failed_files) - 10) . ' file khác không đọc được';
    }
    est_timeline('Backup: nén xong', empty($failed_files) ? 'success' : 'error', false, $zip_details);

    est_log_backup(
        $zip_file,
        basename($zip_file),
        'full',
        'success'
    );

    // Clean old file
    $table = $wpdb->prefix . 'maintenance_backups';

    $all = $wpdb->get_results(
        "SELECT * FROM $table ORDER BY id DESC",
        ARRAY_A
    );

    $old_backups = array_slice($all, 4);

    // Xóa các bản backup cũ và giữ lại 4 bản mới nhất
    $removed = [];
    foreach ($old_backups as $row) {
        est_delete_backup($row['id']);
        $removed[] = 'Đã xóa bản cũ: ' . $row['file_name'];
    }
    if (!empty($removed)) {
        est_timeline('Backup: dọn bản backup cũ (giữ 4 bản mới nhất)', 'info', false, $removed);
    }

    // ===== RETURN RESULT =====
    $message = "- Backup completed: " . basename($zip_file) . ' (' . size_format(filesize($zip_file)) . ')';
    if (!empty($failed_files)) {
        $message .= "\n- " . count($failed_files) . ' file could not be read and were skipped';
    }

    return [
        'status'   => true,
        'message'   => $message,
        'file'      => $zip_file,
        'size_mb'   => round(filesize($zip_file) / 1024 / 1024, 2),
        'created_at' => current_time('mysql')
    ];
}

/**
 * Check & update core wordpress
 */
function est_update_wordpress_core()
{
    require_once ABSPATH . 'wp-admin/includes/update.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/misc.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

    global $wp_version;
    $current_version = $wp_version;

    // Check updater lock
    $lock = get_option('core_updater.lock');

    if ($lock && (time() - (int) $lock) < HOUR_IN_SECONDS) {
        return [
            'status' => true,
            'message' => "- Another WordPress update is currently in progress"
        ];
    }

    // Force unlock (safe if you control flow)
    delete_option('core_updater.lock');

    wp_version_check();
    $updates = get_site_transient('update_core');

    if (empty($updates->updates)) {
        return [
            'status' => true,
            'message' => "- No update available (current version: {$current_version})"
        ];
    }

    $update = null;
    foreach ($updates->updates as $u) {
        if ($u->response === 'upgrade') {
            $update = $u;
            break;
        }
    }

    if (!$update) {
        return [
            'status' => true,
            'message' => "- No update available (current version: {$current_version})"
        ];
    }

    // Perform update
    est_timeline("Core: đang cập nhật WordPress {$current_version} → {$update->current}");
    $upgrader = new Core_Upgrader();
    $result   = $upgrader->upgrade($update);

    if (is_wp_error($result)) {
        return [
            'status' => false,
            'message' => "- WordPress update failed: " . $result->get_error_message()
        ];
    }

    // Reload version after update
    wp_cache_flush();
    require ABSPATH . WPINC . '/version.php';
    global $wp_version;

    return [
        'status' => true,
        'message' => "- Updated {$current_version} → {$wp_version}"
    ];
}

/**
 * Get plugins
 */
function est_get_plugin_update_snapshot()
{
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/update.php';

    wp_update_plugins();

    $plugins = get_plugins();
    $updates = get_site_transient('update_plugins');

    if (empty($updates->response)) {
        return [];
    }

    $snapshot = [];
    $current_php = PHP_VERSION;

    foreach ($updates->response as $file => $info) {

        $requires_php = $info->requires_php ?? '';

        if (!empty($requires_php) && version_compare($current_php, $requires_php, '<')) {
            continue;
        }

        $snapshot[$file] = [
            'file'    => $file,
            'slug'    => $info->slug,
            'package' => $info->package,
            'name'    => $plugins[$file]['Name'] ?? $file,
            'from'    => $plugins[$file]['Version'] ?? '',
            'to'      => $info->new_version ?? '',
            'source'  => 'wporg',
        ];
    }

    return $snapshot;
}

/**
 * Update plugins
 */
function est_update_plugins_from_snapshot()
{
    include_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';

    $all_plugins = get_plugins();
    $active_plugins = get_option('active_plugins', []);
    $inactive_plugins = [];
    $message = "";
    $message_after = "";

    if (!empty($all_plugins)) {

        $lines = [];

        foreach ($all_plugins as $plugin_path => $plugin_data) {
            if (!in_array($plugin_path, $active_plugins, true)) {
                $inactive_plugins[$plugin_path] = $plugin_data['Name'];
                $lines[] = "- {$plugin_data['Name']}";
            }
        }

        if (!empty($lines)) {
            $message_after = "Inactive plugins:\n" . implode("\n", $lines);
        }
    }


    // Lấy snapshot plugin cần update
    $snapshot = est_get_plugin_update_snapshot();

    // Kiểm tra nếu không có plugin nào cần update thì return ngay
    if (empty($snapshot)) {

        est_add_log("No plugin needs update \n {$message_after}", 'error');

        return [
            'status' => true,
            'message' => "- No plugin needs update \n {$message_after}",
        ];
    }

    est_timeline(
        'Cập nhật plugin: tìm thấy ' . count($snapshot) . ' plugin có bản mới',
        'info',
        false,
        array_map(function ($p) {
            return "{$p['name']}: {$p['from']} → {$p['to']}";
        }, array_values($snapshot))
    );

    // Khởi tạo WP Filesystem
    if (!WP_Filesystem()) {
        return [
            'status'  => false,
            'message' => '- Cannot initialise WP Filesystem (check FS_METHOD / file permissions)',
        ];
    }

    global $wp_filesystem;

    $results = [];
    $index   = 0;
    $count   = count($snapshot);

    foreach ($snapshot as $plugin) {

        $success = false;
        $index++;

        $plugin_file = $plugin['file'];

        est_timeline("Cập nhật plugin {$index}/{$count}: {$plugin['name']} {$plugin['from']} → {$plugin['to']}");

        // Nếu là akismet thì xóa luôn
        if ($plugin_file === 'akismet/akismet.php') {

            // Deactivate nếu đang active
            if (is_plugin_active($plugin_file)) {
                deactivate_plugins($plugin_file);
            }

            // Xóa folder plugin
            $plugin_dir = WP_PLUGIN_DIR . '/' . dirname($plugin_file);
            if ($wp_filesystem->exists($plugin_dir)) {
                $wp_filesystem->delete($plugin_dir, true);
            }

            est_timeline('Đã hủy kích hoạt và xóa Akismet (không cập nhật)', 'info');
            continue;
        }

        if (empty($plugin['package'])) {
            $reason = 'No download package (premium plugin or license expired)';
            est_timeline("Lỗi cập nhật {$plugin['name']}", 'error', false, [$reason]);
            $results[] = [
                'name'   => $plugin['name'],
                'from'   => $plugin['from'],
                'to'     => $plugin['to'],
                'status' => 'DOWNLOAD_FAIL',
                'reason' => $reason,
            ];
            continue;
        }

        // STEP 1: Download zip
        $tmp = download_url($plugin['package']);
        if (is_wp_error($tmp)) {

            est_add_log($plugin['name'] . ' update failed', 'error');

            $reason = 'Download failed: ' . $tmp->get_error_message();
            est_timeline("Lỗi cập nhật {$plugin['name']}", 'error', false, [$reason]);

            $results[] = [
                'name'   => $plugin['name'],
                'from'   => $plugin['from'],
                'to'     => $plugin['to'],
                'status' => 'DOWNLOAD_FAIL',
                'reason' => $reason,
            ];
            continue;
        }

        // STEP 2: Remove old plugin
        $plugin_dir = WP_PLUGIN_DIR . '/' . dirname($plugin['file']);
        if ($wp_filesystem->exists($plugin_dir)) {
            $wp_filesystem->delete($plugin_dir, true);
        }

        // 3️⃣ Extract zip
        $unzipped = unzip_file($tmp, WP_PLUGIN_DIR);
        @unlink($tmp);

        if (is_wp_error($unzipped)) {
            // Thư mục cũ đã bị xóa ở bước 2: plugin này hiện không còn trên site.
            $reason = 'Unzip failed: ' . $unzipped->get_error_message() . ' (old version already removed, plugin is missing)';
            est_timeline("Lỗi cập nhật {$plugin['name']}", 'error', false, [$reason]);

            $results[] = [
                'name'   => $plugin['name'],
                'from'   => $plugin['from'],
                'to'     => $plugin['to'],
                'status' => 'UNZIP_FAIL',
                'reason' => $reason,
            ];
            continue;
        }

        // 4️⃣ Activate
        $activate_error = '';
        if (!is_plugin_active($plugin['file'])) {
            $activated = activate_plugin($plugin['file']);
            if (is_wp_error($activated)) {
                $activate_error = 'Activate failed: ' . $activated->get_error_message();
            }
        }

        // 5️⃣ Verify version
        wp_clean_plugins_cache(true);
        $plugins_after = get_plugins();
        $new_version = $plugins_after[$plugin['file']]['Version'] ?? '';

        $success = $new_version && version_compare($new_version, $plugin['to'], '>=') && $activate_error === '';

        $reason = '';
        if (!$success) {
            $reason = $activate_error ?: ('Version after update is ' . ($new_version ?: 'unknown') . ', expected ' . $plugin['to']);
        }

        est_timeline(
            ($success ? 'Đã cập nhật ' : 'Lỗi cập nhật ') . "{$plugin['name']}" . ($success ? " lên {$new_version}" : ''),
            $success ? 'success' : 'error',
            false,
            $reason ? [$reason] : []
        );

        $results[] = [
            'name'   => $plugin['name'],
            'from'   => $plugin['from'],
            'to'     => $plugin['to'],
            'status' => $success ? 'SUCCESS' : 'VERIFY_FAIL',
            'reason' => $reason,
        ];
    }


    $update_failed = [];
    $total = count($results);

    if ($total > 0) {
        $message .= "Updated: \n";
    }

    $i = 1;

    $lines = [];
    foreach ($results as $r) {
        if ($r['status'] !== 'SUCCESS') {
            $update_failed[] = $r['name'];
        }
        $reason  = !empty($r['reason']) ? " - {$r['reason']}" : '';
        $lines[] = "- {$r['name']}: {$r['from']} → {$r['to']} [{$r['status']}]{$reason}";
        $i++;
    }
    $message .= implode("\n", $lines);

    return [
        'status' => !empty($update_failed) ? false : true,
        'message' => $message . "\n {$message_after}"
    ];
}

/**
 * Scan malware
 */
function est_check_security($error = false)
{
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    $plugin_file = 'wordfence/wordfence.php';

    $message = '';

    if (!file_exists(WP_PLUGIN_DIR . '/' . $plugin_file)) {

        $results = [
            'status' => false,
            'message' => "- Wordfence plugin is not installed"
        ];
    } elseif (!is_plugin_active($plugin_file)) {

        $results = [
            'status' => false,
            'message' => "- Wordfence plugin is installed but not activated"
        ];
    } else {

        $issues = new wfIssues();
        $logs = $issues->getIssues();

        foreach ($logs as $items) {
            foreach ($items as $issue) {
                if ($issue['type'] == 'skippedPaths') {
                    continue;
                }
                if (!stripos($issue['shortMsg'], 'debug.log') === false) {
                    continue;
                }
                if (!empty($issue['shortMsg'])) {
                    // Ghi kèm file bị ảnh hưởng (nếu Wordfence có) để biết lỗi nằm ở đâu.
                    $file = $issue['data']['file'] ?? '';
                    $message .= "- [{$issue['type']}] {$issue['shortMsg']}" . ($file ? " ({$file})" : '') . "\n";
                }
            }
        }

        if ($error) {
            $message = "- Scan did not finish within the wait time, results may be incomplete\n" . $message;
        }

        $results = [
            'status' => empty($message) ? true : false,
            'message' => $message ?: "- No security issue detected"
        ];
    }

    est_add_maintenance_step(
        'check_security',
        $results['status'],
        $results['message'],
        'Check security'
    );
}

/**
 * CRUD
 */
function send_lark_post($title, $content_blocks, $key)
{

    $timestamp = time();
    $stringToSign = $timestamp . "\n" . LARK_SECRET;

    // HMAC-SHA256 + base64
    $sign = base64_encode(
        hash_hmac('sha256', $stringToSign, LARK_SECRET, true)
    );

    $data = [
        'timestamp' => (string) $timestamp,
        'sign'      => $sign,
        'msg_type'  => 'post',
        'content'   => [
            'post' => [
                'en_us' => [
                    'title'   => $title,
                    'content' => $content_blocks,
                ],
            ],
        ],
    ];

    $ch = curl_init(LARK_WEBHOOK . $key);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($data, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT        => 10,
    ]);
    $body      = curl_exec($ch);
    $curl_err  = curl_error($ch);
    $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'error' => 'Connection error: ' . $curl_err];
    }

    // Lark trả HTTP 200 kèm JSON; code/StatusCode = 0 nghĩa là thành công.
    $json = json_decode((string) $body, true);
    $code = $json['code'] ?? $json['StatusCode'] ?? null;

    if ($http_code !== 200 || (string) $code !== '0') {
        $msg = $json['msg'] ?? $json['StatusMessage'] ?? substr((string) $body, 0, 200);
        return ['ok' => false, 'error' => "HTTP {$http_code}, code " . ($code ?? 'n/a') . ": {$msg}"];
    }

    return ['ok' => true, 'error' => ''];
}

function est_hanle_job($title, $results = [], $res = null)
{
    $options = get_option('maintenance_options', []);
    $log = get_option('maintenance_log');
    $member = esc_attr($options['member'] ?? 'webdev');
    $site = get_bloginfo('name');
    $datetime = est_vn_now();
    $key = $options['api_hook'] ?? "";
    $link = home_url('/');

    $current = PHP_VERSION;

    $blocks = [[
        [
            'tag'  => 'text',
            'text' => "$site\n",
        ],
        [
            'tag'  => 'text',
            'text' => "Site: $link \n",
        ],
        [
            'tag'  => 'text',
            'text' => "PHP version: $current \n",
        ],
        [
            'tag'  => 'text',
            'text' => "Member: @$member \n\n",
        ],
    ]];

    $i = 1;
    foreach ($results as $step => $result) {

        $label = $result['title'] ?? $step;

        $message = $result['message'] ?? 'No message';

        $blocks[] = [[
            'tag'  => 'text',
            'text' => "#{$i} {$label}:  \n {$message}\n\n",
        ]];
        $i++;
    }

    if (isset($log['action']) && $log['action'] === 'monthly') {
        $admin_url = admin_url() . 'tools.php?page=est-maintenance&checkTasks=1#sendmail';
        $blocks[] = [[
            'tag'  => 'text',
            'text' => "Bấm vào đường dẫn đính kèm sau đó kiểm tra các task đã hoàn thành và tiến hành gửi mail: " . ($admin_url) . "\n\n",
        ]];
    }

    // Tính tổng số điểm thành công
    $total_steps = count($results);
    $successful_steps = 0;
    foreach ($results as $result) {
        if (!empty($result['status'])) {
            $successful_steps++;
        }
    }
    $blocks[] = [[
        'tag'  => 'text',
        'text' => "Summary: {$successful_steps} / {$total_steps} steps successful.\n",
    ]];

    if (empty($res)) {
        return null;
    }

    if (empty($key)) {
        return ['ok' => false, 'error' => 'Lark hook is not configured (Settings → Hook)'];
    }

    return send_lark_post("$title \n🕒 $datetime", $blocks, $key);

    // est_report_mail();
}


add_filter('manage_maintenance_posts_columns', function ($columns) {
    $columns['steps'] = 'Steps';
    return $columns;
});

add_action('manage_maintenance_posts_custom_column', function ($column, $post_id) {
    if ($column === 'steps') {
        $list = get_post_meta($post_id, '_maintenance_logs', true);
        echo '<ul>';
        if (!empty($list)) {
            foreach ($list as $item) {
                echo "<li>{$item["title"]} <br>  {$item["message"]}</li>";
            }
        }
        echo '</ul>';
    }
}, 10, 2);

function est_report()
{
    $is_scan = est_get_schedule();

    if (!empty($is_scan)) {
        est_timeline('Đang gửi báo cáo về Lark');

        $log = get_option('maintenance_log');
        extract($log);
        $lark = est_hanle_job(ucfirst($action) . ' Maintenance', $steps, true);

        if (!empty($lark['ok'])) {
            est_timeline('Đã gửi báo cáo về Lark thành công', 'success');
        } else {
            est_timeline('Lỗi gửi báo cáo về Lark', 'error', false, [$lark['error'] ?? 'Unknown error']);
        }

        est_finish_run();
    }
}
