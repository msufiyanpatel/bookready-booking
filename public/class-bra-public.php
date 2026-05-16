<?php
/**
 * Public-facing functionality.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Legacy public hooks — shortcodes live in BookReady_Shortcodes.
 */
class BRA_Public {

	/**
	 * Register shortcodes (deprecated — use BookReady_Shortcodes).
	 */
	public function register_shortcodes(): void {
		add_shortcode( 'bookready', array( $this, 'render_legacy_booking' ) );
	}

	/**
	 * Legacy [bookready] shortcode maps to [bookready_booking].
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 */
	public function render_legacy_booking( $atts ): string {
		$atts = is_array( $atts ) ? $atts : array();

		return BookReady_Shortcodes::render_booking( $atts );
	}
}
