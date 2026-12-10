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

        // Bước 5 là bất đồng bộ: kết quả được ghi khi est_scan_done() đọc xong Wordfence.
        est_step_begin('check_security', 'Bước 5/5: đang chạy quét bảo mật Wordfence');
        try {
            (new EST_SecurityEngine())->scan();
        } catch (\Throwable $e) {
            est_timeline('Lỗi khi khởi động Wordfence scan', 'error', false, [
                sprintf('%s (%s:%d)', $e->getMessage(), str_replace(ABSPATH, '', $e->getFile()), $e->getLine()),
            ]);
        }
    }

    function run()
    {
        $this->maintenance();
    }
}
