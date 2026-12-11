<?php
/**
 * Input validation and sanitization.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitizes settings input and validates visitor-submitted email addresses.
 *
 * @since 1.0.0
 */
class Validator {

	/**
	 * Sanitizes the settings array as submitted by the settings form.
	 *
	 * @since  1.0.0
	 * @param  mixed $input Raw input.
	 * @return array<string, mixed> Sanitized settings.
	 */
	public static function sanitize_settings( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$defaults = Config::get_defaults();

		$sanitized                      = array();
		$sanitized['heading']           = sanitize_text_field( $input['heading'] ?? $defaults['heading'] );
		$sanitized['message']           = sanitize_textarea_field( $input['message'] ?? $defaults['message'] );
		$sanitized['email_placeholder'] = sanitize_text_field( $input['email_placeholder'] ?? $defaults['email_placeholder'] );
		$sanitized['button_label']      = sanitize_text_field( $input['button_label'] ?? $defaults['button_label'] );
		// Off, optional or required. A form from before the three states posts the old yes/no switch.
		if ( isset( $input['consent_mode'] ) ) {
			$consent_mode = (string) $input['consent_mode'];
		} else {
			$consent_mode = ! empty( $input['consent_required'] ) ? 'required' : 'off';
		}
		$sanitized['consent_mode']  = in_array( $consent_mode, array( 'off', 'optional', 'required' ), true ) ? $consent_mode : 'off';
		$sanitized['consent_label'] = wp_kses(
			$input['consent_label'] ?? $defaults['consent_label'],
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		);

		$color                      = sanitize_hex_color( $input['primary_color'] ?? '' );
		$sanitized['primary_color'] = $color ? $color : $defaults['primary_color'];

		return $sanitized;
	}

	/**
	 * Validates a visitor-submitted email address.
	 *
	 * @since  1.0.0
	 * @param  string $email Raw email address.
	 * @return string        The sanitized email, or an empty string if invalid.
	 */
	public static function validate_email( string $email ): string {
		$email = sanitize_email( $email );

		return is_email( $email ) ? $email : '';
	}
}
