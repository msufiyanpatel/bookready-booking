<?php
/**
 * Plugin Name: BookReady
 * Plugin URI: https://techoven.com/bookready
 * Description: Multi-site booking plugin with Stripe payments, staff management, and shortcode-based UI.
 * Version: 1.0.0
 * Author: TechOven Solutions
 * Author URI: https://techoven.com
 * License: GPL-2.0+
 * Text Domain: bookready
 * Domain Path: /languages
 * Network: true
 * Requires at least: 6.0
 * Requires PHP: 8.1
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BRA_VERSION', '1.0.0' );
define( 'BRA_PLUGIN_FILE', __FILE__ );
define( 'BRA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BRA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

$bra_autoload = BRA_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! file_exists( $bra_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-error"><p>';
			echo esc_html__(
				'BookReady requires Composer dependencies. Run composer install --no-dev in the plugin directory.',
				'bookready'
			);
			echo '</p></div>';
		}
	);

	return;
}

require_once $bra_autoload;

/**
 * Returns a site-scoped table name: {wpdb_prefix}br_{blog_id}_{suffix}.
 *
 * @param string $suffix Table suffix without leading underscore.
 */
function bra_table( string $suffix ): string {
	global $wpdb;

	$blog_id = get_current_blog_id();

	return $wpdb->prefix . 'br_' . $blog_id . '_' . $suffix;
}

/**
 * Begins plugin execution.
 */
function bra_run(): void {
	BookReady_Notifications::init();
	BookReady_Shortcodes::init();

	$loader = new BRA_Loader();
	$loader->run();

	if ( is_multisite() ) {
		$multisite = new BRA_Multisite();
		$multisite->register_hooks();
	}
}

register_activation_hook(
	__FILE__,
	static function ( bool $network_wide = false ): void {
		BRA_Activator::activate( $network_wide );
	}
);
register_deactivation_hook( __FILE__, array( 'BRA_Deactivator', 'deactivate' ) );

bra_run();
