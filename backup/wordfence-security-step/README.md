# Backup: step "check_security" dùng Wordfence

Bản sao nguyên văn (trước khi thay bằng malware-scan/) để khôi phục khi cần. Đuôi `.bak` để không bị load.

| File backup                       | Gốc              | Ghi chú                                                                                                          |
| --------------------------------- | ---------------- | ---------------------------------------------------------------------------------------------------------------- |
| class-scan.php.bak                | class-scan.php   | `EST_SecurityEngine::scan()` khởi chạy Wordfence scan + lịch `est_scan_monitor` (file gốc vẫn còn, không bị sửa) |
| class-weekly.php.bak              | class-weekly.php | Bước 5/5 gọi `EST_SecurityEngine`                                                                                |
| helper-est_check_security.php.bak | helper.php       | `est_check_security()` đọc issue từ `wfIssues` (hàm gốc vẫn còn)                                                 |
| w-report-est_scan_done.php.bak    | w-report.php     | `est_scan_done()` (hook `est_scan_monitor`, hàm gốc vẫn còn)                                                     |
| w-report-est_start_scan.php.bak   | w-report.php     | `est_start_scan()` có 2 dòng dừng scan Wordfence cũ (đã bỏ)                                                      |

## Khôi phục

1. Chép `class-weekly.php.bak` đè lên `class-weekly.php`.
2. Trong `est_start_scan()` (w-report.php) thêm lại:
   `est_timeline('Dừng scan Wordfence cũ (nếu có)'); wordfence::ajax_killScan_callback();`
3. Xoá hàm `est_security_scan_finish()` trong w-report.php (không bắt buộc).

## Đã gỡ hẳn Wordfence khỏi plugin

Các đoạn sau đã bị xoá khỏi mã chạy và có bản sao `.bak` trong thư mục này:

| Đã xoá                                                                           | Backup                                                       |
| -------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| `class-scan.php` (`EST_SecurityEngine`) + dòng `require_once` trong w-report.php | class-scan.php.bak                                           |
| `est_scan_done()` + hook `est_scan_monitor`                                      | w-report-est_scan_done.php.bak                               |
| `est_timeline_heartbeat()`                                                       | w-report-est_timeline_heartbeat.php.bak                      |
| `est_live_scan_item()` + đoạn dùng nó trong `est_render_timeline_html()`         | w-report-est_live_scan_item.php.bak                          |
| `est_check_security()` trong helper.php                                          | helper-est_check_security.php.bak                            |
| Wordfence trong danh sách plugin bắt buộc (class-plugins.php)                    | (1 dòng `'wordfence/wordfence.php' => 'Wordfence Security'`) |

`est_start_scan()` giờ gọi `wp_clear_scheduled_hook('est_scan_monitor')` để dọn lịch cũ còn sót.
