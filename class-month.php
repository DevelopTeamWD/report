<?php

class Month
{
    /**
     * Kết quả thô (data.pages[]) của lần gọi /api/check/broken-links gần nhất trong request
     * này, để check_seo_analytics() liệt kê lại status từng URL trong sitemap mà không phải
     * crawl toàn site lần thứ hai. Rỗng nếu check_broken_links() chưa chạy hoặc bị lỗi.
     */
    private $last_crawl_pages = [];

    /** sitemap_report của lần crawl gần nhất (files[].url = các file sitemap đã đọc). */
    private $last_sitemap_report = [];

    function get_permission_octal($path)
    {
        return substr(sprintf('%o', fileperms($path)), -4);
    }

    function check_permission_files()
    {
        $root = ABSPATH;

        $check_targets = [
            $root,
            $root . 'wp-includes',
            $root . '.htaccess',
            $root . 'wp-admin/index.php',
            $root . 'wp-admin/js',
            $root . 'wp-content/themes',
            $root . 'wp-content/plugins',
            $root . 'wp-admin',
            $root . 'wp-content',
            $root . 'wp-config.php',
        ];

        $failed_items = [];
        $message = '';

        foreach ($check_targets as $item) {
            if (!file_exists($item)) continue;


            $is_dir  = is_dir($item);
            $current = $this->get_permission_octal($item);

            // Default recommended
            $recommended = $is_dir ? '0755' : '0644';

            // Special cases
            if (basename($item) === 'wp-config.php') {
                $recommended = '0400';
            }

            if (basename($item) === '.htaccess') {
                $recommended = '0444';
            }

            if ($current !== $recommended) {
                $name = basename($item);

                if ($name === '') {
                    $name = 'root';
                }

                $message .= "- $name permission: $current (recommended: $recommended) \n";

                est_add_log("  $name permission: $current (recommended: $recommended)", 'error');
            }
        }

        if (!empty($message)) {
            est_add_log($message, 'error');

            return [
                'status' => false,
                'message' => $message
            ];
        }

        est_add_log('All permissions are correct', 'success');

        return [
            'status' => true,
            'message' => "- All permissions are correct"
        ];
    }

    function clean_database()
    {
        global $wpdb;

        $errors = [];
        $stats  = [
            'revisions' => 0,
            'spam_comments' => 0,
            'optimized_tables' => 0,
        ];

        // 1. Delete post revisions
        $revisions = $wpdb->query(
            "DELETE FROM {$wpdb->posts} WHERE post_type = 'revision'"
        );

        if ($revisions === false) {
            $errors[] = '- Failed to delete post revisions';
        } else {
            $stats['revisions'] = $revisions;
        }

        // 2. Delete spam comments
        $spam = $wpdb->query(
            "DELETE FROM {$wpdb->comments} WHERE comment_approved = 'spam'"
        );

        if ($spam === false) {
            $errors[] = '- Failed to delete spam comments';
        } else {
            $stats['spam_comments'] = $spam;
        }

        // 3. Optimize tables
        $tables = $wpdb->get_col("SHOW TABLES");
        foreach ($tables as $table) {
            $result = $wpdb->query("OPTIMIZE TABLE {$table}");
            if ($result !== false) {
                $stats['optimized_tables']++;
            }
        }

        if (!empty($errors)) {

            est_add_log('Database cleanup completed with errors', 'error');

            return [
                'status'  => false,
                'message' => "- Database cleanup completed with errors",
            ];
        }

        est_add_log('Database cleaned and optimized successfully', 'success');

        return [
            'status'  => true,
            'message' => "- Database cleaned and optimized successfully",
        ];
    }

