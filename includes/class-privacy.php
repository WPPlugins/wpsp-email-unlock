<?php
/**
 * WordPress Privacy API integration.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers privacy policy content, a personal data exporter, and an eraser
 * for the email addresses collected by the locker.
 *
 * @since 1.0.0
 */
class Privacy {

	/**
	 * Registers all Privacy API hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'add_privacy_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'register_eraser' ) );
	}

	/**
	 * Adds this plugin's disclosure text to Settings → Privacy.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public static function add_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p>' . esc_html__( 'When a visitor enters their email address to unlock content, WPSP Email Unlock stores that email address along with the page they unlocked and the date, so the site owner has a list of the people who asked. This data is not shared with any third party.', 'wpsp-email-unlock' ) . '</p>';
		$content .= '<p>' . esc_html__( 'When the marketing consent checkbox is switched on, each opt-in also stores whether the visitor ticked it, when, and the exact text shown next to it. To limit abuse of the form, a salted hash of the visitor\'s IP address is kept for one hour; the address itself is not stored.', 'wpsp-email-unlock' ) . '</p>';
		$content .= '<p>' . esc_html__( 'After a visitor unlocks content, a token is kept in the browser\'s local storage (not in a cookie) so the content opens again without asking. It does not hold the email address, and it can be cleared from the browser at any time.', 'wpsp-email-unlock' ) . '</p>';

		wp_add_privacy_policy_content(
			esc_html__( 'WPSP Email Unlock', 'wpsp-email-unlock' ),
			wp_kses_post( $content )
		);
	}

	/**
	 * Registers the personal data exporter.
	 *
	 * @since  1.0.0
	 * @param  array<string, mixed> $exporters Registered exporters.
	 * @return array<string, mixed>
	 */
	public static function register_exporter( array $exporters ): array {
		$exporters['wpsp-email-unlock'] = array(
			'exporter_friendly_name' => esc_html__( 'WPSP Email Unlock', 'wpsp-email-unlock' ),
			'callback'               => array( self::class, 'export_data' ),
		);

		return $exporters;
	}

	/**
	 * Exports opt-in rows for a given email address.
	 *
	 * @since  1.0.0
	 * @param  string $email_address Email address to export data for.
	 * @param  int    $page          Pagination page (starts at 1).
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public static function export_data( string $email_address, int $page = 1 ): array {
		global $wpdb;

		$number       = 100;
		$offset       = ( $page - 1 ) * $number;
		$table_name   = $wpdb->prefix . Config::OPTINS_TABLE;
		$export_items = array();

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			$wpdb->prepare(
				'SELECT * FROM %i WHERE email = %s LIMIT %d OFFSET %d',
				$table_name,
				$email_address,
				$number,
				$offset
			)
		);

		// Load every referenced post in one query instead of one per row.
		_prime_post_caches( array_map( 'intval', wp_list_pluck( $rows, 'post_id' ) ), false, false );

		foreach ( $rows as $row ) {
			$title = get_the_title( (int) $row->post_id );

			$export_items[] = array(
				'group_id'    => 'wpsp-email-unlock-optins',
				'group_label' => esc_html__( 'WPSP Email Unlock Opt-ins', 'wpsp-email-unlock' ),
				'item_id'     => 'wpsp-email-unlock-optin-' . $row->id,
				'data'        => array(
					array(
						'name'  => esc_html__( 'Email', 'wpsp-email-unlock' ),
						'value' => esc_html( $row->email ),
					),
					array(
						'name'  => esc_html__( 'Unlocked Content', 'wpsp-email-unlock' ),
						'value' => esc_html( '' !== $title ? $title : (string) $row->post_id ),
					),
					array(
						'name'  => esc_html__( 'Marketing consent', 'wpsp-email-unlock' ),
						'value' => (int) $row->consent ? esc_html( sprintf( /* translators: %s: date and time */ __( 'Given on %s', 'wpsp-email-unlock' ), (string) $row->consent_at ) ) : esc_html__( 'Not given', 'wpsp-email-unlock' ),
					),
					array(
						'name'  => esc_html__( 'Date', 'wpsp-email-unlock' ),
						'value' => esc_html( $row->created_at ),
					),
				),
			);
		}

		return array(
			'data' => $export_items,
			'done' => count( $rows ) < $number,
		);
	}

	/**
	 * Registers the personal data eraser.
	 *
	 * @since  1.0.0
	 * @param  array<string, mixed> $erasers Registered erasers.
	 * @return array<string, mixed>
	 */
	public static function register_eraser( array $erasers ): array {
		$erasers['wpsp-email-unlock'] = array(
			'eraser_friendly_name' => esc_html__( 'WPSP Email Unlock', 'wpsp-email-unlock' ),
			'callback'             => array( self::class, 'erase_data' ),
		);

		return $erasers;
	}

	/**
	 * Erases opt-in rows for a given email address.
	 *
	 * @since  1.0.0
	 * @param  string $email_address Email address to erase data for.
	 * @param  int    $page          Pagination page. Unused: each call deletes up to
	 *                                $number rows outright, so a re-query on the next
	 *                                page naturally picks up the remainder — required
	 *                                by the eraser callback signature regardless.
	 * @return array{items_removed: int, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public static function erase_data( string $email_address, int $page = 1 ): array { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		global $wpdb;

		$number     = 100;
		$table_name = $wpdb->prefix . Config::OPTINS_TABLE;

		// One statement removes the whole batch, rather than a query per row.
		$items_removed = (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
			$wpdb->prepare(
				'DELETE FROM %i WHERE email = %s LIMIT %d',
				$table_name,
				$email_address,
				$number
			)
		);

		return array(
			'items_removed'  => $items_removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => $items_removed < $number,
		);
	}
}
