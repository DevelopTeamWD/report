<?php

add_action('admin_init', function () {
    register_setting(
        'maintenance_group',
        'maintenance_options',
        [
            'type'              => 'array',
            'sanitize_callback' => function ($options) {
                // Hook/token không được in ra UI nên ô nhập để trống nghĩa là giữ giá trị đã lưu.
                $saved    = get_option('maintenance_options', []);
                $api_hook = sanitize_text_field($options['api_hook'] ?? '');
                $token    = sanitize_text_field($options['token'] ?? '');

                if ($api_hook === '') {
                    $api_hook = $saved['api_hook'] ?? '';
                }
                if ($token === '') {
                    $token = $saved['token'] ?? '';
                }

                return [
                    'member'    => sanitize_text_field($options['member'] ?? ''),
                    'client'    => sanitize_text_field($options['client'] ?? ''),
                    'mail_test' => sanitize_text_field($options['mail_test'] ?? ''),
                    'mail_report' => sanitize_text_field($options['mail_report'] ?? ''),
                    'test'      => sanitize_text_field($options['test'] ?? ''),
                    'time'      => sanitize_text_field($options['time'] ?? ''),
                    'date'      => sanitize_text_field($options['date'] ?? ''),
                    'explode'   => sanitize_textarea_field($options['explode'] ?? ''),
                    'api_hook'  => $api_hook,
                    'token'     => $token,
                    'language'   => sanitize_textarea_field($options['language'] ?? ''),
                    // URL gốc của app "maintenance" (Next.js) dùng để check speed/SEO/broken links.
                    'maintenance_api_url' => esc_url_raw(trim($options['maintenance_api_url'] ?? '')),
                ];
            },
            'default' => [],
        ]
    );
});

