<?php
/**
 * Standalone PHP CLI unit tests for OpenWoo Companion pure logic (auth, CORS, tracking, prices).
 * Run: php wp-companion-plugin/openwoo-companion/tests/run-tests.php
 */

define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60);
define('HOUR_IN_SECONDS', 3600);
define('DAY_IN_SECONDS', 86400);

function wp_parse_url($url) { return parse_url($url); }
function sanitize_key($key) { return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)); }
function sanitize_text_field($str) { return trim(strip_tags((string) $str)); }
function home_url() { return 'http://shop.example.com'; }
function site_url() { return 'http://shop.example.com'; }
function get_option($name, $default = false) { return $default; }
function wc_get_price_decimals() { return $GLOBALS['price_decimals'] ?? 2; }

class WP_Error {}
function is_wp_error($error) { return $error instanceof WP_Error; }

require_once __DIR__ . '/../includes/class-auth.php';
require_once __DIR__ . '/../includes/class-cors.php';
require_once __DIR__ . '/../includes/class-orders.php';
require_once __DIR__ . '/../includes/class-products.php';

$passed = 0;
$failed = 0;

function assert_eq($actual, $expected, $label) {
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL [$label]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
    }
}

assert_eq(OpenWoo_CORS::normalize_origin('https://App.Example.com:8443/path'), 'https://app.example.com:8443', 'normalize https with port');
assert_eq(OpenWoo_CORS::normalize_origin('http://localhost:8080/'), 'http://localhost:8080', 'normalize localhost');
assert_eq(OpenWoo_CORS::normalize_origin('javascript:alert(1)'), '', 'reject non-http scheme');
assert_eq(OpenWoo_CORS::normalize_origin('null'), '', 'reject null origin');
assert_eq(OpenWoo_CORS::is_origin_allowed('https://app.example.com', ['https://app.example.com']), true, 'allowlisted origin passes');
assert_eq(OpenWoo_CORS::is_origin_allowed('https://evil.example.com', ['https://app.example.com']), false, 'unlisted origin rejected');

assert_eq(OpenWoo_Auth::permission_allows('read_write', 'read'), true, 'read_write allows read');
assert_eq(OpenWoo_Auth::permission_allows('read_write', 'write'), true, 'read_write allows write');
assert_eq(OpenWoo_Auth::permission_allows('read', 'read'), true, 'read allows read');
assert_eq(OpenWoo_Auth::permission_allows('read', 'write'), false, 'read blocks write');
assert_eq(OpenWoo_Auth::permission_allows('write', 'read'), false, 'write blocks read');

$application_password_error = new WP_Error();
$other_auth_error = new WP_Error();
$GLOBALS['wp'] = (object) ['query_vars' => ['rest_route' => '/openwoo/v1/auth/session']];
$GLOBALS['wp_rest_application_password_status'] = $application_password_error;
assert_eq(OpenWoo_Auth::clear_openwoo_auth_error($application_password_error), null, 'ignore incidental core application password error on OpenWoo route');
assert_eq(OpenWoo_Auth::clear_openwoo_auth_error($other_auth_error), $other_auth_error, 'preserve other REST authentication errors');
$GLOBALS['wp']->query_vars['rest_route'] = '/wc/v3/orders';
assert_eq(OpenWoo_Auth::clear_openwoo_auth_error($application_password_error), $application_password_error, 'preserve core authentication error on other routes');
unset($GLOBALS['wp'], $GLOBALS['wp_rest_application_password_status']);

$now = time();
$sessions = [
    'expired' => ['expires_at' => $now - 10, 'created_at' => $now - 100],
    'valid1'  => ['expires_at' => $now + 600, 'created_at' => $now - 50],
    'valid2'  => ['expires_at' => $now + 600, 'created_at' => $now - 10],
];
$pruned = OpenWoo_Auth::prune_sessions($sessions);
assert_eq(array_keys($pruned), ['valid1', 'valid2'], 'prune removes expired session');
$limited = OpenWoo_Auth::enforce_session_limit($pruned, 2);
assert_eq(array_keys($limited), ['valid2'], 'enforce_session_limit evicts oldest to make room');
assert_eq(strlen(OpenWoo_Auth::hash_token('ow_abc')), 64, 'sha256 token hash length');

assert_eq(OpenWoo_Orders::sanitize_tracking_number("  7321 3123 4567 8901!\n"), '7321312345678901', 'tracking sanitization strips spaces/punctuation');
assert_eq(OpenWoo_Orders::normalize_statuses(['wc-processing', 'completed', 'wc-processing']), ['processing', 'completed'], 'normalize order statuses');

assert_eq(OpenWoo_Products::sanitize_price('19.99'), '19.99', 'valid decimal price');
assert_eq(OpenWoo_Products::sanitize_price('-5.00'), '0.00', 'negative price clamped to 0');
assert_eq(OpenWoo_Products::sanitize_price(''), '', 'empty price preserved');
assert_eq(OpenWoo_Products::sanitize_price('abc'), '', 'non-numeric price rejected');
$GLOBALS['price_decimals'] = 3;
assert_eq(OpenWoo_Products::sanitize_price('1.234'), '1.234', 'store price precision is preserved');

echo "OpenWoo Companion PHP tests: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
