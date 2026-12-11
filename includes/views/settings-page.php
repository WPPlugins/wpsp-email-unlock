<?php
/**
 * Settings page view — tabbed chrome matching WPSP Email Unlock Pro's layout.
 *
 * Expects $tabs (array<string,string>), $current_tab (string), and
 * $wpsp_email_unlock_optins (object[], only populated for the 'optins' tab) to
 * be set by Settings::render_settings_page().
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<div class="wpsp-email-unlock-settings-header">
		<img src="<?php echo esc_url( plugins_url( 'assets/icon.png', WPSP_EMAIL_UNLOCK_FILE ) ); ?>" alt="" class="wpsp-email-unlock-settings-header__icon" />
		<h1 class="wpsp-email-unlock-settings-header__title"><?php echo esc_html( get_admin_page_title() ); ?></h1>
	</div>
	<hr class="wp-header-end" />
	<?php settings_errors(); ?>

	<?php // The upgrade line is shown on the first tab only, so it never follows the admin around the settings. ?>
	<?php if ( 'settings' === $current_tab ) : ?>
	<div class="wpsp-email-unlock-upgrade-banner">
		<strong><?php esc_html_e( 'Want more?', 'wpsp-email-unlock' ); ?></strong>
		<?php
		printf(
			/* translators: %s: upgrade link */
			esc_html__( 'Upgrade to %s for email-verified unlocking, Mailchimp sync, teaser previews, CSV export, and an analytics dashboard.', 'wpsp-email-unlock' ),
			'<a href="https://wpsmallplugins.com/wpsp-email-unlock-pro" target="_blank" rel="noopener noreferrer"><strong>WPSP Email Unlock Pro</strong></a>'
		);
		?>
	</div>
	<?php endif; ?>

	<p><?php esc_html_e( 'To lock content, wrap it in the WPSP Email Unlock block, or use the [wpsp_email_unlock]…[/wpsp_email_unlock] shortcode.', 'wpsp-email-unlock' ); ?></p>

	<div class="wpsp-email-unlock-settings-panel">
		<h2 class="nav-tab-wrapper">
			<?php
			foreach ( $tabs as $wpsp_email_unlock_tab_key => $wpsp_email_unlock_tab_label ) :
				$wpsp_email_unlock_tab_url = add_query_arg(
					array(
						'page' => 'wpsp-email-unlock',
						'tab'  => $wpsp_email_unlock_tab_key,
					),
					admin_url( 'admin.php' )
				);
				?>
				<a href="<?php echo esc_url( $wpsp_email_unlock_tab_url ); ?>" class="nav-tab<?php echo $current_tab === $wpsp_email_unlock_tab_key ? ' nav-tab-active' : ''; ?>">
					<?php echo esc_html( $wpsp_email_unlock_tab_label ); ?>
				</a>
			<?php endforeach; ?>
		</h2>

		<div class="wpsp-email-unlock-settings-panel__content">
			<?php if ( 'settings' === $current_tab ) : ?>
				<form method="post" action="options.php">
					<?php
					settings_fields( WPSPEmailUnlock\Config::OPTION_GROUP );
					do_settings_sections( 'wpsp-email-unlock' );
					submit_button();
					?>
				</form>
			<?php elseif ( 'optins' === $current_tab ) : ?>
				<?php include __DIR__ . '/optins-page.php'; ?>
			<?php elseif ( 'support' === $current_tab ) : ?>
				<?php $this->render_support_tab(); ?>
			<?php endif; ?>
		</div>
	</div>
</div>
