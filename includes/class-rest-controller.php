<?php
/**
 * REST route registration for /wp-json/openwoo/v1/*.
 */

defined('ABSPATH') || exit;

class OpenWoo_REST_Controller {

    const REST_NAMESPACE = 'openwoo/v1';

    public static function register_routes() {
        register_rest_route(self::REST_NAMESPACE, '/auth/session', [
            'methods'             => ['POST', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_create_session'],
            'permission_callback' => [__CLASS__, 'check_session_create_permissions'],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/auth/logout', [
            'methods'             => ['POST', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_logout'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
            },
        ]);

        register_rest_route(self::REST_NAMESPACE, '/capabilities', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_capabilities'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
            },
        ]);

        register_rest_route(self::REST_NAMESPACE, '/dashboard', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_dashboard'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
            },
            'args'                => [
                'after'  => ['type' => 'string', 'required' => false],
                'before' => ['type' => 'string', 'required' => false],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/orders', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_list_orders'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
            },
            'args'                => [
                'page'     => ['type' => 'integer', 'default' => 1, 'minimum' => 1],
                'per_page' => ['type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100],
                'status'   => ['type' => 'string', 'default' => 'any'],
                'search'   => ['type' => 'string', 'default' => ''],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/orders/(?P<id>\d+)', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_get_order'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
            },
        ]);

        register_rest_route(self::REST_NAMESPACE, '/orders/(?P<id>\d+)/status', [
            'methods'             => ['PUT', 'POST', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_update_order_status'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'write');
            },
            'args'                => [
                'status' => ['type' => 'string', 'required' => true],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/orders/(?P<id>\d+)/tracking', [
            'methods'             => ['POST', 'PUT', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_assign_tracking'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'write');
            },
            'args'                => [
                'tracking_number' => ['type' => 'string', 'required' => true],
                'carrier'         => ['type' => 'string', 'default' => 'canada_post'],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/orders/(?P<id>\d+)/notes', [
            [
                'methods'             => ['GET', 'OPTIONS'],
                'callback'            => [__CLASS__, 'handle_get_order_notes'],
                'permission_callback' => function ($request) {
                    return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'read');
                },
            ],
            [
                'methods'             => ['POST'],
                'callback'            => [__CLASS__, 'handle_add_order_note'],
                'permission_callback' => function ($request) {
                    return OpenWoo_Auth::check_permission($request, 'edit_shop_orders', 'write');
                },
                'args'                => [
                    'note'          => ['type' => 'string', 'required' => true],
                    'customer_note' => ['type' => 'boolean', 'default' => false],
                ],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/products', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_list_products'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'edit_products', 'read');
            },
            'args'                => [
                'page'     => ['type' => 'integer', 'default' => 1, 'minimum' => 1],
                'per_page' => ['type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100],
                'search'   => ['type' => 'string', 'default' => ''],
                'type'     => ['type' => 'string', 'default' => ''],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/products/(?P<id>\d+)', [
            [
                'methods'             => ['GET', 'OPTIONS'],
                'callback'            => [__CLASS__, 'handle_get_product'],
                'permission_callback' => function ($request) {
                    return OpenWoo_Auth::check_permission($request, 'edit_products', 'read');
                },
            ],
            [
                'methods'             => ['PUT', 'POST'],
                'callback'            => [__CLASS__, 'handle_update_product'],
                'permission_callback' => function ($request) {
                    return OpenWoo_Auth::check_permission($request, 'edit_products', 'write');
                },
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/customers', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_list_customers'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'list_users', 'read');
            },
            'args'                => [
                'page'     => ['type' => 'integer', 'default' => 1, 'minimum' => 1],
                'per_page' => ['type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100],
                'search'   => ['type' => 'string', 'default' => ''],
            ],
        ]);

        register_rest_route(self::REST_NAMESPACE, '/customers/(?P<id>\d+)', [
            'methods'             => ['GET', 'OPTIONS'],
            'callback'            => [__CLASS__, 'handle_get_customer'],
            'permission_callback' => function ($request) {
                return OpenWoo_Auth::check_permission($request, 'list_users', 'read');
            },
        ]);
    }

    public static function check_session_create_permissions($request) {
        if ('OPTIONS' === $request->get_method()) {
            return true;
        }
        $rate = OpenWoo_Auth::rate_limit($request, 'auth_session', 10, MINUTE_IN_SECONDS);
        if (is_wp_error($rate)) {
            return $rate;
        }
        $is_local = function_exists('wp_get_environment_type') && 'local' === wp_get_environment_type();
        if (!is_ssl() && !$is_local) {
            return new WP_Error('openwoo_https_required', __('HTTPS is required to create a session.', 'openwoo-companion'), ['status' => 403]);
        }
        return true;
    }

    public static function handle_create_session($request) {
        $auth = OpenWoo_Auth::authenticate_request($request, false);

        if (is_wp_error($auth)) {
            $body = $request->get_json_params();
            if (is_array($body)) {
                if (!empty($body['consumer_key']) && !empty($body['consumer_secret'])) {
                    $auth = OpenWoo_Auth::verify_credentials($body['consumer_key'], $body['consumer_secret']);
                } elseif (!empty($body['username']) && !empty($body['application_password'])) {
                    $auth = OpenWoo_Auth::verify_credentials($body['username'], $body['application_password']);
                }
            }
        }

        if (is_wp_error($auth)) {
            return $auth;
        }

        $user = $auth['user'];
        if (!user_can($user, 'edit_shop_orders') && !user_can($user, 'manage_woocommerce')) {
            return new WP_Error(
                'openwoo_forbidden',
                __('Account does not have WooCommerce management permissions.', 'openwoo-companion'),
                ['status' => 403]
            );
        }

        $remember = (bool) $request->get_param('remember');
        $session  = OpenWoo_Auth::create_session(
            $user,
            $auth['permissions'],
            $remember,
            OpenWoo_Auth::get_client_ip()
        );

        return rest_ensure_response([
            'token'       => $session['token'],
            'expires_at'  => $session['expires_at'],
            'permissions' => $auth['permissions'],
            'user'        => [
                'id'           => (int) $user->ID,
                'display_name' => (string) $user->display_name,
            ],
            'store'       => self::store_profile(),
        ]);
    }

    public static function handle_logout($request) {
        $auth = $request->get_param('_openwoo_auth');
        if (is_array($auth) && !empty($auth['token_hash'])) {
            OpenWoo_Auth::revoke_session($auth['token_hash']);
        }
        return rest_ensure_response(['success' => true]);
    }

    public static function handle_capabilities($request) {
        $auth = $request->get_param('_openwoo_auth');
        return rest_ensure_response([
            'version'            => OPENWOO_COMPANION_VERSION,
            'features'           => [
                'sessions',
                'dashboard',
                'orders',
                'tracking',
                'notes',
                'products',
                'variations',
                'customers',
            ],
            'permissions'        => is_array($auth) ? ($auth['permissions'] ?? 'read') : 'read',
            'store'              => self::store_profile(),
            'available_statuses' => OpenWoo_Orders::get_available_statuses(),
        ]);
    }

    public static function handle_dashboard($request) {
        $result = OpenWoo_Dashboard::get_summary(
            (string) $request->get_param('after'),
            (string) $request->get_param('before')
        );
        return rest_ensure_response($result);
    }

    public static function handle_list_orders($request) {
        $raw_status = (string) $request->get_param('status');
        $statuses   = array_filter(array_map('trim', explode(',', $raw_status)));
        $result     = OpenWoo_Orders::list_orders(
            (int) $request->get_param('page'),
            (int) $request->get_param('per_page'),
            $statuses,
            (string) $request->get_param('search')
        );
        return self::paginated_response($result);
    }

    public static function handle_get_order($request) {
        return rest_ensure_response(OpenWoo_Orders::get_order((int) $request['id']));
    }

    public static function handle_update_order_status($request) {
        return rest_ensure_response(
            OpenWoo_Orders::update_status((int) $request['id'], (string) $request->get_param('status'))
        );
    }

    public static function handle_assign_tracking($request) {
        return rest_ensure_response(
            OpenWoo_Orders::assign_tracking(
                (int) $request['id'],
                (string) $request->get_param('tracking_number'),
                (string) $request->get_param('carrier')
            )
        );
    }

    public static function handle_get_order_notes($request) {
        $private_only = filter_var($request->get_param('private_only'), FILTER_VALIDATE_BOOLEAN);
        return rest_ensure_response(OpenWoo_Orders::get_notes((int) $request['id'], $private_only));
    }

    public static function handle_add_order_note($request) {
        return rest_ensure_response(
            OpenWoo_Orders::add_note(
                (int) $request['id'],
                (string) $request->get_param('note'),
                (bool) $request->get_param('customer_note')
            )
        );
    }

    public static function handle_list_products($request) {
        $result = OpenWoo_Products::list_products(
            (int) $request->get_param('page'),
            (int) $request->get_param('per_page'),
            (string) $request->get_param('search'),
            (string) $request->get_param('type')
        );
        return self::paginated_response($result);
    }

    public static function handle_get_product($request) {
        return rest_ensure_response(OpenWoo_Products::get_product((int) $request['id']));
    }

    public static function handle_update_product($request) {
        $body = $request->get_json_params();
        if (!is_array($body)) {
            $body = $request->get_params();
        }
        return rest_ensure_response(OpenWoo_Products::update_product((int) $request['id'], $body));
    }

    public static function handle_list_customers($request) {
        $result = OpenWoo_Customers::list_customers(
            (int) $request->get_param('page'),
            (int) $request->get_param('per_page'),
            (string) $request->get_param('search')
        );
        return self::paginated_response($result);
    }

    public static function handle_get_customer($request) {
        return rest_ensure_response(OpenWoo_Customers::get_customer((int) $request['id']));
    }

    private static function paginated_response($result) {
        if (is_wp_error($result)) {
            return $result;
        }
        $response = rest_ensure_response($result);
        if ($response instanceof WP_REST_Response) {
            if (isset($result['total'])) {
                $response->header('X-WP-Total', (string) (int) $result['total']);
            }
            if (isset($result['total_pages'])) {
                $response->header('X-WP-TotalPages', (string) (int) $result['total_pages']);
            }
        }
        return $response;
    }

    private static function store_profile() {
        $currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'USD';
        $symbol   = function_exists('get_woocommerce_currency_symbol')
            ? html_entity_decode(get_woocommerce_currency_symbol($currency), ENT_QUOTES, 'UTF-8')
            : '$';
        $url = home_url();
        if (0 === strpos($url, 'http://') && is_ssl()) {
            $url = 'https://' . substr($url, 7);
        }

        return [
            'name'            => html_entity_decode((string) get_bloginfo('name'), ENT_QUOTES, 'UTF-8'),
            'url'             => $url,
            'currency'        => (string) $currency,
            'currency_symbol' => (string) $symbol,
            'timezone'        => function_exists('wp_timezone_string') ? wp_timezone_string() : 'UTC',
        ];
    }
}
