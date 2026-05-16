<?php
/**
 * Shared security helpers for REST and forms.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nonce verification and capability checks.
 */
class BookReady_Security {

	/**
	 * Verify X-WP-Nonce header for REST requests.
	 */
	public static function verify_rest_nonce( WP_REST_Request $request ): bool {
		$nonce = $request->get_header( 'X-WP-Nonce' );

		if ( ! $nonce ) {
			$nonce = $request->get_param( '_wpnonce' );
		}

		return (bool) ( $nonce && wp_verify_nonce( (string) $nonce, 'wp_rest' ) );
	}

	/**
	 * Admin REST routes: valid REST nonce AND bookready_admin capability.
	 *
	 * @return true|WP_Error
	 */
	public static function check_admin_rest_permission( WP_REST_Request $request ) {
		if ( ! self::verify_rest_nonce( $request ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Invalid or missing security token.', 'bookready' ),
				array( 'status' => 403 )
			);
		}

		if ( ! current_user_can( 'bookready_admin' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to perform this action.', 'bookready' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Public write routes from shortcode pages: REST nonce required (no admin cap).
	 *
	 * @return true|WP_Error
	 */
	public static function check_public_rest_permission( WP_REST_Request $request ) {
		if ( ! self::verify_rest_nonce( $request ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Invalid or missing security token. Please refresh the page and try again.', 'bookready' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	/**
	 * Guard admin REST handlers — call at the top of admin-only callbacks.
	 *
	 * @return true|WP_Error
	 */
	public static function require_admin( WP_REST_Request $request ) {
		return self::check_admin_rest_permission( $request );
	}

	/**
	 * Site-scoped wp_options key.
	 */
	public static function option_key( string $suffix ): string {
		return 'br_' . get_current_blog_id() . '_' . $suffix;
	}
}
