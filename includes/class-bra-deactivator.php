<?php
/**
 * Fired during plugin deactivation.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin deactivation.
 */
class BRA_Deactivator {

	/**
	 * Deactivate the plugin for the current site.
	 *
	 * Tables and data are intentionally preserved.
	 */
	public static function deactivate(): void {
		$blog_id = get_current_blog_id();

		delete_transient( 'br_' . $blog_id . '_cache' );

		wp_clear_scheduled_hook( 'bookready_send_reminders' );
		BookReady_Notifications::deactivate();

		/**
		 * Fires after BookReady is deactivated on a site.
		 *
		 * @param int $blog_id Current blog ID.
		 */
		do_action( 'bra_deactivated', $blog_id );
	}
}
