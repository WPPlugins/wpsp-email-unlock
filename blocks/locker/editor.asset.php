<?php
/**
 * Editor script dependencies for the WPSP Email Unlock block.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-i18n' ),
	// Tied to the plugin's own version instead of a hand-maintained string —
	// register_block_type() reads this file to version the editor script it
	// auto-registers, and a stale version here means browsers/CDNs can keep
	// serving a cached editor.js after every plugin update.
	'version'      => defined( 'WPSP_EMAIL_UNLOCK_VERSION' ) ? WPSP_EMAIL_UNLOCK_VERSION : '1.0.0',
);
