<?php
/**
 * Opt-ins tab — the collected-emails table.
 *
 * Expects $wpsp_email_unlock_optins (array of row objects) to be set by
 * Settings::render_settings_page().
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// $wpsp_email_unlock_optins: array<int, object> rows (id, post_id, locker_key, email, created_at, consent).
// $wpsp_email_unlock_pagination: ready-made page links (escaped by paginate_links()), or null when everything fits on one page.
?>
<h2><?php esc_html_e( 'Opt-ins', 'wpsp-email-unlock' ); ?></h2>

<?php if ( $wpsp_email_unlock_optins ) : ?>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Email', 'wpsp-email-unlock' ); ?></th>
				<th><?php esc_html_e( 'Unlocked Content', 'wpsp-email-unlock' ); ?></th>
				<th><?php esc_html_e( 'Marketing consent', 'wpsp-email-unlock' ); ?></th>
				<th><?php esc_html_e( 'Date', 'wpsp-email-unlock' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $wpsp_email_unlock_optins as $wpsp_email_unlock_optin ) : ?>
				<?php $wpsp_email_unlock_title = get_the_title( (int) $wpsp_email_unlock_optin->post_id ); ?>
				<tr>
					<td><?php echo esc_html( $wpsp_email_unlock_optin->email ); ?></td>
					<td>
						<?php if ( '' !== $wpsp_email_unlock_title ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( (int) $wpsp_email_unlock_optin->post_id ) ); ?>"><?php echo esc_html( $wpsp_email_unlock_title ); ?></a>
						<?php else : ?>
							<?php esc_html_e( '(content no longer exists)', 'wpsp-email-unlock' ); ?>
						<?php endif; ?>
					</td>
					<td><?php echo (int) $wpsp_email_unlock_optin->consent ? esc_html__( 'Yes', 'wpsp-email-unlock' ) : esc_html__( 'No', 'wpsp-email-unlock' ); ?></td>
					<td><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $wpsp_email_unlock_optin->created_at ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $wpsp_email_unlock_pagination ) : ?>
		<div class="tablenav"><div class="tablenav-pages"><?php echo wp_kses_post( $wpsp_email_unlock_pagination ); ?></div></div>
	<?php endif; ?>
<?php else : ?>
	<p><?php esc_html_e( 'No one has unlocked any content yet.', 'wpsp-email-unlock' ); ?></p>
<?php endif; ?>
