<?php

class Month
{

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

    function optimize_performance()
    {
        include_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $plugin = 'autoptimize/autoptimize.php';

        // 1. Check installed
        $installed_plugins = get_plugins();
        if (!isset($installed_plugins[$plugin])) {
            return [
                'status'  => false,
                'message' => "- Autoptimize plugin is not installed",
            ];
        }

        // 2. Check active
        if (!is_plugin_active($plugin)) {

            $result = activate_plugin($plugin);

            if (is_wp_error($result)) {
                return [
                    'status'  => false,
                    'message' => "- Failed to activate Autoptimize: " . $result->get_error_message(),
                ];
            }
        }

        $configs = [
            'autoptimize_cache_clean' => 0,
            'autoptimize_cache_fallback' => 'on',
            'autoptimize_cache_nogzip' => 'on',
            'autoptimize_cdn_url' => '',
            'autoptimize_css' => 'on',
            'autoptimize_css_aggregate'  => 'on',
            'autoptimize_css_datauris'  => 'on',
            'autoptimize_css_defer'  => '',
            'autoptimize_css_defer_inline'  => '',
            'autoptimize_css_exclude'  => ', admin-bar.min.css, dashicons.min.css, wp-content/cache/, wp-content/uploads/',
            'autoptimize_css_include_inline'  => 'on',
            'autoptimize_css_inline'  => '',
            'autoptimize_css_justhead'  => '',
            'autoptimize_enable_meta_ao_settings'  => 'on',
            'autoptimize_enable_site_config'  => 'on',
            'autoptimize_extra_settings'  => 'a:7:{s:31:"autoptimize_extra_radio_field_4";s:1:"1";s:34:"autoptimize_extra_checkbox_field_1";s:1:"1";s:34:"autoptimize_extra_checkbox_field_0";s:1:"1";s:34:"autoptimize_extra_checkbox_field_8";s:1:"1";s:30:"autoptimize_extra_text_field_2";s:0:"";s:30:"autoptimize_extra_text_field_7";s:0:"";s:30:"autoptimize_extra_text_field_3";s:0:"";}',
            'autoptimize_html'  => 'on',
            'autoptimize_html_keepcomments'  => 'on',
            'autoptimize_html_minify_inline'  => 'on',
            'autoptimize_imgopt_launched'  => 'on',
            'autoptimize_imgopt_settings'  => 'a:6:{s:31:"autoptimize_imgopt_text_field_6";s:0:"";s:33:"autoptimize_imgopt_select_field_2";s:1:"2";s:35:"autoptimize_imgopt_checkbox_field_4";s:1:"0";s:35:"autoptimize_imgopt_checkbox_field_3";s:1:"1";s:31:"autoptimize_imgopt_text_field_5";s:0:"";s:33:"autoptimize_imgopt_number_field_7";s:1:"2";}',
            'autoptimize_installed_before_compatibility'  => 'on',
            'autoptimize_js'  => 'on',
            'autoptimize_js_aggregate'  => 'on',
            'autoptimize_js_defer_inline'  => 'on',
            'autoptimize_js_defer_not_aggregate'  => '',
            'autoptimize_js_exclude'  => ', wp-includes/js/dist/, wp-includes/js/tinymce/, js/jquery/jquery.min.js',
            'autoptimize_js_forcehead'  => '',
            'autoptimize_js_include_inline'  => 'on',
            'autoptimize_js_justhead'  => '',
            'autoptimize_js_trycatch'  => '',
            'autoptimize_minify_excluded'  => 'on',
            'autoptimize_optimize_checkout'  => '',
            'autoptimize_optimize_logged'  => 'on',
            'autoptimize_service_availablity'  => 'a:3:{s:12:"extra_imgopt";a:3:{s:6:"status";s:2:"up";s:5:"hosts";a:1:{i:1;s:28:"https://sp-ao.shortpixel.ai/";}s:16:"launch-threshold";s:4:"4096";}s:7:"critcss";a:2:{s:6:"status";s:2:"up";s:5:"hosts";a:1:{i:1;s:24:"https://criticalcss.com/";}}s:9:"rapidload";a:1:{s:6:"status";s:4:"down";}}',
        ];

        if (class_exists('autoptimizeCache')) {
            autoptimizeCache::clearall();
        }

        return [
            'status'  => true,
            'message' => "- Autoptimize plugin is installed and active and removed cache",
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

        foreach (['mobile', 'desktop'] as $device) {
            if (isset($data[$device]['performance_score'])) {
                $has_score = true;
                $score   = (int) $data[$device]['performance_score'];
                $metrics = $data[$device]['metrics'] ?? [];

                $parts = [];
                foreach (['lcp', 'tbt', 'cls'] as $key) {
                    $display = $metrics[$key]['display_value'] ?? null;
                    if (!empty($display)) {
                        $parts[] = strtoupper($key) . ' ' . $display;
                    }
                }

                $lines[] = ucfirst($device) . ": {$score}/100" . (!empty($parts) ? ' (' . implode(', ', $parts) . ')' : '');
            } elseif (isset($errors_by_device[$device])) {
                $lines[] = ucfirst($device) . ': lỗi - ' . ($errors_by_device[$device]['message'] ?? 'unknown error');
            }
        }

        if (!$has_score) {
            return [
                'status'  => false,
                'message' => "- " . implode("\n- ", $lines),
            ];
        }

        return [
            'status'  => empty($errors_by_device),
            'message' => implode("\n", $lines),
        ];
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

    function check_broken_links()
    {

        $args = [
            'post_type'      => 'any',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
        ];

        $posts = get_posts($args);

        $broken_links = [];
        $seen = [];
        $message = '';

        foreach ($posts as $post) {
            $content = get_post_field('post_content', $post->ID);

            if (preg_match_all('/<a[^>]*href=["\']([^"\']*)["\'][^>]*>(.*?)<\/a>/i', $content, $matches)) {
                foreach ($matches[1] as $link) {

                    if (!empty($link)) {
                        if ($link === '#' || strpos($link, '#') !== false) {
                            continue;
                        }

                        // Check if the link is broken (this is a simplified check)
                        if (strpos($link, home_url()) === 0) {
                            $broken_links[] = [
                                'url' => $link,
                                'post_id' => $post->ID,
                                'type' => 'internal',
                                'permalink' => get_permalink($post->ID),
                            ];
                        } else {

                            $url = $this->is_valid_url($link);
                            $broken_links[] = [
                                'url' => $link,
                                'type' => 'external',
                                'status' => $url ? 'valid' : 'invalid',
                                'permalink' => get_permalink($post->ID),
                            ];
                        }
                    }
                }
            }
        }

        // Dùng maintenance's /api/fetch?content=head để check HTTP status của link ngoài (có retry/timeout
        // sẵn), thay vì wp_remote_head() không timeout. Nếu Maintenance API URL bị tắt hẳn (lưu rỗng có
        // chủ đích), fallback nguyên cách cũ (wp_remote_head trực tiếp) để không mất tính năng.
        $maintenance_options = get_option('maintenance_options', []);
        $maintenance_ok = array_key_exists('maintenance_api_url', $maintenance_options)
            ? !empty(trim($maintenance_options['maintenance_api_url']))
            : true; // chưa từng lưu setting → dùng URL mặc định public (xem EST_MAINTENANCE_API_URL_DEFAULT)

        foreach ($broken_links as $item) {
            $url = $item['url'];
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;

            if ($item['type'] === 'external' && $item['status'] === 'valid') {
                if ($maintenance_ok) {
                    $res = est_maintenance_api_get('/api/fetch', ['url' => $url]);

                    if (!$res['ok']) {
                        $message .= "- (error) $url found on page {$item['permalink']}: {$res['error']}\n";
                        continue;
                    }

                    $code = (int) ($res['data']['status'] ?? 0);
                    if (!empty($res['data']['error'])) {
                        $message .= "- (error) $url found on page {$item['permalink']}: {$res['data']['error']}\n";
                        continue;
                    }
                } else {
                    $response = wp_remote_head($url, ['timeout' => 15]);

                    if (is_wp_error($response)) {
                        $message .= "- (error) $url found on page {$item['permalink']}: " . $response->get_error_message() . "\n";
                        continue;
                    }

                    $code = (int) wp_remote_retrieve_response_code($response);
                }

                if (in_array($code, [401, 403], true)) {
                    $message .= "- (HTTP $code) $url found on page {$item['permalink']} \n";
                } elseif ($code === 404 || $code >= 500) {
                    $message .= "- (HTTP $code) $url found on page {$item['permalink']} (HTTP $code)\n";
                }
            } elseif ($item['type'] === 'external' && $item['status'] === 'invalid') {
                $message .= "- (HTTP) $url found on page {$item['permalink']}\n";
            }
        }

        if (empty($message)) {
            return [
                'status'  => true,
                'message' => "- No broken links found.",
            ];
        }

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

    function check_seo_analytics()
    {
        include_once ABSPATH . 'wp-admin/includes/plugin.php';
        $result = [];
        $message = '';
        $active_seo = null;
        $errs = [];
        $errs_seo = [];

        $seo_plugins = [
            'yoast' => [
                'name' => 'Yoast SEO',
                'file' => 'wordpress-seo/wp-seo.php',
            ],
            'rankmath' => [
                'name' => 'Rank Math',
                'file' => 'seo-by-rank-math/rank-math.php',
            ],
        ];

        foreach ($seo_plugins as $key => $plugin) {
            if (is_plugin_active($plugin['file'])) {
                $active_seo = $key;
                break;
            }
        }

        $message .= "SEO Plugins Status:\n";

        if (!$active_seo) {
            $message .= "- No SEO plugin detected (Yoast / Rank Math)\n";
            $errs[] = 'no_seo_plugin';
        } else {
            $message .= $seo_plugins[$active_seo]['name'] . " is active\n";
        }

        // 2. CHECK SITEMAP URL
        $sitemaps = [
            'yoast'    => home_url('/sitemap_index.xml'),
            'rankmath' => home_url('/sitemap_index.xml'),
        ];

        $sitemap_url = $sitemaps[$active_seo] ?? null;

        // Check sitemap URL qua maintenance's /api/fetch?content=head (chỉ lấy <head>).
        $res = est_maintenance_api_get('/api/fetch', ['url' => $sitemap_url, 'content' => 'head']);

        if (!$res['ok'] && $res['error'] === 'not_configured') {
            $message .= "- Maintenance API URL chưa được cấu hình (Settings), bỏ qua check sitemap/tracking.\n";
            $errs[] = 'maintenance_not_configured';
        } elseif (!$res['ok']) {
            $message .= " Failed to fetch sitemap: " . $res['error'] . "\n";
            $errs[] = 'sitemap_fetch_error';
        } else {
            $fetch = $res['data'];

            if (empty($fetch['error']) && (int) ($fetch['status'] ?? 0) === 200) {
                $message .= "- Sitemap is accessible: " . $sitemap_url . "\n";
            } else {
                $message .= "- Sitemap is not accessible: " . $sitemap_url . " (HTTP " . ($fetch['status'] ?? 'n/a') . ($fetch['error'] ? ', ' . $fetch['error'] : '') . ")\n";
                $errs[] = 'sitemap_not_accessible';
            }
        }

        $site_url = home_url('/');
        $res = est_maintenance_api_get('/api/fetch', ['url' => $site_url]);

        $message .= "SEO & Analytics Check Results:\n";

        if (!$res['ok'] && $res['error'] === 'not_configured') {
            // Đã báo ở bước sitemap phía trên; không lặp lại lỗi.
        } elseif (!$res['ok']) {
            $message .= "- Failed to fetch site URL: " . $res['error'] . "\n";
            $errs[] = 'site_fetch_error';
        } else {
            $fetch = $res['data'];

            // check GA code, Search Console verification
            if (empty($fetch['error']) && (int) ($fetch['status'] ?? 0) === 200) {
                // Further checks can be implemented here
                $html = $fetch['data'] ?? '';

                $checks = [
                    'ga4' => [
                        'label'   => 'Google Analytics 4',
                        'pattern' => '/googletagmanager\.com\/gtag\/js/i',
                    ],
                    'gtm' => [
                        'label'   => 'Google Tag Manager',
                        'pattern' => '/googletagmanager\.com\/gtm\.js/i',
                    ],
                    'gsc' => [
                        'label'   => 'Google Search Console',
                        'pattern' => '/<meta\s+name=["\']google-site-verification["\']/i',
                    ],
                ];

                $tracking_results = [];

                foreach ($checks as $key => $check) {
                    if (preg_match($check['pattern'], $html) != 1) continue;
                    $tracking_results[$key] = [
                        'label'  => $check['label'],
                        'exists' => preg_match($check['pattern'], $html) === 1,
                    ];
                }


                /**
                 * Check results
                 * - If none found → warning
                 * - If some found → list results
                 */
                if (empty($tracking_results)) {
                    $message .= "- No tracking codes found on the site.\n";
                } else {
                    foreach ($tracking_results as $r) {
                        if ($r['exists']) {
                            $message .= "    {$r['label']} found\n";
                        } else {
                            // $message .= "    {$r['label']} NOT found\n";
                            // $errs_seo[] = 'missing_' . strtolower(str_replace(' ', '_', $r['label']));
                        }
                    }
                }
            } else {
                $message .= "- Site URL is not accessible: " . $site_url;
                $errs[] = 'site_not_accessible';
            }
        }

        return [
            'status'  => empty($errs) ? true : false,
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
