<?php
/**
 * Admin menu, Settings API registration, and the settings/opt-ins pages.
 *
 * @package WPSPEmailUnlock
 */

declare(strict_types=1);

namespace WPSPEmailUnlock;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the plugin's admin menu, settings page, and opt-ins list page.
 *
 * @since 1.0.0
 */
class Settings {

	/**
	 * Registers hooks.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function init_hooks(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueues admin CSS on this plugin's own admin pages only.
	 *
	 * @since  1.0.0
	 * @param  string $hook Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_assets( string $hook ): void {
		if ( 'toplevel_page_wpsp-email-unlock' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wpsp-email-unlock-admin', plugins_url( 'assets/css/wpsp-email-unlock-admin.css', WPSP_EMAIL_UNLOCK_FILE ), array(), WPSP_EMAIL_UNLOCK_VERSION );

		/*
		 * The WordPress admin's own color picker (Iris-based) — used for the
		 * Accent Color field instead of the browser's native type="color"
		 * picker, whose UI varies widely and inconsistently across
		 * browsers/OSes. Both style handles are already registered by
		 * WordPress core since 3.5; nothing extra to enqueue beyond them.
		 */
		wp_enqueue_style( 'wp-color-picker' );

		wp_enqueue_script( 'wpsp-email-unlock-admin', plugins_url( 'assets/js/wpsp-email-unlock-admin.js', WPSP_EMAIL_UNLOCK_FILE ), array( 'wp-color-picker' ), WPSP_EMAIL_UNLOCK_VERSION, true );
	}

	/**
	 * Adds the top-level admin menu item and its Opt-ins submenu.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'WPSP Email Unlock', 'wpsp-email-unlock' ),
			__( 'WPSP Email Unlock', 'wpsp-email-unlock' ),
			'manage_options',
			'wpsp-email-unlock',
			array( $this, 'render_settings_page' ),
			'dashicons-unlock',
			83
		);

		add_submenu_page(
			'wpsp-email-unlock',
			__( 'Settings', 'wpsp-email-unlock' ),
			__( 'Settings', 'wpsp-email-unlock' ),
			'manage_options',
			'wpsp-email-unlock',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registers the setting, its sections, and its fields.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			Config::OPTION_GROUP,
			Config::OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Validator::class, 'sanitize_settings' ),
				'default'           => Config::get_defaults(),
			)
		);

		add_settings_section( 'wpsp_email_unlock_form_section', __( 'Form', 'wpsp-email-unlock' ), '__return_false', 'wpsp-email-unlock' );

		$consent_modes = array(
			'off'      => __( 'Off — no checkbox', 'wpsp-email-unlock' ),
			'optional' => __( 'Optional — a checkbox the visitor may leave empty (recommended)', 'wpsp-email-unlock' ),
			'required' => __( 'Required — the visitor must tick it', 'wpsp-email-unlock' ),
		);
		$fields        = array(
			'heading'           => array( __( 'Heading', 'wpsp-email-unlock' ), 'text', '' ),
			'message'           => array( __( 'Message', 'wpsp-email-unlock' ), 'textarea', '' ),
			'email_placeholder' => array( __( 'Email Field Placeholder', 'wpsp-email-unlock' ), 'text', '' ),
			'button_label'      => array( __( 'Button Label', 'wpsp-email-unlock' ), 'text', '' ),
			'consent_mode'      => array( __( 'Consent Checkbox', 'wpsp-email-unlock' ), 'select', __( 'When it is on, the box is never pre-ticked, and each opt-in stores whether it was ticked, when, and the exact text shown. With "Optional" the visitor gets the content either way.', 'wpsp-email-unlock' ), $consent_modes ),
			'consent_label'     => array( __( 'Consent Text', 'wpsp-email-unlock' ), 'text', __( 'Links are allowed, for example to your privacy policy.', 'wpsp-email-unlock' ) ),
			'primary_color'     => array( __( 'Accent Color', 'wpsp-email-unlock' ), 'color', '' ),
		);

		foreach ( $fields as $key => $field ) {
			add_settings_field(
				'wpsp_email_unlock_' . $key,
				$field[0],
				array( $this, 'render_field' ),
				'wpsp-email-unlock',
				'wpsp_email_unlock_form_section',
				array(
					'label_for'   => 'wpsp-email-unlock-' . $key,
					'key'         => $key,
					'type'        => $field[1],
					'description' => $field[2],
					'options'     => $field[3] ?? array(),
				)
			);
		}
	}

	/**
	 * Renders one settings field.
	 *
	 * @since  1.0.0
	 * @param  array<string, string> $args Field arguments: key, type, description, label_for.
	 * @return void
	 */
	public function render_field( array $args ): void {
		$settings = Config::get_settings();
		$key      = $args['key'];
		$name     = Config::OPTION_SETTINGS . '[' . $key . ']';
		$id       = $args['label_for'];
		$value    = $settings[ $key ];

		switch ( $args['type'] ) {
			case 'textarea':
				printf( '<textarea id="%1$s" name="%2$s" class="large-text" rows="2">%3$s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( (array) $args['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $option_value ),
						selected( (string) $value, (string) $option_value, false ),
						esc_html( (string) $option_label )
					);
				}
				echo '</select>';
				break;
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( ! empty( $value ), true, false ),
					esc_html( $args['description'] )
				);
				return;
			case 'color':
				printf( '<input type="text" id="%1$s" name="%2$s" class="wpsp-email-unlock-settings-panel__color-field" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
				break;
			default:
				printf( '<input type="text" id="%1$s" name="%2$s" class="regular-text" value="%3$s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
		}

		if ( '' !== $args['description'] ) {
			echo '<p class="description">' . esc_html( $args['description'] ) . '</p>';
		}
	}

	/**
	 * Renders the tabbed settings page — same tab chrome as WPSP Email Unlock
	 * Pro (Settings | Opt-ins | Support), minus the Pro-only Analytics and
	 * License tabs.
	 *
	 * @since  1.0.0
	 * @return void
	 */
	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wpsp-email-unlock' ) );
		}

		$tabs = array(
			'settings' => __( 'Settings', 'wpsp-email-unlock' ),
			'optins'   => __( 'Opt-ins', 'wpsp-email-unlock' ),
			'support'  => __( 'Support', 'wpsp-email-unlock' ),
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab navigation, no state change.
		$requested   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$current_tab = isset( $tabs[ $requested ] ) ? $requested : 'settings';

		$wpsp_email_unlock_optins     = array();
		$wpsp_email_unlock_pagination = null;
		if ( 'optins' === $current_tab ) {
			global $wpdb;
			$table    = $wpdb->prefix . Config::OPTINS_TABLE;
			$per_page = 50;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only paging, no state change.
			$paged = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.

			$wpsp_email_unlock_optins = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d', $table, $per_page, ( $paged - 1 ) * $per_page ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.

			$wpsp_email_unlock_pagination = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'current'   => $paged,
					'total'     => max( 1, (int) ceil( $total / $per_page ) ),
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				)
			);

			// Load every referenced post in one query instead of one per row.
			_prime_post_caches( array_map( 'intval', wp_list_pluck( $wpsp_email_unlock_optins, 'post_id' ) ), false, false );
		}

		include plugin_dir_path( WPSP_EMAIL_UNLOCK_FILE ) . 'includes/views/settings-page.php';
	}

	/**
	 * Renders the static Support tab content.
	 *
	 * @since  1.1.0
	 * @return void
	 */
	public function render_support_tab(): void {
		echo '<h2>' . esc_html__( 'Form', 'wpsp-email-unlock' ) . '</h2>';
		echo '<p>' . esc_html__( 'Wrap content in the WPSP Email Unlock block, or use the [wpsp_email_unlock]…[/wpsp_email_unlock] shortcode, to replace it with the email form until a visitor unlocks it.', 'wpsp-email-unlock' ) . '</p>';
		echo '<h2>' . esc_html__( 'Opt-ins', 'wpsp-email-unlock' ) . '</h2>';
		echo '<p>' . esc_html__( 'The Opt-ins tab lists every email collected and the content it unlocked.', 'wpsp-email-unlock' ) . '</p>';
		echo '<h2>' . esc_html__( 'Need help?', 'wpsp-email-unlock' ) . '</h2>';
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: WordPress.org support forum URL for this plugin */
				__( 'Get help from the community on the <a href="%s" target="_blank" rel="noopener noreferrer">WordPress.org support forum</a>.', 'wpsp-email-unlock' ),
				'https://wordpress.org/support/plugin/wpsp-email-unlock/'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
			)
		) . '</p>';
		echo '<p>' . wp_kses(
			sprintf(
				/* translators: %s: Pro upgrade link */
				__( 'Want faster support? %s customers get priority support — no forum wait.', 'wpsp-email-unlock' ),
				'<a href="https://wpsmallplugins.com/wpsp-email-unlock-pro" target="_blank" rel="noopener noreferrer"><strong>' . esc_html__( 'WPSP Email Unlock Pro', 'wpsp-email-unlock' ) . '</strong></a>'
			),
			array(
				'a'      => array(
					'href'   => array(),
					'target' => array(),
					'rel'    => array(),
				),
				'strong' => array(),
			)
		) . '</p>';
	}
}
