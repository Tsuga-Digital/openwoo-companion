<?php
/**
 * Remove settings and web sessions when OpenWoo Companion is deleted.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'openwoo_allowed_origins' );
delete_option( 'openwoo_session_timeout' );
delete_option( 'openwoo_tracking_order_status' );
delete_option( 'openwoo_sessions' );
