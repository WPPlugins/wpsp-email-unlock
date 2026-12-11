<?php
/**
 * The locker itself: shortcode, block, and server-side reveal logic.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Replaces locked content with an opt-in form, and hands the real content
 * back only through a server request once a visitor has opted in.
 *
 * The locked content never appears in the page HTML. When the post is
 * rendered, the locker outputs only the form. To reveal it, the server
 * re-runs the_content on the post in "reveal mode", where every locker
 * renders nothing and the one whose key matches records its inner content
 * instead. A locker's key is a hash of that inner content, so it needs no
 * stored state and stays valid for as long as the locked content is unchanged.
 *
 * @since 1.0.0
 */
class Locker {

	/**
	 * Shortcode tag.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const SHORTCODE = 'wpsp_email_unlock';

	/**
	 * Block name.
	 *
	 * @since 1.0.0
	 * @var   string
	 */
	const BLOCK = 'wpsp-email-unlock/locker';

	/**
	 * Key of the locker being revealed, or null during a normal render.
	 *
	 * @since 1.0.0
	 * @var   string|null
	 */
	private static $reveal_key = null;

	/**
	 * Inner content captured for the locker being revealed.
	 *
	 * @since 1.0.0
	 * @var   string|null
	 */
	private static $captured = null;

	/**
	 * Number of lockers rendered so far, used to keep element IDs unique.
	 *
	 * @since 1.0.0
	 * @var   int
	 */
	private static $instance = 0;

	/**
	 * Registers the shortcode and the block.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registers the block from its block.json.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function register_block(): void {
		register_block_type(
			plugin_dir_path( WPSP_EMAIL_UNLOCK_FILE ) . 'blocks/locker',
			array( 'render_callback' => array( $this, 'render_block' ) )
		);
	}

	/**
	 * Renders the enclosing shortcode.
	 *
	 * @since  1.0.0
	 * @param  array<string, string>|string $atts    Shortcode attributes (unused).
	 * @param  string|null                  $content Enclosed content.
	 * @return string
	 */
	public function render_shortcode( $atts, $content = '' ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return $this->render( (string) $content );
	}

	/**
	 * Renders the block.
	 *
	 * @since  1.0.0
	 * @param  array<string, mixed> $attributes Block attributes (unused).
	 * @param  string               $content    Rendered inner blocks.
	 * @return string
	 */
	public function render_block( array $attributes, string $content ): string { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return $this->render( $content );
	}

	/**
	 * Builds the locker markup for a piece of locked content.
	 *
	 * @since  1.0.0
	 * @param  string $inner The locked content.
	 * @return string
	 */
	private function render( string $inner ): string {
		$key = self::make_key( $inner );

		if ( null !== self::$reveal_key ) {
			if ( self::$reveal_key === $key ) {
				self::$captured = $inner;
			}
			return '';
		}

		if ( is_feed() ) {
			return '<p>' . esc_html__( 'This content is locked. Visit the site to unlock it.', 'wpsp-email-unlock' ) . '</p>';
		}

		$post_id = (int) get_the_ID();
		if ( ! $post_id ) {
			return '';
		}

		Frontend::enqueue_assets();

		++self::$instance;

		$wpsp_email_unlock_settings = Config::get_settings();
		$wpsp_email_unlock_post_id  = $post_id;
		$wpsp_email_unlock_key      = $key;
		$wpsp_email_unlock_instance = self::$instance;

		ob_start();
		include plugin_dir_path( WPSP_EMAIL_UNLOCK_FILE ) . 'includes/views/locker.php';

		return (string) ob_get_clean();
	}

	/**
	 * Derives a locker's key from its content.
	 *
	 * @since  1.0.0
	 * @param  string $inner The locked content.
	 * @return string
	 */
	public static function make_key( string $inner ): string {
		return substr( md5( $inner ), 0, 16 );
	}

	/**
	 * Signs a locker so a visitor's browser can prove it was unlocked.
	 *
	 * @since  1.0.0
	 * @param  int    $post_id Post ID.
	 * @param  string $key     Locker key.
	 * @return string
	 */
	public static function token( int $post_id, string $key ): string {
		return hash_hmac( 'sha256', $post_id . '|' . $key, wp_salt( 'auth' ) );
	}

	/**
	 * Checks a token produced by token().
	 *
	 * @since  1.0.0
	 * @param  int    $post_id Post ID.
	 * @param  string $key     Locker key.
	 * @param  string $token   Token to check.
	 * @return bool
	 */
	public static function verify_token( int $post_id, string $key, string $token ): bool {
		return hash_equals( self::token( $post_id, $key ), $token );
	}

	/**
	 * Returns the locked content for a locker, ready to display.
	 *
	 * Only published, non-password-protected posts of a public post type are revealed, so this can
	 * never leak a draft, a private post, a post behind WordPress's own
	 * password form, or the content of a type with no public page.
	 *
	 * @since  1.0.0
	 * @param  int    $post_id Post ID.
	 * @param  string $key     Locker key.
	 * @return string|null The content, or null if no such locker exists.
	 */
	public static function find_content( int $post_id, string $key ): ?string {
		$target = get_post( $post_id );
		if ( ! $target || 'publish' !== $target->post_status || post_password_required( $target ) || ! is_post_type_viewable( $target->post_type ) ) {
			return null;
		}

		global $post;
		$previous_post = $post;
		$post          = $target; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below; the_content filters rely on the current post.
		setup_postdata( $post );

		self::$reveal_key = $key;
		self::$captured   = null;

		apply_filters( 'the_content', $target->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- deliberately applying WordPress core's own filter.

		$captured         = self::$captured;
		self::$reveal_key = null;
		self::$captured   = null;

		// Shortcodes and image filters in the locked content run while the locked post is still the current one, as they do on the page itself.
		$html = null === $captured ? null : wp_filter_content_tags( do_shortcode( $captured ) );

		$post = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring the original global.
		if ( $post ) {
			setup_postdata( $post );
		}

		return $html;
	}
}
