<?php
/**
 * Plugin Name:       LinkGuard Safelink
 * Description:       Protect outbound and download links behind a timed, multi-step interstitial page with optional Cloudflare Turnstile verification and click tracking.
 * Version:           1.5.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Vinit
 * License:           GPL-2.0-or-later
 * Text Domain:       linkguard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LINKGUARD_VERSION', '1.5.0' );
define( 'LINKGUARD_FILE', __FILE__ );
define( 'LINKGUARD_DIR', plugin_dir_path( __FILE__ ) );
define( 'LINKGUARD_URL', plugin_dir_url( __FILE__ ) );

require_once LINKGUARD_DIR . 'includes/class-linkguard-db.php';
require_once LINKGUARD_DIR . 'includes/class-linkguard-ui.php';
require_once LINKGUARD_DIR . 'includes/class-linkguard-front.php';
require_once LINKGUARD_DIR . 'includes/class-linkguard-admin.php';

register_activation_hook( __FILE__, function () {
	LinkGuard_DB::install();
	LinkGuard_Front::add_rewrite();
	flush_rewrite_rules();
	update_option( 'linkguard_rewrite_ver', LINKGUARD_VERSION );
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'plugins_loaded', function () {
	LinkGuard_Front::init();
	if ( is_admin() ) {
		LinkGuard_Admin::init();
	}
} );
