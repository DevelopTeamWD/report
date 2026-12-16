<?php

class Plugins
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_required_plugins_page']);
        add_action('admin_notices', [$this, 'required_plugins_notice'], 99999999);
        add_action('admin_post_est_install_plugins', [$this, 'install_required_plugins']);
    }

    /**
     * 🔥 Menu page
     */
    public function register_required_plugins_page()
    {
        add_submenu_page(
            'tools.php',
            'Required Plugins',
            'Required Plugins',
            'manage_options',
            'est-required-plugins',
            [$this, 'required_plugins_page'],
        );
    }

    /**
     * 🔥 Page UI
     */
    public function required_plugins_page()
    {
        $plugins = $this->get_missing_plugins();

        $need_action = array_filter($plugins, function ($p) {
            return $p['status'] !== 'active';
        });
?>
        <div class="wrap">
            <h1>Required Plugins</h1>
            <h3>Please install and activate required plugins:</h3>

            <ul>
                <?php foreach ($plugins as $plugin) : ?>
                    <li>
                        <?php
                        echo $plugin['status'] === 'active' ? '✅' : '❌';
                        echo ' ' . esc_html($plugin['name']) . ' (' . $plugin['status'] . ')';
                        ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if (!empty($need_action)) : ?>
                <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=est_install_plugins'), 'est_install_plugins'); ?>" class="button button-primary">
                    Install & Activate Plugins
                </a>
                <a href="<?php echo admin_url('tools.php?page=est-maintenance'); ?>" class="button" style="margin-left:8px;">
                    Skip
                </a>
            <?php else: ?>
                <a href="<?php echo admin_url('tools.php?page=est-maintenance'); ?>" class="button button-primary">
                    Settings
                </a>
                <script>
                    setTimeout(() => {
                        window.location.href = "<?php echo admin_url('tools.php?page=est-maintenance'); ?>";
                    }, 0);
                </script>
            <?php endif; ?>

            <?php if (isset($_GET['installed'])) : ?>
                <div class="notice notice-success">
                    <p>Plugins installed & activated successfully!</p>
                </div>
            <?php endif; ?>
        </div>
<?php
    }

    /**
     * 🔥 Required plugins list. WP Mail SMTP chỉ được thêm vào danh sách khi site chưa có
     * sẵn plugin SMTP nào khác đang hoạt động (xem has_configured_smtp_plugin()), để không đề
     * xuất cài chồng 2 plugin SMTP lên nhau.
     */
    private function get_required_plugins()
    {
        $plugins = [];

        if (!$this->has_configured_smtp_plugin()) {
            $plugins = ['wp-mail-smtp/wp_mail_smtp.php' => 'WP Mail SMTP'] + $plugins;
        }

        return $plugins;
    }

    /**
     * Các plugin gửi mail/SMTP phổ biến khác ngoài WP Mail SMTP. Chỉ cần plugin đang active là
     * coi như site đã có giải pháp SMTP riêng (không đọc sâu cấu hình nội bộ của từng plugin vì
     * cấu trúc dữ liệu đó có thể đổi giữa các phiên bản và không phải API công khai).
     *
     * @return string[] plugin_file => tên hiển thị
     */
    private function get_other_smtp_plugins()
    {
        return [
            'easy-wp-smtp/easy-wp-smtp.php'   => 'Easy WP SMTP',
            'post-smtp/postman-smtp.php'      => 'Post SMTP',
            'fluent-smtp/fluent-smtp.php'     => 'FluentSMTP',
            'wp-smtp/wp-smtp.php'             => 'WP SMTP',
            'smtp-mailer/smtp-mailer.php'     => 'SMTP Mailer',
            'mailgun/mailgun.php'             => 'Mailgun for WordPress',
            'sendgrid-email-delivery-simplified/wpsendgrid.php' => 'SendGrid',
            'wp-ses/wp-ses.php'               => 'WP Offload SES',
        ];
    }

    /**
     * Site đã có plugin SMTP nào khác (không phải WP Mail SMTP) đang active chưa.
     */
    public function has_configured_smtp_plugin()
    {
        if (!function_exists('is_plugin_active')) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        foreach ($this->get_other_smtp_plugins() as $plugin_file => $name) {
            if (is_plugin_active($plugin_file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 🔥 Check status
     */
    public function get_missing_plugins()
    {
        if (!function_exists('is_plugin_active')) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $required = $this->get_required_plugins();
        $result = [];

        foreach ($required as $plugin => $name) {

            $path = WP_PLUGIN_DIR . '/' . $plugin;

            if (!file_exists($path)) {
                $status = 'not_installed';
            } elseif (!is_plugin_active($plugin)) {
                $status = 'inactive';
            } else {
                $status = 'active';
            }

            $result[$plugin] = [
                'status' => $status,
                'name'   => $name,
            ];
        }

        return $result;
    }

    /**
     * Kiểm tra yêu cầu server mà plugin cần để chạy bảo trì.
     *
     * @return string[] danh sách lỗi, rỗng nếu đủ
     */
    private function get_environment_errors()
    {
        $errors = [];

        if (!class_exists('ZipArchive')) {
            $errors[] = 'PHP extension "zip" (ZipArchive) is not enabled. Backup and restore will fail. Please enable it on the hosting (php.ini: extension=zip).';
        }

        return $errors;
    }

    /**
     *  Admin notice: gộp lỗi server và plugin thiếu vào một thông báo duy nhất.
     */
    public function required_plugins_notice()
    {
        if (!current_user_can('install_plugins')) {
            return;
        }

        $items = [];

        // Lỗi môi trường server (độc lập với trạng thái plugin).
        foreach ($this->get_environment_errors() as $error) {
            $items[] = esc_html($error);
        }

        // Plugin bắt buộc chưa cài hoặc chưa bật.
        foreach ($this->get_missing_plugins() as $plugin_file => $data) {
            if ($data['status'] === 'active') {
                continue;
            }

            $slug = dirname($plugin_file);

            if ($data['status'] === 'not_installed') {
                $url = wp_nonce_url(
                    admin_url('update.php?action=install-plugin&plugin=' . $slug),
                    'install-plugin_' . $slug
                );
                $button = '<a href="' . esc_url($url) . '" class="button button-primary button-small">Install</a>';
            } else {
                $url = wp_nonce_url(
                    admin_url('plugins.php?action=activate&plugin=' . urlencode($plugin_file)),
                    'activate-plugin_' . $plugin_file
                );
                $button = '<a href="' . esc_url($url) . '" class="button button-primary button-small">Activate</a>';
            }

            $items[] = esc_html($data['name']) . ' (' . esc_html($data['status']) . ') - ' . $button;
        }

        if (empty($items)) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>EST Maintenance: requirements missing</strong></p><ul style="list-style:disc;padding-left:20px;">';
        foreach ($items as $item) {
            echo '<li>' . $item . '</li>';
        }
        echo '</ul></div>';
    }

    /**
     * 🚀 Install + Activate
     */
    public function install_required_plugins()
    {
        if (!current_user_can('install_plugins')) {
            wp_die('Permission denied');
        }

        check_admin_referer('est_install_plugins');

        include_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        include_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        include_once ABSPATH . 'wp-admin/includes/plugin.php';

        $plugins = $this->get_missing_plugins();

        $upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());

        foreach ($plugins as $plugin_file => $data) {

            $slug = dirname($plugin_file);

            if ($data['status'] === 'not_installed') {

                $api = plugins_api('plugin_information', [
                    'slug' => $slug
                ]);

                if (!is_wp_error($api)) {
                    $upgrader->install($api->download_link);
                }
            }

            if ($data['status'] !== 'active') {
                if (!is_plugin_active($plugin_file)) {
                    activate_plugin($plugin_file);
                }
            }
        }

        wp_safe_redirect(admin_url('admin.php?page=est-required-plugins&installed=1'));
        exit;
    }
}

// 🔥 init class
new Plugins();
