<?php
/**
 * Plugin Name: OpenWoo Companion
 * Description: Secure REST API companion plugin for OpenWoo web, PWA, and iOS clients (dashboard, orders, ShipStation tracking, notes, products, customers, and pairing).
 * Plugin URI: https://openwoo.vercel.app/#setup
 * Version: 1.0.1
 * Author: Tsuga Digital
 * Author URI: https://tsuga.digital/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Requires at least: 6.2
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * Text Domain: openwoo-companion
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

define('OPENWOO_COMPANION_VERSION', '1.0.1');
define('OPENWOO_COMPANION_DIR', plugin_dir_path(__FILE__));
define('OPENWOO_COMPANION_URL', plugin_dir_url(__FILE__));

add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});

require_once OPENWOO_COMPANION_DIR . 'includes/class-auth.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-cors.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-orders.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-products.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-customers.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-dashboard.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-rest-controller.php';
require_once OPENWOO_COMPANION_DIR . 'includes/class-admin.php';

add_action('init', function () {
    load_plugin_textdomain('openwoo-companion', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

add_filter('load_textdomain_mofile', function ($mofile, $domain) {
    if ('openwoo-companion' !== $domain || is_readable($mofile) ||
        is_readable(substr($mofile, 0, -3) . '.l10n.php')) {
        return $mofile;
    }

    $filename = basename($mofile);
    if (!preg_match('/^openwoo-companion-([a-z]{2})(?:_([A-Z]{2}))?(?:_[a-z_]+)?\.mo$/D', $filename, $match)) {
        return $mofile;
    }

    // Older WordPress versions try the global language directory first.
    $packaged = OPENWOO_COMPANION_DIR . 'languages/' . $filename;
    if (is_readable($packaged) || is_readable(substr($packaged, 0, -3) . '.l10n.php')) {
        return $packaged;
    }

    // Use the matching script for Chinese and retain the Portuguese regional variant.
    $fallbacks = [
        'ar' => 'ar', 'bn' => 'bn_BD', 'cs' => 'cs_CZ', 'da' => 'da_DK', 'de' => 'de_DE',
        'es' => 'es_ES', 'et' => 'et', 'fa' => 'fa_IR', 'fi' => 'fi',
        'fr' => 'fr_FR', 'hi' => 'hi_IN', 'id' => 'id_ID', 'in' => 'id_ID',
        'it' => 'it_IT', 'ja' => 'ja', 'ko' => 'ko_KR', 'lt' => 'lt_LT',
        'lv' => 'lv', 'ms' => 'ms_MY', 'nb' => 'nb_NO', 'nl' => 'nl_NL',
        'no' => 'nb_NO', 'pl' => 'pl_PL', 'pt' => 'pt_PT', 'ro' => 'ro_RO', 'ru' => 'ru_RU',
        'sv' => 'sv_SE', 'sw' => 'sw', 'th' => 'th', 'tr' => 'tr_TR',
        'uk' => 'uk', 'vi' => 'vi', 'zh' => 'zh_CN',
    ];
    $language = $match[1];
    $region = $match[2] ?? '';
    if ('zh' === $language && in_array($region, ['HK', 'MO', 'TW'], true)) {
        $fallbacks['zh'] = 'zh_TW';
    } elseif ('pt' === $language && 'BR' === $region) {
        $fallbacks['pt'] = 'pt_BR';
    }

    return isset($fallbacks[$language])
        ? OPENWOO_COMPANION_DIR . 'languages/openwoo-companion-' . $fallbacks[$language] . '.mo'
        : $mofile;
}, 10, 2);

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            esc_html_e('OpenWoo Companion requires WooCommerce to be installed and active.', 'openwoo-companion');
            echo '</p></div>';
        });
        return;
    }

    OpenWoo_CORS::init();
    add_action('rest_api_init', [OpenWoo_REST_Controller::class, 'register_routes']);
    add_filter('rest_authentication_errors', [OpenWoo_Auth::class, 'clear_openwoo_auth_error'], 200, 1);

    if (is_admin()) {
        new OpenWoo_Admin();
    }
});

register_activation_hook(__FILE__, function () {
    if (false === get_option('openwoo_session_timeout')) {
        add_option('openwoo_session_timeout', 24);
    }
    if (false === get_option('openwoo_tracking_order_status')) {
        add_option('openwoo_tracking_order_status', 'none');
    }
    if (false === get_option('openwoo_allowed_origins')) {
        add_option('openwoo_allowed_origins', "http://localhost:8080\nhttp://127.0.0.1:8080");
    }
    if (false === get_option('openwoo_sessions')) {
        add_option('openwoo_sessions', [], '', false);
    }
});

register_deactivation_hook(__FILE__, function () {
    delete_option('openwoo_sessions');
});
