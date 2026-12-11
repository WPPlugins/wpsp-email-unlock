<?php
/**
 * Plugin Name:       WPSP Email Unlock
 * Plugin URI:        https://wpsmallplugins.com/wpsp-email-unlock
 * Description:       Lock part of a post or page until a visitor enters their email address.
 * Version:           1.4.3
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            WP Small Plugins
 * Author URI:        https://wpsmallplugins.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wpsp-email-unlock
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPSP_EMAIL_UNLOCK_FILE', __FILE__ );
define( 'WPSP_EMAIL_UNLOCK_VERSION', '1.4.3' );

require_once plugin_dir_path( __FILE__ ) . 'includes/class-config.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-validator.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-abuse-guard.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-activator.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-privacy.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-locker.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-frontend.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-plugin.php';

// Must be registered unconditionally at the top level of the main plugin
// file: WordPress include()s it from activate_plugin() after plugins_loaded
// has already fired, so a hook registered inside a plugins_loaded callback
// would never catch its own activation.
register_activation_hook( __FILE__, array( \WPSPEmailUnlock\Activator::class, 'activate' ) );

/**
 * Boots the plugin.
 *
 * @since  1.0.0
 * @return void
 */
function wpsp_email_unlock_init(): void {
	\WPSPEmailUnlock\Plugin::get_instance();
}
add_action( 'plugins_loaded', 'wpsp_email_unlock_init' );
