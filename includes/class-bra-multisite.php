<?php
/**
 * Multisite-specific behavior.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensures per-site isolation when the plugin is network-activated.
 */
class BRA_Multisite {

	/**
	 * Register multisite hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wpmu_new_blog', array( $this, 'on_wpmu_new_blog' ), 10, 6 );
		add_action( 'wp_initialize_site', array( $this, 'on_new_site' ), 10, 1 );
		add_action( 'activate_blog', array( $this, 'on_blog_activated' ), 10, 1 );
	}

	/**
	 * Whether BookReady is active for the network.
	 */
	private function is_network_active(): bool {
		return is_plugin_active_for_network(
			plugin_basename( BRA_PLUGIN_DIR . 'bookready.php' )
		);
	}

	/**
	 * Create tables when a new child site is added (legacy multisite hook).
	 *
	 * @param int    $blog_id Blog ID.
	 * @param int    $user_id User ID.
	 * @param string $domain  Site domain.
	 * @param string $path    Site path.
	 * @param int    $site_id Network site ID.
	 * @param array  $meta    Site meta.
	 */
	public function on_wpmu_new_blog( int $blog_id, int $user_id, string $domain, string $path, int $site_id, array $meta ): void {
		unset( $user_id, $domain, $path, $site_id, $meta );

		if ( ! $this->is_network_active() ) {
			return;
		}

		self::provision_site( $blog_id );
	}

	/**
	 * Create tables when a new site is added to the network (WP 5.1+).
	 *
	 * @param WP_Site $new_site New site object.
	 */
	public function on_new_site( WP_Site $new_site ): void {
		if ( ! $this->is_network_active() ) {
			return;
		}

		self::provision_site( (int) $new_site->blog_id );
	}

	/**
	 * Create tables when a subsite is activated.
	 *
	 * @param int $blog_id Activated blog ID.
	 */
	public function on_blog_activated( int $blog_id ): void {
		if ( ! $this->is_network_active() ) {
			return;
		}

		self::provision_site( $blog_id );
	}

	/**
	 * Create tables and grant bookready_admin on a subsite.
	 *
	 * @param int $blog_id Blog ID.
	 */
	private function provision_site( int $blog_id ): void {
		BookReady_DB::create_tables( $blog_id );

		if ( is_multisite() ) {
			switch_to_blog( $blog_id );
		}

		BRA_Activator::register_capability();

		if ( is_multisite() ) {
			restore_current_blog();
		}
	}
}
