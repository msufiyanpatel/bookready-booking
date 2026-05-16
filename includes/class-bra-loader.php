<?php
/**
 * Register all actions and filters for the plugin.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orchestrates hook registration for admin and public components.
 */
class BRA_Loader {

	/**
	 * @var array<int, array{0: string, 1: object, 2: string, 3: int, 4: int}>
	 */
	protected array $actions = array();

	/**
	 * @var array<int, array{0: string, 1: object, 2: string, 3: int, 4: int}>
	 */
	protected array $filters = array();

	/**
	 * Load dependencies and register hooks.
	 */
	public function run(): void {
		require_once BRA_PLUGIN_DIR . 'admin/class-bra-admin.php';
		require_once BRA_PLUGIN_DIR . 'admin/class-bra-admin-notices.php';
		require_once BRA_PLUGIN_DIR . 'public/class-bra-public.php';

		$rest_api = new BookReady_REST_API();
		$rest_api->init();

		$plugin_admin  = new BRA_Admin();
		$plugin_public = new BRA_Public();

		$this->add_action( 'admin_menu', $plugin_admin, 'register_admin_menu' );
		$this->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_assets' );
		$this->add_action( 'admin_init', $plugin_admin, 'register_settings' );

		BRA_Admin_Notices::init();

		$this->add_action( 'init', $plugin_public, 'register_shortcodes' );

		$this->register_hooks();
	}

	/**
	 * @param string   $hook          Hook name.
	 * @param object   $component     Object instance.
	 * @param string   $callback      Method name.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 */
	public function add_action( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * @param string   $hook          Hook name.
	 * @param object   $component     Object instance.
	 * @param string   $callback      Method name.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 */
	public function add_filter( string $hook, object $component, string $callback, int $priority = 10, int $accepted_args = 1 ): void {
		$this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
	}

	/**
	 * @param array<int, array{0: string, 1: object, 2: string, 3: int, 4: int}> $hooks      Collection.
	 * @param string   $hook          Hook name.
	 * @param object   $component     Object instance.
	 * @param string   $callback      Method name.
	 * @param int      $priority      Priority.
	 * @param int      $accepted_args Accepted argument count.
	 * @return array<int, array{0: string, 1: object, 2: string, 3: int, 4: int}>
	 */
	private function add( array $hooks, string $hook, object $component, string $callback, int $priority, int $accepted_args ): array {
		$hooks[] = array( $hook, $component, $callback, $priority, $accepted_args );

		return $hooks;
	}

	/**
	 * Register collected hooks with WordPress.
	 */
	private function register_hooks(): void {
		foreach ( $this->filters as $hook ) {
			add_filter( $hook[0], array( $hook[1], $hook[2] ), $hook[3], $hook[4] );
		}

		foreach ( $this->actions as $hook ) {
			add_action( $hook[0], array( $hook[1], $hook[2] ), $hook[3], $hook[4] );
		}
	}
}
