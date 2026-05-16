<?php
/**
 * Admin-specific functionality.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines admin area hooks and the PHP + JavaScript admin UI.
 */
class BRA_Admin {

	/**
	 * Register the BookReady admin menu.
	 */
	public function register_admin_menu(): void {
		add_menu_page(
			__( 'BookReady', 'bookready' ),
			__( 'BookReady', 'bookready' ),
			'bookready_admin',
			'bookready',
			array( $this, 'display_admin_page' ),
			'dashicons-calendar-alt',
			26
		);
	}

	/**
	 * Render the admin page.
	 */
	public function display_admin_page(): void {
		if ( ! current_user_can( 'bookready_admin' ) ) {
			wp_die( esc_html__( 'You do not have permission to access BookReady.', 'bookready' ) );
		}

		require_once BRA_PLUGIN_DIR . 'admin/partials/bra-admin-display.php';
	}

	/**
	 * Register plugin settings (site-scoped).
	 */
	public function register_settings(): void {
		register_setting(
			'bra_settings_group',
			'bra_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * @param mixed $input Raw settings input.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$sanitized = array();

		foreach ( $input as $key => $value ) {
			$sanitized[ sanitize_key( (string) $key ) ] = is_scalar( $value )
				? sanitize_text_field( (string) $value )
				: $value;
		}

		return $sanitized;
	}

	/**
	 * Enqueue admin styles and scripts on wp-admin BookReady page only.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( 'toplevel_page_bookready' !== $hook_suffix ) {
			return;
		}

		BookReady_Shortcodes::enqueue_admin_assets_internal( true );
	}
}
