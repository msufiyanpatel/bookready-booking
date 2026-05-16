<?php
/**
 * Site-scoped settings stored in br_{blog_id}_settings.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings helper for the current site.
 */
class BookReady_Settings {

	/**
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 */
	public static function get( string $key, $default = '' ) {
		global $wpdb;

		$table = bra_table( 'settings' );
		$value = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT setting_value FROM {$table} WHERE setting_key = %s",
				sanitize_key( $key )
			)
		);

		if ( null === $value ) {
			return $default;
		}

		$decoded = json_decode( (string) $value, true );

		return JSON_ERROR_NONE === json_last_error() ? $decoded : $value;
	}

	/**
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value (scalar or array — arrays are JSON-encoded).
	 */
	public static function set( string $key, $value ): bool {
		global $wpdb;

		$table   = bra_table( 'settings' );
		$key     = sanitize_key( $key );
		$stored  = is_array( $value ) ? wp_json_encode( $value ) : (string) $value;

		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT setting_key FROM {$table} WHERE setting_key = %s",
				$key
			)
		);

		if ( $existing ) {
			return false !== $wpdb->update(
				$table,
				array( 'setting_value' => $stored ),
				array( 'setting_key' => $key ),
				array( '%s' ),
				array( '%s' )
			);
		}

		return false !== $wpdb->insert(
			$table,
			array(
				'setting_key'   => $key,
				'setting_value' => $stored,
			),
			array( '%s', '%s' )
		);
	}
}
