<?php

class Weekly
{
    private function maintenance()
    {
        $options = get_option('maintenance_options', []);
        $mail = esc_attr($options['mail_test'] ?? 'webdevdevelopment@enosta.com');

        // est_run_step ghi "đang làm", bắt exception (file:dòng), rồi ghi kết quả + chi tiết.
        est_run_step(
            'backup_website',
            'Backup website',
            'Bước 1/5: đang backup website (có thể mất vài phút)',
            'est_backup_site'
        );

        est_run_step(
            'update_wordpress',
            'Update Core',
            'Bước 2/5: đang kiểm tra và cập nhật WordPress core',
            'est_update_wordpress_core'
        );

        est_run_step(
            'update_plugin',
            'Update plugins',
            'Bước 3/5: đang cập nhật plugin',
            'est_update_plugins_from_snapshot'
        );

        est_run_step(
            'send_mail',
            'Test email',
            'Bước 4/5: đang gửi mail thử tới ' . $mail,
            function () use ($mail) {
                return est_send_test_mail($mail, 'Website Maintenance Report', 'Test mail.');
            }
        );

        // Bước 5: quét bảo mật bằng module malware-scan/ (mật khẩu admin, so sánh core/plugin
        // với wordpress.org, quét file lạ/độc). Chạy đồng bộ; xong thì chuyển tiếp (báo cáo/bước tháng).
        require_once __DIR__ . '/malware-scan/class-security-scan.php';

        est_run_step(
            'check_security',
            'Check security',
            'Bước 5/5: đang quét bảo mật (mật khẩu, file core, plugin, file lạ/độc)',
            function () {
                return EST_Security_Scan::run_all(function ($label) {
                    est_timeline('Quét bảo mật: ' . $label, 'info', true);
                });
            }
        );

        est_security_scan_finish();
    }

    function run()
    {
        $this->maintenance();
    }
}
