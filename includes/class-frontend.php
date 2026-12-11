<?php
/**
 * Front-end assets and the opt-in / reveal AJAX handlers.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues the locker's CSS/JS and handles visitors opting in or returning.
 *
 * @since 1.0.0
 */
class Frontend {

	/**
	 * Action name of the opt-in nonce.
	 *
	 * @since 1.4.3
	 * @var   string
	 */
	const NONCE_ACTION = 'wpsp_email_unlock_optin';

	/**
	 * Whether the assets have already been enqueued this request.
	 *
	 * @since 1.0.0
	 * @var   bool
	 */
	private static $enqueued = false;

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );
		add_action( 'wp_ajax_wpsp_email_unlock_optin', array( $this, 'ajax_optin' ) );
		add_action( 'wp_ajax_nopriv_wpsp_email_unlock_optin', array( $this, 'ajax_optin' ) );
		add_action( 'wp_ajax_wpsp_email_unlock_reveal', array( $this, 'ajax_reveal' ) );
		add_action( 'wp_ajax_nopriv_wpsp_email_unlock_reveal', array( $this, 'ajax_reveal' ) );
		add_action( 'wp_ajax_wpsp_email_unlock_nonce', array( $this, 'ajax_fresh_nonce' ) );
		add_action( 'wp_ajax_nopriv_wpsp_email_unlock_nonce', array( $this, 'ajax_fresh_nonce' ) );
	}

	/**
	 * Enqueues the assets in the page head when the current post has a locker.
	 *
	 * Doing this early avoids a flash of unstyled form. The locker also
	 * enqueues them itself when it renders, which covers lockers that appear
	 * outside the main post content.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function maybe_enqueue(): void {
		if ( ! is_singular() ) {
			return;
		}

		$queried = get_queried_object();
		if ( ! ( $queried instanceof \WP_Post ) ) {
			return;
		}

		if ( has_shortcode( $queried->post_content, Locker::SHORTCODE ) || has_block( Locker::BLOCK, $queried ) ) {
			self::enqueue_assets();
		}
	}

	/**
	 * Enqueues the front-end CSS/JS, once per request.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function enqueue_assets(): void {
		if ( self::$enqueued ) {
			return;
		}
		self::$enqueued = true;

		$settings = Config::get_settings();

		wp_enqueue_style( 'wpsp-email-unlock', plugins_url( 'assets/css/wpsp-email-unlock.css', WPSP_EMAIL_UNLOCK_FILE ), array(), WPSP_EMAIL_UNLOCK_VERSION );
		wp_add_inline_style( 'wpsp-email-unlock', sprintf( ':root{--wpsp-email-unlock-primary:%s;}', esc_attr( $settings['primary_color'] ) ) );

		wp_enqueue_script( 'wpsp-email-unlock', plugins_url( 'assets/js/wpsp-email-unlock.js', WPSP_EMAIL_UNLOCK_FILE ), array(), WPSP_EMAIL_UNLOCK_VERSION, true );
		wp_add_inline_script(
			'wpsp-email-unlock',
			'window.WPSPEmailUnlock = ' . wp_json_encode(
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
					'i18n'    => array(
						'invalidEmail'    => __( 'Please enter a valid email address.', 'wpsp-email-unlock' ),
						'consentRequired' => __( 'Please tick the box to continue.', 'wpsp-email-unlock' ),
						'genericError'    => __( 'Something went wrong. Please try again.', 'wpsp-email-unlock' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Returns a fresh opt-in nonce for the requester's own cookies and session.
	 *
	 * The nonce printed in the page can stop matching the request: a page kept by a cache, a login that
	 * changed after the page loaded, a tab left open for a day. The script then asks for a new one and sends
	 * the opt-in again once, instead of showing a dead end.
	 *
	 * @since  1.4.3
	 * @return void
	 */
	public function ajax_fresh_nonce(): void {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( self::NONCE_ACTION ) ) );
	}

	/**
	 * Handles the opt-in form: stores the email and returns the locked content.
	 *
	 * The endpoint is open to logged-out visitors, so the nonce is the check that the request comes from the
	 * form on this site's own page (the script recovers from a stale one, see ajax_fresh_nonce()). The
	 * honeypot and the per-visitor allowance keep bots out.
	 *
	 * @since  1.0.0
	 * @since  1.4.3 Verifies a nonce.
	 * @return void
	 */
	public function ajax_optin(): void {
		if (
			! isset( $_POST['nonce'] ) ||
			! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), self::NONCE_ACTION )
		) {
			wp_send_json_error(
				array(
					'message' => __( 'Security check failed. Please refresh the page and try again.', 'wpsp-email-unlock' ),
					'code'    => 'bad_nonce',
				),
				403
			);
		}

		// A bot-only field: real visitors never see or fill it.
		if ( Abuse_Guard::honeypot_filled( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is verified above; only the presence of the field is read.
			wp_send_json_error( array( 'message' => __( 'Something went wrong. Please try again.', 'wpsp-email-unlock' ) ), 400 );
		}

		if ( Abuse_Guard::is_rate_limited( 'optin' ) ) {
			wp_send_json_error( array( 'message' => __( 'Too many requests. Please try again in a little while.', 'wpsp-email-unlock' ) ), 429 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- the nonce is verified at the top of this method.
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$email   = Validator::validate_email( isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '' );
		$ticked  = ! empty( $_POST['consent'] );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$settings = Config::get_settings();

		if ( '' === $email ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'wpsp-email-unlock' ) ), 400 );
		}

		// Consent comes from the site's own setting, never from the browser: "off" ignores the box.
		$mode      = (string) $settings['consent_mode'];
		$consented = 'off' !== $mode && $ticked;
		if ( 'required' === $mode && ! $consented ) {
			wp_send_json_error( array( 'message' => __( 'Please tick the box to continue.', 'wpsp-email-unlock' ) ), 400 );
		}

		$html = Locker::find_content( $post_id, $key );
		if ( null === $html ) {
			wp_send_json_error( array( 'message' => __( 'This content is no longer available.', 'wpsp-email-unlock' ) ), 404 );
		}

		$consent_text = $consented ? mb_substr( wp_strip_all_tags( (string) $settings['consent_label'] ), 0, 500 ) : null;

		global $wpdb;
		$table = $wpdb->prefix . Config::OPTINS_TABLE;

		$existing = $this->find_row( $post_id, $key, $email );

		if ( ! $existing ) {
			$now      = current_time( 'mysql' );
			$inserted = $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table.
				$table,
				array(
					'post_id'      => $post_id,
					'locker_key'   => $key,
					'email'        => $email,
					'created_at'   => $now,
					'consent'      => null === $consent_text ? 0 : 1,
					'consent_at'   => null === $consent_text ? null : $now,
					'consent_text' => null === $consent_text ? '' : $consent_text,
				),
				array( '%d', '%s', '%s', '%s', '%d', '%s', '%s' )
			);
			$id       = false === $inserted ? 0 : (int) $wpdb->insert_id;

			// Don't hand out the content if the address wasn't actually recorded.
			if ( ! $id ) {
				wp_send_json_error( array( 'message' => __( 'We could not save your address. Please try again.', 'wpsp-email-unlock' ) ), 500 );
			}

			// Two submissions for the same address at the same moment can both pass the lookup; only the earliest row stays.
			$first = $this->find_row( $post_id, $key, $email );
			if ( $first && (int) $first->id !== $id ) {
				$wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			}
		} elseif ( null !== $consent_text && ! (int) $existing->consent ) {
			// Someone who first unlocked without ticking the box, and ticks it now, gives consent from then on.
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
				$table,
				array(
					'consent'      => 1,
					'consent_at'   => current_time( 'mysql' ),
					'consent_text' => $consent_text,
				),
				array( 'id' => (int) $existing->id ),
				array( '%d', '%s', '%s' ),
				array( '%d' )
			);
		}

		wp_send_json_success(
			array(
				'html'  => $html,
				'token' => Locker::token( $post_id, $key ),
			)
		);
	}

	/**
	 * Finds the earliest opt-in an address has for a locker.
	 *
	 * @since  1.4.2
	 * @param  int    $post_id Post ID.
	 * @param  string $key     Locker key.
	 * @param  string $email   The address.
	 * @return object|null
	 */
	private function find_row( int $post_id, string $key, string $email ): ?object {
		global $wpdb;

		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, consent FROM %i WHERE post_id = %d AND locker_key = %s AND email = %s ORDER BY id ASC LIMIT 1', $wpdb->prefix . Config::OPTINS_TABLE, $post_id, $key, $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.

		return $row ? $row : null;
	}

	/**
	 * Returns the locked content to a returning visitor holding a valid token.
	 *
	 * Deliberately has no nonce: the signed token is the credential, and a
	 * nonce would only make this fail on cached pages older than a day —
	 * which is exactly when a returning visitor arrives.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function ajax_reveal(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- authenticated by the signed token, see above.
		$post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
		$key     = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! Locker::verify_token( $post_id, $key, $token ) ) {
			wp_send_json_error( array( 'message' => __( 'This unlock is no longer valid.', 'wpsp-email-unlock' ) ), 403 );
		}

		$html = Locker::find_content( $post_id, $key );
		if ( null === $html ) {
			wp_send_json_error( array( 'message' => __( 'This content is no longer available.', 'wpsp-email-unlock' ) ), 404 );
		}

		wp_send_json_success( array( 'html' => $html ) );
	}
}
