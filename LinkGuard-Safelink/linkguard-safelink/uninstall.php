<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'linkguard_links' );
delete_option( 'linkguard_settings' );
delete_option( 'linkguard_rewrite_ver' );
