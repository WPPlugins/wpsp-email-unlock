<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Only drop the table and settings if Pro isn't also installed — removing Free
// shouldn't delete data Pro's own extended copy of the same table still owns.
if ( ! file_exists( WP_PLUGIN_DIR . '/wpsp-email-unlock-pro/wpsp-email-unlock-pro.php' ) ) {
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'wpsp_email_unlock_optins' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- removing the plugin's own table.
	delete_option( 'wpsp_email_unlock_settings' );
}

delete_option( 'wpsp_email_unlock_db_version' );

// Rate-limit counters are named after a hash, so they can only be removed by prefix.
$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_wpsp_email_unlock_rl_' ) . '%', $wpdb->esc_like( '_transient_timeout_wpsp_email_unlock_rl_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- removing the plugin's own transients by prefix.
