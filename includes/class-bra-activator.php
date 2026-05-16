<?php
/**
 * Fired during plugin activation.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles plugin activation and per-site table creation.
 */
class BRA_Activator {

	/**
	 * Activate the plugin for the current site.
	 */
	public static function activate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			$sites = get_sites( array( 'fields' => 'ids' ) );

			foreach ( $sites as $site_id ) {
				BookReady_DB::create_tables( (int) $site_id );
			}
		} else {
			BookReady_DB::create_tables( get_current_blog_id() );
		}

		if ( $network_wide && is_multisite() ) {
			$sites = get_sites( array( 'fields' => 'ids' ) );

			foreach ( $sites as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::register_capability();
				restore_current_blog();
			}
		} else {
			self::register_capability();
		}
	}

	/**
	 * Create database tables for a specific blog.
	 *
	 * @param int $blog_id Target blog ID.
	 */
	public static function create_tables_for_site( int $blog_id ): void {
		BookReady_DB::create_tables( $blog_id );
	}

	/**
	 * Grant bookready_admin to administrators on the current site.
	 */
	public static function register_capability(): void {
		$role = get_role( 'administrator' );

		if ( $role && ! $role->has_cap( 'bookready_admin' ) ) {
			$role->add_cap( 'bookready_admin' );
		}
	}
}