    /**
     * Xóa thư mục wp-content/cache (cache do các plugin cache/tối ưu tạo ra; plugin tự tạo lại
     * khi cần). Chỉ xóa đúng thư mục này: bỏ qua nếu là symlink hoặc nằm ngoài wp-content.
     */
    function optimize_performance()
    {
        $content_dir = realpath(WP_CONTENT_DIR);
        $cache_dir = $content_dir ? $content_dir . DIRECTORY_SEPARATOR . 'cache' : '';

        if (!$cache_dir || !file_exists($cache_dir)) {
            return [
                'status'  => true,
                'message' => "- Không có Cache",
            ];
        }

        if (is_link($cache_dir) || !is_dir($cache_dir) || realpath($cache_dir) !== $cache_dir) {
            return [
                'status'  => false,
                'message' => "- wp-content/cache là symlink hoặc không hợp lệ, bỏ qua để tránh xóa nhầm",
            ];
        }

        $files = 0;
        $failed = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($cache_dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();
            // Symlink (kể cả tới thư mục) chỉ gỡ liên kết, không đi vào bên trong.
            $ok = ($item->isDir() && !$item->isLink()) ? @rmdir($path) : @unlink($path);
            if ($ok) {
                $files++;
            } else {
                $failed[] = str_replace($content_dir . DIRECTORY_SEPARATOR, '', $path);
            }
        }

        $removed_root = empty($failed) && @rmdir($cache_dir);

        if (!empty($failed)) {
            return [
                'status'  => false,
                'message' => "- Đã xóa {$files} mục trong wp-content/cache nhưng " . count($failed) . " mục không xóa được (quyền file):\n"
                    . implode("\n", array_map(function ($f) {
                        return "  - {$f}";
                    }, array_slice($failed, 0, 20))),
            ];
        }

        return [
            'status'  => true,
            'message' => "- Đã xóa cache",
        ];
    }

    /**
     * Đo tốc độ trang chủ qua API /api/?speed= của app "maintenance" (PageSpeed Insights,
     * mobile + desktop trong 1 lần gọi). Lỗi bước khi: chưa cấu hình Maintenance API URL,
     * request lỗi, hoặc cả 2 thiết bị đều không đo được điểm.
     */
    function check_speed()
    {
        $url = home_url('/');

        $res = est_maintenance_api_get('/api/', ['speed' => $url]);

        if (!$res['ok']) {
            if ($res['error'] === 'not_configured') {
                return [
                    'status'  => true,
                    'message' => "- Maintenance API URL chưa được cấu hình (Settings), bỏ qua check speed.",
                ];
            }

            return [
                'status'  => false,
                'message' => "- Không gọi được PageSpeed qua maintenance: {$res['error']}",
            ];
        }

        $data = $res['data']['data'] ?? [];
        $errors_by_device = $res['data']['errors'] ?? [];

        $lines = ["URL: {$url}"];
        $has_score = false;
        // Dữ liệu ghi vào maintenance_speed_history, đúng cấu trúc mà bảng "Speed history"
        // (Settings → Tools → EST Maintenance) đang đọc: {score, metrics:{LCP,TBT,CLS}, error}.
        $history_row = ['mobile' => null, 'desktop' => null];

        foreach (['mobile', 'desktop'] as $device) {
            if (isset($data[$device]['performance_score'])) {
                $has_score = true;
                $score   = (int) $data[$device]['performance_score'];
                $metrics = $data[$device]['metrics'] ?? [];

                $parts = [];
                $history_metrics = [];
                foreach (['lcp' => 'LCP', 'tbt' => 'TBT', 'cls' => 'CLS'] as $key => $label) {
                    $display = $metrics[$key]['display_value'] ?? null;
                    if (!empty($display)) {
                        $parts[] = strtoupper($key) . ' ' . $display;
                        $history_metrics[$label] = $display;
                    }
                }

                $lines[] = ucfirst($device) . ": {$score}/100" . (!empty($parts) ? ' (' . implode(', ', $parts) . ')' : '');
                $history_row[$device] = ['score' => $score, 'metrics' => $history_metrics, 'error' => ''];
            } elseif (isset($errors_by_device[$device])) {
                $error_message = $errors_by_device[$device]['message'] ?? 'unknown error';
                $lines[] = ucfirst($device) . ': lỗi - ' . $error_message;
                $history_row[$device] = ['score' => null, 'metrics' => [], 'error' => $error_message];
            }
        }

        // Giữ tối đa 24 lần đo gần nhất (khớp tiêu đề bảng "Speed history" ở Settings).
        $history = get_option('maintenance_speed_history', []);
        if (!is_array($history)) {
            $history = [];
        }
        $history[] = ['date' => est_vn_now('Y-m-d H:i'), 'mobile' => $history_row['mobile'], 'desktop' => $history_row['desktop']];
        update_option('maintenance_speed_history', array_slice($history, -24), false);

        $result = !$has_score
            ? ['status' => false, 'message' => "- " . implode("\n- ", $lines)]
            : ['status' => empty($errors_by_device), 'message' => implode("\n", $lines)];

        // Ghi vào {prefix}maintenance_logs, cùng bảng và cùng cách mà các step bảo trì khác
        // (permission, clean_database...) đang dùng qua est_add_log().
        est_add_log('Test Speed', $result['status'] ? 'success' : 'error', $result['message'], 'speed');

        return $result;
    }

