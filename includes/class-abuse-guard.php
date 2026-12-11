<?php
/**
 * Limits on the public opt-in and tracking endpoints.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stops bots from filling the list, filling it with junk or third-party addresses.
 *
 * The endpoints are public by design: they have to work for logged-out visitors on cached pages, so they carry no
 * nonce (a nonce in a cached page goes stale and every request then fails). What protects them is a hidden
 * honeypot field, and a per-visitor allowance.
 *
 * @since 1.4.2
 */
class Abuse_Guard {

	/**
	 * Name of the hidden field real visitors never see, and therefore never fill.
	 *
	 * @since 1.4.2
	 * @var   string
	 */
	const HONEYPOT_FIELD = 'wpsp_eu_hp';

	/**
	 * The field's name before 1.4.2. Browsers autofill a field called "website", which rejected real visitors,
	 * so it was renamed. Pages cached with the old form still send it, so a value in either one marks a bot.
	 *
	 * @since 1.4.2
	 * @var   string
	 */
	const LEGACY_HONEYPOT_FIELD = 'website';

	/**
	 * Whether the submitted request filled the honeypot field.
	 *
	 * @since  1.4.2
	 * @param  array<string, mixed> $request Raw request values, as submitted.
	 * @return bool
	 */
	public static function honeypot_filled( array $request ): bool {
		return ! empty( $request[ self::HONEYPOT_FIELD ] ) || ! empty( $request[ self::LEGACY_HONEYPOT_FIELD ] );
	}

	/**
	 * Counts one request for the current visitor and reports whether they have gone over the limit.
	 *
	 * Visitors are told apart by a salted hash of their IP address, so the address itself is never stored.
	 *
	 * @since  1.4.2
	 * @param  string $bucket    Which counter. Only 'optin' (sign-ups) is used.
	 * @param  int    $allowance Default number of requests allowed in the window for this bucket.
	 * @param  int    $window    Length of the window in seconds.
	 * @return bool True when the visitor has sent too many requests in the current window.
	 */
	public static function is_rate_limited( string $bucket, int $allowance = 10, int $window = HOUR_IN_SECONDS ): bool {
		/**
		 * Filters how many requests one visitor may send in the window.
		 *
		 * @since 1.4.2
		 * @param int    $limit  Requests allowed in the window. Default: 10 an hour for 'optin'.
		 * @param string $bucket Which counter this is for.
		 */
		$limit = (int) apply_filters( 'wpsp_email_unlock/rate_limit', $allowance, $bucket ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- slash format is this plugin family's hook-name convention.
		if ( $limit < 1 ) {
			return false;
		}

		$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

		/**
		 * Filters the address the limits are counted against.
		 *
		 * Behind a reverse proxy or CDN REMOTE_ADDR is the proxy's address, so every visitor would share one
		 * allowance; return the real visitor address here when you know it can be trusted.
		 *
		 * @since 1.4.2
		 * @param string $address Visitor address. Default REMOTE_ADDR.
		 */
		$address = (string) apply_filters( 'wpsp_email_unlock/client_address', $address ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- slash format is this plugin family's hook-name convention.

		return self::count_in_window( 'wpsp_email_unlock_rl_' . $bucket . '_' . substr( hash_hmac( 'sha256', $address, wp_salt( 'nonce' ) ), 0, 32 ), $window ) > $limit;
	}

	/**
	 * Adds one to a fixed-window counter kept in a transient and returns the new count.
	 *
	 * @since  1.4.2
	 * @param  string $key    Transient name.
	 * @param  int    $window Window length in seconds; the counter starts over when it has passed.
	 * @return int
	 */
	private static function count_in_window( string $key, int $window ): int {
		$now  = time();
		$data = get_transient( $key );

		if ( ! is_array( $data ) || ! isset( $data['count'], $data['start'] ) || ( $now - (int) $data['start'] ) >= $window ) {
			$data = array(
				'count' => 0,
				'start' => $now,
			);
		}

		++$data['count'];
		set_transient( $key, $data, max( 1, $window - ( $now - (int) $data['start'] ) ) );

		return (int) $data['count'];
	}
}
