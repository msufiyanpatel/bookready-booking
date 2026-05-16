<?php
/**
 * wp-admin notices for BookReady configuration issues.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows setup warnings to users with bookready_admin capability.
 */
class BRA_Admin_Notices {

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'admin_notices', array( __CLASS__, 'render_notices' ) );
	}

	/**
	 * Output notices on wp-admin screens (not the front-end shortcode panel).
	 */
	public static function render_notices(): void {
		if ( ! current_user_can( 'bookready_admin' ) ) {
			return;
		}

		$messages = array();

		$payment_modes = BookReady_Settings::get( 'payment_modes', array( 'online', 'offline' ) );

		if ( ! is_array( $payment_modes ) || empty( $payment_modes ) ) {
			$messages[] = __( 'No payment mode is enabled. Customers cannot complete bookings until you enable at least one payment mode in BookReady → Payments.', 'bookready' );
		}

		$site_id = get_current_blog_id();
		$stripe  = BookReady_Stripe::get_settings( $site_id );
		$online  = is_array( $payment_modes ) && (
			in_array( 'online', $payment_modes, true ) || in_array( 'deposit', $payment_modes, true )
		);

		if ( $online && '' === $stripe['secret_key'] && '' === $stripe['connected_account_id'] ) {
			$messages[] = __( 'Stripe is not connected. Online and deposit payments will fail until you add Stripe keys or connect via BookReady → Payments.', 'bookready' );
		}

		foreach ( $messages as $message ) {
			echo '<div class="notice notice-warning is-dismissible"><p>';
			echo esc_html( $message );
			echo ' <a href="' . esc_url( admin_url( 'admin.php?page=bookready' ) ) . '">';
			echo esc_html__( 'Open BookReady', 'bookready' );
			echo '</a></p></div>';
		}
	}
}