add_action('admin_menu', function () {
    add_submenu_page(
        'tools.php',
        'EST Maintenance',
        'EST Maintenance',
        'manage_options',
        'est-maintenance',
        function () {
            $options = get_option('maintenance_options', []);
            $log = get_option('maintenance_log');

?>
        <div class="wrap">
            <div id="config">
                <h3>Settings</h3>

                <?php

                if (isset($_GET) && isset($_GET['page']) && $_GET['page'] === 'est-maintenance') {
                    $ts    = wp_next_scheduled('lp_cron_hook');
                    $vn_tz = new DateTimeZone('Asia/Ho_Chi_Minh');

                    echo '<div class="notice notice-success"><p>';
                    if ($ts) {
                        echo '<strong>Cron has been registered.:</strong><br>';
                        echo '- Run (VN): <strong>'
                            . esc_html(wp_date('Y-m-d H:i:s', $ts, $vn_tz)) . '</strong><br>';
                        echo '- Remaining time: '
                            . esc_html(human_time_diff(time(), $ts)) . '<br>';
                    } else {
                        echo '<span style="color:red"><strong>Cron is NOT registered.!</strong></span><br>';
                    }

                    echo '</p></div>';
                }
                ?>

                <style>
                    .regular-text {
                        padding: 8px 15px;
                        /* width: 100%; */
                        border: 1px solid #d8d8d8;
                        display: block;
                        background-color: #fff;
                    }
                </style>

                <form method="post" action="options.php" style="background: #fff; padding: 14px 24px; border-radius: 4px;">
                    <?php settings_fields('maintenance_group'); ?>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">
                                <label for="member">Mail test</label>
                            </th>
                            <td>
                                <input type="mail" name="maintenance_options[mail_test]" value="<?php echo esc_attr($options['mail_test'] ?? 'webdevdevelopment@enosta.com'); ?>" class="regular-text" />
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="member">Mail report</label>
                            </th>
                            <td>
                                <input type="mail" name="maintenance_options[mail_report]" value="<?php echo esc_attr($options['mail_report'] ?? 'webdevdevelopment@enosta.com'); ?>" class="regular-text" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Member</label>
                            </th>
                            <td>
                                <input type="text" name="maintenance_options[member]" value="<?php echo esc_attr($options['member'] ?? ''); ?>" class="regular-text" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Client</label>
                            </th>
                            <td>
                                <input type="text" name="maintenance_options[client]" value="<?php echo esc_attr($options['client'] ?? ''); ?>" class="regular-text" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Language</label>
                            </th>
                            <td>
                                <select name="maintenance_options[language]">
                                    <option value="en" <?php selected($options['language'] ?? '', 'en'); ?>>English</option>
                                    <option value="vi" <?php selected($options['language'] ?? '', 'vi'); ?>>Vietnamese</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Explode</label>
                            </th>
                            <td>
                                <textarea name="maintenance_options[explode]" class="regular-text" rows="5" placeholder="/backup/"><?php echo esc_attr($options['explode'] ?? ''); ?></textarea>
                                <br>
                                <small>Enter each value on a new line</small><br>
                                Example:
                                <pre>/backup<br>/cache</pre>

                            </td>
                        </tr>

                        <tr>
                            <th>Time run</th>
                            <td>
                                <input type="date" autocorrect="off" autocapitalize="off" name="maintenance_options[date]" value="<?php echo esc_attr($options['date'] ?? ''); ?>" step="1" placeholder="yyyy-mm-dd" pattern="\d{4}-\d{2}-\d{2}">
                                <input type="time" autocorrect="off" autocapitalize="off" name="maintenance_options[time]" value="<?php echo esc_attr($options['time'] ?? ''); ?>" step="1" placeholder="hh:mm:ss" pattern="\d{2}:\d{2}:\d{2}">
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Fake today</label>
                            </th>
                            <td>
                                <input type="text" name="maintenance_options[test]" value="<?php echo esc_attr($options['test'] ?? ''); ?>" class="regular-text" placeholder="Y-m-d" />
                                <p class="description">Hãy điền các ngày thứ 5 trong tháng để test chức năng này. Trường này đang fake ngày hiện tại là ngày được setup</p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Hook</label>
                            </th>
                            <td>
                                <input type="password" name="maintenance_options[api_hook]" value="" autocomplete="new-password" class="regular-text" placeholder="<?php echo !empty($options['api_hook']) ? 'Saved (leave blank to keep)' : 'Enter hook'; ?>" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Token</label>
                            </th>
                            <td>
                                <input type="password" name="maintenance_options[token]" value="" autocomplete="new-password" class="regular-text" placeholder="<?php echo !empty($options['token']) ? 'Saved (leave blank to keep)' : 'Enter token'; ?>" />
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="member">Maintenance API URL</label>
                            </th>
                            <td>
                                <input type="url" name="maintenance_options[maintenance_api_url]" value="<?php echo esc_attr($options['maintenance_api_url'] ?? EST_MAINTENANCE_API_URL_DEFAULT); ?>" class="regular-text" placeholder="<?php echo esc_attr(EST_MAINTENANCE_API_URL_DEFAULT); ?>" />

                            </td>
                        </tr>

                    </table>

                    <?php submit_button(); ?>
                </form>

            </div>

            <?php
            $steps = $log['steps'] ?? [];
            if (isset($_GET['checkTasks']) && $_GET['checkTasks'] == 1 && $log['action'] === 'monthly' && count($steps) > 5) { ?>
                <div id="sendmail" style="background-color: #fff;padding: 12px;border-radius: 4px; margin-bottom: 1rem; margin-top: 1rem;">
                    <h3>Xác nhận và gửi mail</h3>

                    <p style="padding: 15px; background: #ffc500;"><strong>Chú ý: </strong>Tùy thuộc vào mỗi website và dựa vào bảng thông tin Maintenance ở phía dưới hoặc từ lark, hãy tick vào những ô cần để gửi đến mail khác hàng. Ví dụ website không có form, không có bản update nào thì không tick vào để tránh trường hợp các email bị giống nhau</p>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                        <?php if (!empty($steps)) {
                            $labels = [
                                'en' => [
                                    'backup_website'    => 'Created a full website backup',
                                    'update_wordpress'  => 'Checked and updated WordPress / CMS core',
                                    'update_plugin'     => 'Reviewed plugins and applied updates',
                                    'send_mail'         => 'Sent a test email to confirm delivery',
                                    'check_security'    => 'Ran security and malware scans',
                                    'permission'        => 'Checked file and folder permissions',
                                    'clean_database'    => 'Cleaned up the database',
                                    'cache'             => 'Refreshed cache and applied basic optimisation',
                                    'speed'             => 'Reviewed website speed',
                                    'broken_links'      => 'Checked for broken links',
                                    'seo_analytics'     => 'Checked SEO plugin, Google Analytics, Tag Manager and sitemap',
                                ],
                                'vi' => [
                                    'backup_website'    => 'Sao lưu toàn bộ website', // TODO: Add Vietnamese translation
                                    'update_wordpress'  => 'Kiểm tra, cập nhật WordPress / CMS',
                                    'update_plugin'     => 'Kiểm tra và cập nhật plugin',
                                    'send_mail'         => 'Gửi email thử để kiểm tra chức năng gửi email',
                                    'check_security'    => 'Quét bảo mật và mã độc',
                                    'permission'        => 'Kiểm tra quyền truy cập file và thư mục',
                                    'clean_database'    => 'Dọn dẹp database',
                                    'cache'             => 'Xóa cache, tối ưu cơ bản',
                                    'speed'             => 'Kiểm tra tốc độ website',
                                    'broken_links'      => 'Kiểm tra link hỏng',
                                    'seo_analytics'     => 'Kiểm tra plugin SEO, Google Analytics, Tag Manager và sitemap',
                                ],
                            ];

                            $lang = ($options['language'] === 'en') ? 'en' : 'vi';
                            $current_labels = $labels[$lang];

                            foreach ($steps as $step) {
                                $step_key = $step['step'] ?? '';
                                $label = $current_labels[$step_key] ?? '';
                                if ($label === '') {
                                    continue; // Skip empty labels
                                }
                                $step_id = 'step-' . sanitize_html_class($step_key);

                        ?>
                                <tr>
                                    <td valign="middle" style="padding:11px 0;border-bottom:1px solid #E8ECF3;font-size:14px;line-height:21px;color:#20242D;">
                                        <input
                                            id="<?php echo esc_attr($step_id); ?>"
                                            type="checkbox"
                                            name="tasks[]"
                                            value="<?php echo esc_attr($label); ?>">
                                        <label for="<?php echo esc_attr($step_id); ?>">
                                            <?php echo esc_html($label); ?>
                                        </label>
                                    </td>
                                </tr>
                        <?php }
                        }
                        ?>
                    </table>
                    <button id="btn-send" class="button button-primary">Send Mail</button>
                </div>
                <script type="text/javascript">
                    jQuery(function($) {
                        $('#btn-send').on('click', function(e) {
                            e.preventDefault();

                            var $btn = $(this);

                            // Lấy tất cả task đã checked
                            var tasks = [];
                            $('input[name="tasks[]"]:checked').each(function() {
                                tasks.push($(this).val());
                            });

                            if (tasks.length === 0) {
                                alert('Vui lòng chọn ít nhất một task trước khi gửi mail.');
                                return;
                            }

                            $btn.prop('disabled', true).text('Đang gửi...');

                            $.ajax({
                                url: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
                                type: 'POST',
                                dataType: 'json',
                                data: {
                                    action: 'est_send_mail_tasks',
                                    tasks: tasks,
                                },
                                success: function(response) {
                                    if (response.success) {
                                        alert(response.data.message || 'Gửi mail thành công!');
                                        $('#sendmail').remove();
                                    } else {
                                        alert(response.data.message || 'Có lỗi xảy ra.');
                                    }
                                },
                                error: function(xhr) {
                                    console.error(xhr.responseText);
                                    alert('Lỗi kết nối server. Vui lòng thử lại.');
                                },
                                complete: function() {
                                    $btn.prop('disabled', false).text('Send Mail');
                                }
                            });
                        });
                    });
                </script>
            <?php } ?>

            <div id="timeline" style="background-color: #fff;padding: 12px;border-radius: 4px; margin-bottom: 1rem; margin-top: 1rem;">
                <h3>Timeline <small style="font-weight:normal;color:#777;">(giờ Việt Nam, GMT+7)</small> <small id="timeline-state" style="font-weight:normal;color:#777;"></small></h3>
                <div id="timeline-body"><?php echo est_render_timeline_html(); ?></div>
            </div>
            <script>
                jQuery(function($) {
                    var timer = null;

                    function loadTimeline() {
                        $.post(ajaxurl, {
                            action: 'est_get_timeline'
                        }, function(res) {
                            if (!res || !res.success) return;
                            $('#timeline-body').html(res.data.html);
                            $('#timeline-state').text(res.data.running ? '(đang chạy, tự làm mới mỗi 5 giây)' : '');
                            if (!res.data.running && timer) {
                                clearInterval(timer);
                                timer = null;
                            }
                        }, 'json');
                    }

                    <?php if (($log['status'] ?? '') === 'running') : ?>
                        loadTimeline();
                        timer = setInterval(loadTimeline, 5000);
                    <?php endif; ?>
                });
            </script>


            <div id="speed-history" style="background-color: #fff;padding: 12px;border-radius: 4px; margin-bottom: 1rem;">
                <h3>Speed history <small style="font-weight:normal;color:#777;">(PageSpeed Insights, 24 lần gần nhất)</small></h3>
                <?php
                $speed_history = get_option('maintenance_speed_history', []);
                $speed_history = is_array($speed_history) ? array_reverse($speed_history) : [];

                $speed_cell = function ($row) {
                    if (empty($row)) {
                        return '<span style="color:#999;">-</span>';
                    }
                    if ($row['score'] === null) {
                        return '<span style="color:#b32d2e;">' . esc_html($row['error'] ?: 'n/a') . '</span>';
                    }
                    $score = (int) $row['score'];
                    $color = $score >= 90 ? '#1a7f37' : ($score >= 50 ? '#bd8600' : '#b32d2e');
                    $metrics = [];
                    foreach (['LCP', 'TBT', 'CLS'] as $name) {
                        if (isset($row['metrics'][$name])) {
                            $metrics[] = $name . ' ' . $row['metrics'][$name];
                        }
                    }
                    $html = '<strong style="color:' . esc_attr($color) . ';">' . $score . '</strong>';
                    if ($metrics) {
                        $html .= ' <small style="color:#50575e;">' . esc_html(implode(', ', $metrics)) . '</small>';
                    }
                    if (!empty($row['error'])) {
                        $html .= '<br><small style="color:#b32d2e;">' . esc_html($row['error']) . '</small>';
                    }
                    return $html;
                };
                ?>
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th width="18%">Date (VN)</th>
                            <th>Mobile</th>
                            <th>Desktop</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($speed_history)) : ?>
                            <tr>
                                <td colspan="3" style="text-align:center;">Chưa có lần đo nào.</td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($speed_history as $row) : ?>
                                <tr>
                                    <td><?php echo esc_html($row['date'] ?? ''); ?></td>
                                    <td><?php echo $speed_cell($row['mobile'] ?? null); ?></td>
                                    <td><?php echo $speed_cell($row['desktop'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div id="backup" style="background-color: #fff;padding: 12px;border-radius: 4px;">
                <h3>Backups</h3>
                <?php
                global $wpdb;
                $limit = 200;
                $data = $wpdb->get_results(
                    $wpdb->prepare(
                        "SELECT * FROM {$wpdb->prefix}maintenance_backups ORDER BY created_at DESC LIMIT %d",
                        $limit
                    ),
                    ARRAY_A
                );

                ?>
                <table class="widefat fixed striped">
                    <thead>
                        <tr>
                            <th width="5%">#</th>
                            <th>File name</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Created at</th>
                            <th width="15%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (empty($data)) {
                        ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">
                                    <span>No backups found.</span>
                                </td>
                            </tr>
                        <?php
                        } else {
                        ?>
                            <?php foreach ($data as $index => $row): ?>
                                <tr>
                                    <td><?php echo esc_html($index + 1); ?></td>

                                    <td>
                                        <?php echo esc_html($row['file_name']); ?>
                                    </td>

                                    <td>
                                        <?php echo esc_html(ucfirst($row['type'])); ?>
                                    </td>

                                    <td>
                                        <?php if ($row['status'] === 'success'): ?>
                                            <span style="color:green;font-weight:600;">✅ Success</span>
                                        <?php else: ?>
                                            <span style="color:red;font-weight:600;">❌ Failed</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php echo esc_html(
                                            date_i18n(
                                                'Y-m-d H:i:s',
                                                strtotime($row['created_at'])
                                            )
                                        ); ?>
                                    </td>

                                    <td>
                                        <?php if ($row['status'] === 'success' && !empty($row['file_path']) && file_exists($row['file_path'])): ?>
                                            <a class="button"
                                                href="<?php echo esc_url(content_url(str_replace(WP_CONTENT_DIR, '', $row['file_path']))); ?>"
                                                target="_blank" title="Download">
                                                ⬇️
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#999;">🚫</span>
                                        <?php endif; ?>
                                        <button class="button btn-restore" title="Restore" data-id="<?php echo $row['id']; ?>" data-action="restore">♻️</button>
                                        <button class="button btn-delete" title="Delete" data-id="<?php echo $row['id']; ?>" data-action="delete">🗑️</button>
                                    </td>
                                </tr>
                        <?php endforeach;
                        } ?>
                    </tbody>
                </table>
            </div>
        </div>


        <script>
            jQuery(document).ready(function($) {

                $(document).on('click', '.btn-restore, .btn-delete', function(e) {
                    e.preventDefault();

                    const btn = $(this);
                    const backupId = btn.data('id');
                    const actionType = btn.data('action');

                    if (!backupId || !actionType) return;

                    if (actionType === 'delete') {
                        if (!confirm('Are you sure you want to delete this backup?')) {
                            return;
                        }
                    }

                    if (actionType === 'restore') {
                        if (!confirm('Restore this backup? The site may be overwritten.')) {
                            return;
                        }
                    }

                    btn.prop('disabled', true).text('⏳');

                    $.ajax({
                        url: ajaxurl, // admin-ajax.php
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'est_backup_action',
                            backup_id: backupId,
                            backup_action: actionType
                        },
                        success: function(res) {
                            if (res.success && actionType === 'delete') {
                                btn.closest('tr').fadeOut(300, function() {
                                    $(this).remove();
                                });
                            }

                            if (res.success && actionType === 'restore') {
                                window.location.reload();
                            }
                        },
                        error: function() {
                            alert('Something went wrong');
                        },
                        complete: function() {
                            btn.prop('disabled', false).text(
                                actionType === 'delete' ? '🗑️' : '♻️'
                            );
                        }
                    });
                });

            });
        </script>
<?php
        }
    );
});


add_action('wp_ajax_est_send_mail_tasks', 'est_handle_send_mail_tasks');

function est_handle_send_mail_tasks()
{

    $tasks = isset($_POST['tasks']) ? (array) $_POST['tasks'] : [];

    est_report_mail($tasks);

    wp_send_json_success([
        'message' => 'Đã gửi mail với ' . count($tasks) . ' task.',
        'tasks'   => $tasks,
    ]);

    exit();
}
