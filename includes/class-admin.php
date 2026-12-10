<?php
/**
 * WordPress Admin Settings & Local Pairing Payload Generator for OpenWoo Companion.
 */

defined('ABSPATH') || exit;

class OpenWoo_Admin {

    private $generated_payload = null;

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu_page']);
    }

    public function add_menu_page() {
        $page = add_submenu_page(
            'woocommerce',
            __('OpenWoo Companion', 'openwoo-companion'),
            __('OpenWoo Companion', 'openwoo-companion'),
            'manage_woocommerce',
            'openwoo-companion',
            [$this, 'render_page']
        );
        if ($page) {
            add_action('load-' . $page, [$this, 'prepare_page']);
        }
    }

    public function prepare_page() {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        nocache_headers();
        $this->handle_actions($this->generated_payload);
        if (is_array($this->generated_payload)) {
            wp_enqueue_script('openwoo-qrcode', OPENWOO_COMPANION_URL . 'assets/vendor/qrcode.js', [], '2.0.4', true);
            wp_enqueue_script('openwoo-pairing', OPENWOO_COMPANION_URL . 'assets/pairing.js', ['openwoo-qrcode'], OPENWOO_COMPANION_VERSION, true);
        }
    }

    public function render_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'openwoo-companion'));
        }

        $allowed_origins = (string) get_option('openwoo_allowed_origins', '');
        $session_timeout = (int) get_option('openwoo_session_timeout', 24);
        $tracking_status = (string) get_option('openwoo_tracking_order_status', 'none');
        $active_sessions = OpenWoo_Auth::count_active_sessions();
        $statuses        = OpenWoo_Orders::get_available_statuses();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('OpenWoo Companion', 'openwoo-companion'); ?></h1>
            <p><?php
                /* translators: %s: OpenWoo REST API path. */
                printf(esc_html__('Connect OpenWoo clients through %s with WooCommerce REST API keys or WordPress Application Passwords.', 'openwoo-companion'), '<code dir="ltr">/wp-json/openwoo/v1/</code>');
            ?></p>

            <?php settings_errors('openwoo_companion'); ?>

            <h2><?php esc_html_e('Pair a phone or web app', 'openwoo-companion'); ?></h2>
            <p><?php
                /* translators: %s: WordPress account login. */
                printf(esc_html__('Create a WooCommerce REST API key for your WordPress account (%s). The consumer secret is shown only once.', 'openwoo-companion'), '<bdi><code>' . esc_html(wp_get_current_user()->user_login) . '</code></bdi>');
            ?> <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=advanced&section=keys')); ?>"><?php esc_html_e('Manage WooCommerce API keys', 'openwoo-companion'); ?></a></p>

            <form method="post" style="margin-bottom: 16px;">
                <?php wp_nonce_field('openwoo_generate_key', 'openwoo_generate_key_nonce'); ?>
                <label for="openwoo_key_permissions"><strong><?php esc_html_e('Permissions:', 'openwoo-companion'); ?></strong></label>
                <select id="openwoo_key_permissions" name="openwoo_key_permissions">
                    <option value="read_write"><?php esc_html_e('Read/Write (Orders, Tracking, Products, Customers)', 'openwoo-companion'); ?></option>
                    <option value="read"><?php esc_html_e('Read Only', 'openwoo-companion'); ?></option>
                </select>
                <?php submit_button(__('Generate pairing QR', 'openwoo-companion'), 'primary', 'openwoo_generate_key', false); ?>
            </form>

            <?php if (is_array($this->generated_payload)) : ?>
                <div id="openwoo-pairing" class="notice notice-warning" style="padding: 12px 16px;">
                    <p><strong><?php esc_html_e('Open OpenWoo and choose Scan QR Code.', 'openwoo-companion'); ?></strong></p>
                    <canvas id="openwoo-pairing-qr" style="max-width: 100%; height: auto;" role="img" aria-label="<?php esc_attr_e('OpenWoo store pairing QR code', 'openwoo-companion'); ?>" hidden></canvas>
                    <p><?php esc_html_e('This payload grants the same access as your API key and will only be shown once.', 'openwoo-companion'); ?></p>
                    <details id="openwoo-pairing-fallback">
                        <summary><?php esc_html_e('Copy pairing JSON', 'openwoo-companion'); ?></summary>
                        <p><textarea id="openwoo-pairing-json" rows="3" class="large-text code" aria-label="<?php esc_attr_e('Copy pairing JSON', 'openwoo-companion'); ?>" dir="ltr" readonly><?php echo esc_textarea(wp_json_encode($this->generated_payload, JSON_UNESCAPED_SLASHES)); ?></textarea></p>
                        <p>
                            <button id="openwoo-copy-pairing" type="button" class="button" hidden><?php esc_html_e('Copy JSON', 'openwoo-companion'); ?></button>
                            <span id="openwoo-copy-status" role="status" hidden><?php esc_html_e('Pairing JSON copied.', 'openwoo-companion'); ?></span>
                        </p>
                    </details>
                </div>
            <?php endif; ?>

            <hr>
            <h2><?php esc_html_e('Security & Workflow Settings', 'openwoo-companion'); ?></h2>
            <form method="post">
                <?php wp_nonce_field('openwoo_save_settings', 'openwoo_settings_nonce'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="openwoo_allowed_origins"><?php esc_html_e('Allowed Webapp Origins (CORS)', 'openwoo-companion'); ?></label></th>
                        <td>
                            <textarea id="openwoo_allowed_origins" name="openwoo_allowed_origins" rows="4" class="large-text code" dir="ltr" placeholder="https://app.example.com&#10;http://localhost:8080"><?php echo esc_textarea($allowed_origins); ?></textarea>
                            <p class="description"><?php
                                printf(
                                    /* translators: 1: HTTPS origin example, 2: local origin example, 3: wildcard. */
                                    esc_html__('Enter one origin per line, such as %1$s or %2$s. Avoid %3$s in production.', 'openwoo-companion'),
                                    '<code dir="ltr">https://scanner.example.com</code>',
                                    '<code dir="ltr">http://localhost:8080</code>',
                                    '<code>*</code>'
                                );
                            ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="openwoo_session_timeout"><?php esc_html_e('Webapp Session Timeout', 'openwoo-companion'); ?></label></th>
                        <td>
                            <select id="openwoo_session_timeout" name="openwoo_session_timeout">
                                <?php
                                // Reuse the duration translations from WordPress core.
                                $durations = get_translations_for_domain('default');
                                foreach ([1, 8, 24, 168, 720] as $hours) {
                                    $days = intdiv($hours, 24);
                                    $label = $hours <= 24
                                        ? sprintf($durations->translate_plural('%s hour', '%s hours', $hours), number_format_i18n($hours))
                                        : sprintf($durations->translate_plural('%s day', '%s days', $days), number_format_i18n($days));
                                    printf(
                                        '<option value="%s"%s>%s</option>',
                                        esc_attr((string) $hours),
                                        selected($session_timeout, $hours, false),
                                        esc_html($label)
                                    );
                                }
                                ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="openwoo_tracking_order_status"><?php esc_html_e('Order Status After Tracking Scan', 'openwoo-companion'); ?></label></th>
                        <td>
                            <select id="openwoo_tracking_order_status" name="openwoo_tracking_order_status">
                                <option value="none"<?php selected($tracking_status, 'none'); ?>><?php esc_html_e('Do not change automatically', 'openwoo-companion'); ?></option>
                                <?php foreach ($statuses as $st) : ?>
                                    <option value="<?php echo esc_attr($st['status']); ?>"<?php selected($tracking_status, $st['status']); ?>>
                                        <?php echo esc_html($st['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Active Webapp Sessions', 'openwoo-companion'); ?></th>
                        <td>
                            <strong><?php echo esc_html(number_format_i18n($active_sessions)); ?></strong>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save Settings', 'openwoo-companion'), 'primary', 'openwoo_save_settings', false); ?>
                <?php submit_button(
                    __('Revoke All Sessions', 'openwoo-companion'),
                    'secondary',
                    'openwoo_revoke_sessions',
                    false,
                    [
                        'style' => 'margin-inline-start:8px;',
                        'onclick' => 'return confirm(' . wp_json_encode(__('Sign out all active OpenWoo webapp sessions?', 'openwoo-companion'), JSON_HEX_APOS | JSON_HEX_QUOT) . ');',
                    ]
                ); ?>
            </form>
        </div>
        <?php
    }

    private function handle_actions(&$generated_payload) {
        if (isset($_POST['openwoo_generate_key'])) {
            if (!isset($_POST['openwoo_generate_key_nonce']) ||
                !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['openwoo_generate_key_nonce'])), 'openwoo_generate_key')) {
                return;
            }
            $perms = isset($_POST['openwoo_key_permissions']) ? sanitize_key(wp_unslash($_POST['openwoo_key_permissions'])) : 'read_write';
            if (!in_array($perms, ['read', 'write', 'read_write'], true)) {
                $perms = 'read_write';
            }
            $created = self::create_woocommerce_key(get_current_user_id(), $perms);
            if (is_wp_error($created)) {
                add_settings_error('openwoo_companion', 'key_error', $created->get_error_message(), 'error');
            } else {
                $generated_payload = $created;
                add_settings_error('openwoo_companion', 'key_created', __('New WooCommerce REST API key generated.', 'openwoo-companion'), 'updated');
            }
            return;
        }

        if (!isset($_POST['openwoo_settings_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['openwoo_settings_nonce'])), 'openwoo_save_settings')) {
            return;
        }

        if (isset($_POST['openwoo_revoke_sessions'])) {
            OpenWoo_Auth::revoke_all_sessions();
            add_settings_error('openwoo_companion', 'sessions_revoked', __('All OpenWoo sessions have been revoked.', 'openwoo-companion'), 'updated');
            return;
        }

        if (isset($_POST['openwoo_save_settings'])) {
            $origins = isset($_POST['openwoo_allowed_origins'])
                ? sanitize_textarea_field(wp_unslash($_POST['openwoo_allowed_origins']))
                : '';
            update_option('openwoo_allowed_origins', $origins);

            $timeout = isset($_POST['openwoo_session_timeout']) ? absint($_POST['openwoo_session_timeout']) : 24;
            if (!in_array($timeout, [1, 8, 24, 168, 720], true)) {
                $timeout = 24;
            }
            update_option('openwoo_session_timeout', $timeout);

            $status = isset($_POST['openwoo_tracking_order_status'])
                ? sanitize_key(wp_unslash($_POST['openwoo_tracking_order_status']))
                : 'none';
            update_option('openwoo_tracking_order_status', '' !== $status ? $status : 'none');

            add_settings_error('openwoo_companion', 'settings_saved', __('Settings saved.', 'openwoo-companion'), 'updated');
        }
    }

    public static function create_woocommerce_key($user_id, $permissions = 'read_write') {
        global $wpdb;

        if (!function_exists('wc_rand_hash') || !function_exists('wc_api_hash')) {
            return new WP_Error('openwoo_no_woo', __('WooCommerce key helpers unavailable.', 'openwoo-companion'));
        }

        $consumer_key    = 'ck_' . wc_rand_hash();
        $consumer_secret = 'cs_' . wc_rand_hash();

        $inserted = $wpdb->insert(
            $wpdb->prefix . 'woocommerce_api_keys',
            [
                'user_id'         => absint($user_id),
                'description'     => 'OpenWoo Companion (' . gmdate('Y-m-d H:i') . ' UTC)',
                'permissions'     => $permissions,
                'consumer_key'    => wc_api_hash($consumer_key),
                'consumer_secret' => $consumer_secret,
                'truncated_key'   => substr($consumer_key, -7),
            ],
            ['%d', '%s', '%s', '%s', '%s', '%s']
        );

        if (false === $inserted) {
            return new WP_Error('openwoo_db_error', __('Failed to create WooCommerce API key.', 'openwoo-companion'));
        }

        $url = home_url();
        if (0 === strpos($url, 'http://')) {
            $url = 'https://' . substr($url, 7);
        }

        return [
            'url'  => $url,
            'ck'   => $consumer_key,
            'cs'   => $consumer_secret,
            'name' => html_entity_decode((string) get_bloginfo('name'), ENT_QUOTES, 'UTF-8'),
        ];
    }
}