    /**
     * Gọi PageSpeed Insights API, thử lại khi gặp 429 / 5xx / timeout.
     *
     * @return array ['ok' => bool, 'json' => array|null, 'error' => string, 'seconds' => float]
     */
    private function pagespeed_request($url, $strategy, $key, $max_attempts = 3)
    {
        $query = [
            'url'      => $url,
            'strategy' => $strategy,
            'category' => 'performance',
        ];
        if ($key !== '') {
            $query['key'] = $key;
        }

        $endpoint = add_query_arg(
            array_map('rawurlencode', $query),
            'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'
        );

        $error = 'Unknown error';

        for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
            // set_time_limit đếm lại từ 0 mỗi lần gọi: đủ cho 1 request (timeout 120s) + thời gian chờ,
            // nên nhiều lần thử lại không cộng dồn vượt max_execution_time.
            if (function_exists('set_time_limit')) {
                @set_time_limit(180);
            }

            $started  = microtime(true);
            $response = wp_remote_get($endpoint, ['timeout' => 120]);
            $seconds  = round(microtime(true) - $started, 1);

            if (is_wp_error($response)) {
                $error = 'Request failed: ' . $response->get_error_message();
                $retry = true;
            } else {
                $code = (int) wp_remote_retrieve_response_code($response);
                $json = json_decode(wp_remote_retrieve_body($response), true);

                if ($code === 200 && isset($json['lighthouseResult'])) {
                    return ['ok' => true, 'json' => $json, 'error' => '', 'seconds' => $seconds];
                }

                $api_message = $json['error']['message'] ?? 'No Lighthouse result';
                $error = "HTTP {$code}: {$api_message}";

                // 400 (URL không truy cập được, key sai...) thử lại cũng không qua.
                $retry = $code === 429 || $code >= 500;
            }

            if (!$retry || $attempt === $max_attempts) {
                break;
            }

            est_timeline("Test Speed: {$error}, thử lại lần " . ($attempt + 1) . " sau " . (10 * $attempt) . 's', 'info');
            sleep(10 * $attempt);
        }

