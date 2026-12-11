<?php
/**
 * Locker opt-in form, shown in place of locked content.
 *
 * Expects $wpsp_email_unlock_settings (array), $wpsp_email_unlock_post_id (int),
 * $wpsp_email_unlock_key (string), and $wpsp_email_unlock_instance (int) to be set by
 * Locker::render().
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpsp_email_unlock_field_id = 'wpsp-email-unlock-email-' . $wpsp_email_unlock_instance;
?>
<div class="wpsp-email-unlock" data-wpsp-email-unlock data-post="<?php echo esc_attr( (string) $wpsp_email_unlock_post_id ); ?>" data-key="<?php echo esc_attr( $wpsp_email_unlock_key ); ?>">
	<div class="wpsp-email-unlock__box">
		<p class="wpsp-email-unlock__heading"><?php echo esc_html( $wpsp_email_unlock_settings['heading'] ); ?></p>
		<p class="wpsp-email-unlock__message"><?php echo esc_html( $wpsp_email_unlock_settings['message'] ); ?></p>
		<form class="wpsp-email-unlock__form" novalidate>
			<div class="wpsp-email-unlock__row">
				<label for="<?php echo esc_attr( $wpsp_email_unlock_field_id ); ?>" class="screen-reader-text"><?php echo esc_html( $wpsp_email_unlock_settings['email_placeholder'] ); ?></label>
				<input type="email" id="<?php echo esc_attr( $wpsp_email_unlock_field_id ); ?>" class="wpsp-email-unlock__email" name="email" placeholder="<?php echo esc_attr( $wpsp_email_unlock_settings['email_placeholder'] ); ?>" autocomplete="email" required>
				<button type="submit" class="wpsp-email-unlock__button"><?php echo esc_html( $wpsp_email_unlock_settings['button_label'] ); ?></button>
			</div>
			<p class="wpsp-email-unlock__hp" aria-hidden="true">
				<label><?php esc_html_e( 'Leave this field empty', 'wpsp-email-unlock' ); ?> <input type="text" name="wpsp_eu_hp" tabindex="-1" autocomplete="off"></label>
			</p>
			<?php if ( 'off' !== $wpsp_email_unlock_settings['consent_mode'] ) : ?>
				<label class="wpsp-email-unlock__consent">
					<input type="checkbox" name="consent" value="1" <?php echo 'required' === $wpsp_email_unlock_settings['consent_mode'] ? 'required aria-required="true"' : ''; ?>>
					<span><?php echo wp_kses_post( $wpsp_email_unlock_settings['consent_label'] ); ?></span>
				</label>
			<?php endif; ?>
		</form>
		<p class="wpsp-email-unlock__response" role="alert" aria-live="polite" hidden></p>
	</div>
	<noscript><p><?php esc_html_e( 'JavaScript is required to unlock this content.', 'wpsp-email-unlock' ); ?></p></noscript>
</div>
