<?php
/**
 * Activation lifecycle.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the opt-ins table on activation.
 *
 * @since 1.0.0
 */
class Activator {

	/**
	 * Runs on plugin activation.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function activate(): void {
		self::create_table();
	}

	/**
	 * Creates the opt-ins table.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function create_table(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . Config::OPTINS_TABLE;

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id bigint(20) UNSIGNED NOT NULL,
			locker_key varchar(32) NOT NULL,
			email varchar(255) NOT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			consent tinyint(1) NOT NULL DEFAULT 0,
			consent_at datetime DEFAULT NULL,
			consent_text varchar(500) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY post_locker (post_id, locker_key),
			KEY email (email(191))
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( Config::OPTION_DB_VERSION, Config::DB_VERSION );
	}

	/**
	 * Brings the table up to date after a plugin update.
	 *
	 * The activation hook does not run when a plugin is updated, so a site
	 * that updates without reactivating gets its table changed here instead.
	 *
	 * @since  1.4.1
	 * @return void
	 */
	public static function maybe_upgrade(): void {
		if ( Config::DB_VERSION === get_option( Config::OPTION_DB_VERSION, '' ) ) {
			return;
		}

		self::create_table();
	}
}