        return ['ok' => false, 'json' => null, 'error' => $error, 'seconds' => 0];
    }

    /**
     * Rút gọn kết quả Lighthouse thành điểm, chỉ số, lỗi đo và gợi ý cải thiện.
     */
    private function parse_pagespeed(array $json)
    {
        $lh     = $json['lighthouseResult'] ?? [];
        $audits = $lh['audits'] ?? [];

        $score = $lh['categories']['performance']['score'] ?? null;
        $score = $score === null ? null : (int) round($score * 100);

        $metric_ids = [
            'first-contentful-paint'   => 'FCP',
            'largest-contentful-paint' => 'LCP',
            'total-blocking-time'      => 'TBT',
            'cumulative-layout-shift'  => 'CLS',
            'speed-index'              => 'Speed Index',
            'server-response-time'     => 'TTFB',
        ];

        $metrics       = [];
        $metric_errors = [];
        foreach ($metric_ids as $id => $name) {
            if (empty($audits[$id])) {
                continue;
            }
            // isset + !== '' vì CLS có thể là "0" (empty() coi là rỗng).
            if (isset($audits[$id]['displayValue']) && $audits[$id]['displayValue'] !== '') {
                $metrics[$name] = $audits[$id]['displayValue'];
            } elseif (!empty($audits[$id]['errorMessage']) && $id !== 'server-response-time') {
                $metric_errors[$name] = $audits[$id]['errorMessage'];
            }
        }

        // Gợi ý có thời gian tiết kiệm lớn nhất.
        $opportunities = [];
        foreach ($audits as $audit) {
            $savings = $audit['details']['overallSavingsMs'] ?? 0;
            // Chỉ lấy audit chưa đạt (score < 0.9); audit đã đạt vẫn có thể mang savings > 0.
            $passed = isset($audit['score']) && $audit['score'] !== null && $audit['score'] >= 0.9;
            if (($audit['details']['type'] ?? '') === 'opportunity' && $savings > 0 && !$passed) {
                $opportunities[] = [
                    'ms'    => $savings,
                    'title' => $audit['title'] ?? '',
                ];
            }
        }
        usort($opportunities, function ($a, $b) {
            return $b['ms'] <=> $a['ms'];
        });
        $opportunities = array_map(function ($op) {
            return sprintf('%s (save ~%.2fs)', $op['title'], $op['ms'] / 1000);
        }, array_slice($opportunities, 0, 5));

        // Field data (CrUX): chỉ có khi site đủ traffic.
        $field_parts = [];
        $field       = $json['loadingExperience']['metrics'] ?? [];
        if (isset($field['LARGEST_CONTENTFUL_PAINT_MS']['percentile'])) {
            $field_parts[] = sprintf('LCP %.1fs', $field['LARGEST_CONTENTFUL_PAINT_MS']['percentile'] / 1000);
        }
        if (isset($field['INTERACTION_TO_NEXT_PAINT']['percentile'])) {
            $field_parts[] = 'INP ' . (int) $field['INTERACTION_TO_NEXT_PAINT']['percentile'] . 'ms';
        }
        if (isset($field['CUMULATIVE_LAYOUT_SHIFT_SCORE']['percentile'])) {
            $field_parts[] = sprintf('CLS %.2f', $field['CUMULATIVE_LAYOUT_SHIFT_SCORE']['percentile'] / 100);
        }

        return [
            'score'         => $score,
            'metrics'       => $metrics,
            'metric_errors' => $metric_errors,
            'opportunities' => $opportunities,
            'field'         => implode(', ', $field_parts),
        ];
    }

    /**
     * Chuỗi so sánh với lần đo trước, ví dụ " [↑4 so với 2026-11-26]".
     */
    private function score_trend($strategy, $score, $previous)
    {
        $prev_score = $previous[$strategy]['score'] ?? null;
        if ($score === null || $prev_score === null) {
            return '';
        }

        $diff = $score - (int) $prev_score;
        $date = substr($previous['date'] ?? '', 0, 10);
        $sign = $diff > 0 ? "↑{$diff}" : ($diff < 0 ? '↓' . abs($diff) : '=');

        return " [{$sign} so với {$date}: {$prev_score}]";
    }

    private function format_speed_summary($label, array $data)
    {
        $score = $data['score'] === null ? 'n/a' : "{$data['score']}/100";

        $parts = [];
        foreach (['LCP', 'FCP', 'TBT', 'CLS', 'Speed Index'] as $name) {
            if (isset($data['metrics'][$name])) {
                $parts[] = "{$name} {$data['metrics'][$name]}";
            }
        }

        return "{$label}: {$score}" . (!empty($parts) ? ' (' . implode(', ', $parts) . ')' : '');
    }

    /**
     * Quét link hỏng bằng API /api/check/broken-links của app "maintenance" (crawl toàn site
     * theo sitemap + link nội bộ, đồng bộ: gửi request rồi đợi JSON trả về, không stream).
     * Không còn tự quét nội dung post bằng regex; toàn bộ crawl do maintenance thực hiện.
     */
    function check_broken_links()
    {
        $url = home_url('/');

        // limit cao để lấy đủ entries sitemap trong report; crawl vẫn đi hết toàn site,
        // limit chỉ giới hạn số URL liệt kê lại trong sitemap_report/llms_report.
        $res = est_maintenance_api_get('/api/check/broken-links', ['url' => $url, 'limit' => 500], [
            // Crawl toàn site có thể lâu; API bên maintenance tự giới hạn timeout, ở đây chỉ nới
            // thời gian chờ phía WordPress để không cắt ngang trước khi maintenance trả JSON.
            'timeout' => 300,
        ]);

        if (!$res['ok']) {
            if ($res['error'] === 'not_configured') {
                return [
                    'status'  => true,
                    'message' => "- Maintenance API URL chưa được cấu hình (Settings), bỏ qua check broken links.",
                ];
            }

            return [
                'status'  => false,
                'message' => "- Không gọi được broken-links qua maintenance: {$res['error']}",
            ];
        }

        $data = $res['data']['data'] ?? [];
        $pages = $data['pages'] ?? [];
        $links = $data['links'] ?? [];
        $summary = $data['summary'] ?? [];
        $this->last_crawl_pages = $pages;
        $this->last_sitemap_report = $data['sitemap_report'] ?? [];

        $broken_pages = array_values(array_filter($pages, function ($p) {
            $status = (int) ($p['final_status'] ?? 0);
            return $status === 0 || $status >= 400 || !empty($p['error']);
        }));

        $broken_external = array_values(array_filter($links, function ($l) {
            return ($l['scope'] ?? '') === 'external' && in_array($l['type'] ?? '', ['broken', 'error'], true);
        }));

        $lines = ["URL: {$url}"];
        $lines[] = sprintf(
            'Đã crawl %d trang, %d liên kết duy nhất.',
            (int) ($summary['pages']['crawled'] ?? count($pages)),
            (int) ($summary['links']['unique'] ?? count($links))
        );

        if (empty($broken_pages) && empty($broken_external)) {
            $lines[] = '- Không phát hiện trang hoặc liên kết nào bị lỗi.';
            est_add_log('Check broken links', 'success', implode("\n", $lines), 'broken_links');

            return [
                'status'  => true,
                'message' => implode("\n", $lines),
            ];
        }

        // Giới hạn 200 dòng mỗi loại để message không phình to bất thường trên site rất lớn;
        // đây là các URL cần khắc phục nên ưu tiên liệt kê đủ trong phạm vi hợp lý.
        foreach (array_slice($broken_pages, 0, 200) as $p) {
            $status = (int) ($p['final_status'] ?? 0);
            $detail = !empty($p['error']) ? $p['error'] : "HTTP {$status}";
            $lines[] = "- [Trang] {$p['url']} → {$detail}";
        }
        if (count($broken_pages) > 200) {
            $lines[] = '- … và ' . (count($broken_pages) - 200) . ' trang lỗi khác (xem báo cáo đầy đủ trên maintenance).';
        }

        foreach (array_slice($broken_external, 0, 200) as $l) {
            $status = $l['final_status'] ?? $l['status'] ?? null;
            $detail = !empty($l['error']) ? $l['error'] : 'HTTP ' . ($status ?? 'n/a');
            $source = $l['source_pages'][0] ?? '';
            $lines[] = "- [Link ngoài] {$l['url']} → {$detail}" . ($source ? " (trên trang {$source})" : '');
        }
        if (count($broken_external) > 200) {
            $lines[] = '- … và ' . (count($broken_external) - 200) . ' link ngoài hỏng khác (xem báo cáo đầy đủ trên maintenance).';
        }

        $message = implode("\n", $lines);
        est_add_log('Check broken links', 'error', $message, 'broken_links');

        return [
            'status'  => false,
            'message' => $message,
        ];
    }

    public function is_valid_url($url)
    {
        if (empty($url)) {
            return false;
        }

        $url = trim($url);

        // loại link rác
        if (
            $url === '#' ||
            str_starts_with($url, 'javascript:') ||
            str_starts_with($url, 'mailto:') ||
            str_starts_with($url, 'tel:')
        ) {
            return false;
        }

        // URL nội bộ dạng /page/2
        if (str_starts_with($url, '/')) {
            return true;
        }

        // Chỉ cho phép http / https
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }

        // Check cú pháp URL cơ bản
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        // Parse host
        $host = parse_url($url, PHP_URL_HOST);

        if (!$host) {
            return false;
        }

        //  host không có dấu chấm → loại (page, localhost, abc)
        if (strpos($host, '.') === false) {
            return false;
        }

        if (!preg_match('/\.[a-z]{2,}$/i', $host)) {
            return false;
        }

        return true;
    }

    /**
     * Check SEO & Analytics. Message gồm:
     * 1. Link sitemap gốc (lấy từ robots.txt hoặc đường dẫn mặc định, không liệt kê sitemap con);
     * 2. Các trang đang noindex và/hoặc nofollow (dựa trên data.pages[].indexing của lần crawl
     *    /api/check/broken-links chạy ngay trước đó, nên không crawl lần hai);
     * 3. Cảnh báo nếu trang chủ chưa có GTM/gtag (chỉ hiện khi thiếu).
     */
    function check_seo_analytics()
    {
        $site_url = home_url('/');
        $pages = $this->last_crawl_pages;
        $errs = [];
        $lines = ["URL: {$site_url}"];

        // 1. Link sitemap gốc (file đầu tiên maintenance đọc được, ví dụ sitemap_index.xml);
        // không liệt kê các sitemap con.
        $sitemap_urls = [];
        $root_sitemap = $this->last_sitemap_report['url'] ?? ($this->last_sitemap_report['files'][0]['url'] ?? '');
        if (!empty($root_sitemap)) {
            $sitemap_urls[] = $root_sitemap;
        }

        if (empty($pages) && empty($sitemap_urls)) {
            // check_broken_links() chưa chạy/lỗi: vẫn lấy được link sitemap bằng API riêng.
            $res = est_maintenance_api_get('/api/check/sitemap', ['url' => $site_url, 'limit' => 1]);

            if (!$res['ok']) {
                if ($res['error'] === 'not_configured') {
                    return [
                        'status'  => true,
                        'message' => "- Maintenance API URL chưa được cấu hình (Settings), bỏ qua check sitemap/tracking.",
                    ];
                }

                return [
                    'status'  => false,
                    'message' => "- Không đọc được sitemap qua maintenance: {$res['error']}",
                ];
            }

            if (!empty($res['data']['url'])) {
                $sitemap_urls[] = $res['data']['url'];
            }
        }

        if (empty($sitemap_urls)) {
            $lines[] = '- Sitemap: không tìm thấy';
            $errs[] = 'sitemap_missing';
        } else {
            $lines[] = "- Sitemap: {$sitemap_urls[0]}";
        }

        // 2. Trang noindex / nofollow.
        if (empty($pages)) {
            $lines[] = '- Chưa có dữ liệu crawl nên chưa kiểm tra được noindex/nofollow (check broken links chưa chạy hoặc lỗi).';
        } else {
            $flagged = [];
            foreach ($pages as $p) {
                $indexing = $p['indexing'] ?? [];
                $noindex  = ($indexing['status'] ?? '') === 'noindex';
                $nofollow = ($indexing['following']['status'] ?? '') === 'nofollow';
                if (!$noindex && !$nofollow) {
                    continue;
                }

                $tags = [];
                $reasons = [];
                if ($noindex) {
                    $tags[] = 'noindex';
                    $reasons = array_merge($reasons, (array) ($indexing['reasons'] ?? []));
                }
                if ($nofollow) {
                    $tags[] = 'nofollow';
                    $reasons = array_merge($reasons, (array) ($indexing['following']['reasons'] ?? []));
                }

                $flagged[] = sprintf(
                    '- %s → %s%s',
                    $p['url'] ?? ($p['final_url'] ?? ''),
                    implode(', ', $tags),
                    empty($reasons) ? '' : ' (' . implode('; ', array_unique($reasons)) . ')'
                );
            }

            if (empty($flagged)) {
                $lines[] = '- Không có trang nào noindex/nofollow.';
            } else {
                $errs[] = 'noindex_nofollow_pages';
                $lines[] = 'Trang noindex/nofollow (' . count($flagged) . '):';
                $lines = array_merge($lines, array_slice($flagged, 0, 200));
                if (count($flagged) > 200) {
                    $lines[] = '- … và ' . (count($flagged) - 200) . ' trang khác (xem báo cáo đầy đủ trên maintenance).';
                }
            }
        }

        // 3. GTM / gtag trên trang chủ: chỉ báo khi có vấn đề.
        $res = est_maintenance_api_get('/api/fetch', ['url' => $site_url]);

        if (!$res['ok']) {
            if ($res['error'] !== 'not_configured') {
                $lines[] = "- Không đọc được HTML trang chủ để kiểm tra GTM/gtag: {$res['error']}";
                $errs[] = 'site_fetch_error';
            }
        } else {
            $fetch = $res['data'];

            if (empty($fetch['error']) && (int) ($fetch['status'] ?? 0) === 200) {
                $html = $fetch['data'] ?? '';

                $has_gtm  = (bool) preg_match('/googletagmanager\.com\/gtm\.js/i', $html);
                $has_gtag = (bool) preg_match('/googletagmanager\.com\/gtag\/js/i', $html);

                if (!$has_gtm && !$has_gtag) {
                    $lines[] = '- Chưa phát hiện GTM hoặc gtag trên trang chủ';
                    $errs[] = 'no_gtm_gtag';
                }
            } else {
                $lines[] = '- Không truy cập được trang chủ để kiểm tra GTM/gtag: ' . $site_url;
                $errs[] = 'site_not_accessible';
            }
        }

        $message = implode("\n", $lines);
        est_add_log('Check SEO & Analytics', empty($errs) ? 'success' : 'error', $message, 'seo_analytics');

        return [
            'status'  => empty($errs),
            'message' => $message,
        ];
    }

    private function maintenance()
    {
        est_register_fatal_logger();
        est_timeline('Bắt đầu các bước bảo trì tháng');

        est_run_step('permission', 'Check File Permissions', 'Bước 1/6: đang kiểm tra quyền file', [$this, 'check_permission_files']);
        est_run_step('clean_database', 'Clean Database', 'Bước 2/6: đang dọn dẹp và tối ưu database', [$this, 'clean_database']);
        est_run_step('cache', 'Cache & Performance Optimization', 'Bước 3/6: đang xóa cache và tối ưu hiệu năng', [$this, 'optimize_performance']);
        est_run_step('speed', 'Test Speed', 'Bước 4/6: kiểm tra tốc độ', [$this, 'check_speed']);
        est_run_step('broken_links', 'Check broken links', 'Bước 5/6: đang quét link hỏng (có thể lâu)', [$this, 'check_broken_links']);
        est_run_step('seo_analytics', 'Check SEO & Analytics', 'Bước 6/6: đang kiểm tra SEO, sitemap và mã theo dõi', [$this, 'check_seo_analytics']);

        est_report();
    }

    function run()
    {
        $this->maintenance();
    }
}
