<?php
/**
 * Centralized configuration constants.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds option names, the table name, and default settings.
 *
 * @since 1.0.0
 */
class Config {

	/**
	 * Option name for the single settings array.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTION_SETTINGS = 'wpsp_email_unlock_settings';

	/**
	 * Settings API option group.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTION_GROUP = 'wpsp_email_unlock_settings_group';

	/**
	 * Name of the opt-ins table (without $wpdb->prefix).
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const OPTINS_TABLE = 'wpsp_email_unlock_optins';

	/**
	 * Version of the database schema, bumped whenever the opt-ins table changes.
	 *
	 * @since 1.4.1
	 * @var   string
	 */
	const DB_VERSION = '1.1';

	/**
	 * Option that remembers the installed schema version.
	 *
	 * @since 1.4.1
	 * @var   string
	 */
	const OPTION_DB_VERSION = 'wpsp_email_unlock_db_version';

	/**
	 * Returns the default settings array.
	 *
	 * @since  1.0.0
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'heading'           => __( 'Unlock this content', 'wpsp-email-unlock' ),
			'message'           => __( 'Enter your email address to keep reading.', 'wpsp-email-unlock' ),
			'email_placeholder' => __( 'Your email address', 'wpsp-email-unlock' ),
			'button_label'      => __( 'Unlock', 'wpsp-email-unlock' ),
			// Off, optional or required. Optional by default: marketing consent must not be a condition of reading the content.
			'consent_mode'      => 'optional',
			'consent_label'     => __( 'I agree to receive emails from this site.', 'wpsp-email-unlock' ),
			'primary_color'     => '#2563eb',
		);
	}

	/**
	 * Returns the saved settings merged over the defaults.
	 *
	 * Settings saved before the consent setting had three states hold a yes/no "consent_required"
	 * instead; it is read as "required" or "off" until the settings are saved again.
	 *
	 * @since  1.4.2
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$saved = get_option( self::OPTION_SETTINGS, array() );
		$saved = is_array( $saved ) ? $saved : array();

		if ( ! isset( $saved['consent_mode'] ) && array_key_exists( 'consent_required', $saved ) ) {
			$saved['consent_mode'] = ! empty( $saved['consent_required'] ) ? 'required' : 'off';
		}

		return wp_parse_args( $saved, self::get_defaults() );
	}
}
