<?php
/**
 * BookReady shortcodes with conditional asset loading.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers [bookready_*] shortcodes; assets load only when a shortcode is present.
 */
class BookReady_Shortcodes {

	private static bool $admin_assets_needed    = false;
	private static bool $public_assets_needed   = false;
	/**
	 * Register shortcodes and asset hooks.
	 */
	public static function init(): void {
		add_shortcode( 'bookready_admin', array( __CLASS__, 'render_admin' ) );
		add_shortcode( 'bookready_booking', array( __CLASS__, 'render_booking' ) );
		add_shortcode( 'bookready_service_selector', array( __CLASS__, 'render_service_selector' ) );
		add_shortcode( 'bookready_staff_selector', array( __CLASS__, 'render_staff_selector' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_detected_assets' ), 20 );
	}

	/**
	 * Pre-detect shortcodes in post content (before shortcode runs).
	 */
	public static function enqueue_detected_assets(): void {
		if ( is_admin() ) {
			return;
		}

		$post = get_post();

		if ( ! $post || empty( $post->post_content ) ) {
			return;
		}

		$content = (string) $post->post_content;

		if ( has_shortcode( $content, 'bookready_admin' ) ) {
			self::$admin_assets_needed = true;
			self::enqueue_admin_assets();
		}

		if ( has_shortcode( $content, 'bookready_booking' ) ) {
			self::$public_assets_needed = true;
			self::enqueue_public_booking_assets();
		}

		if ( has_shortcode( $content, 'bookready_service_selector' ) ) {
			self::$public_assets_needed = true;
			self::enqueue_public_booking_assets();
		}

		if ( has_shortcode( $content, 'bookready_staff_selector' ) ) {
			self::$public_assets_needed = true;
			self::enqueue_public_booking_assets();
		}
	}

	/**
	 * [bookready_admin]
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render_admin( $atts ): string {
		unset( $atts );

		if ( ! current_user_can( 'bookready_admin' ) ) {
			return '';
		}

		if ( ! is_admin() ) {
			self::$admin_assets_needed = true;
			self::enqueue_admin_assets();
		}

		return '<div id="bookready-admin-root" class="bookready-admin-root"></div>';
	}

	/**
	 * [bookready_booking service_id=""]
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render_booking( $atts ): string {
		if ( is_admin() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'service_id' => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'bookready_booking'
		);

		$service_id = absint( $atts['service_id'] );

		self::$public_assets_needed = true;
		self::enqueue_public_booking_assets( $service_id );

		return sprintf(
			'<div id="bookready-booking-root" class="bookready-booking-root" data-service-id="%d"></div>',
			$service_id
		);
	}

	/**
	 * [bookready_service_selector category=""]
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render_service_selector( $atts ): string {
		if ( is_admin() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'category' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'bookready_service_selector'
		);

		$category = sanitize_text_field( (string) $atts['category'] );

		self::$public_assets_needed = true;
		self::enqueue_public_booking_assets();

		return sprintf(
			'<div id="bookready-service-selector" class="bookready-service-selector" data-category="%s"></div>',
			esc_attr( $category )
		);
	}

	/**
	 * [bookready_staff_selector service_id=""] — service_id required.
	 *
	 * @param array<string, string>|string $atts Attributes.
	 */
	public static function render_staff_selector( $atts ): string {
		if ( is_admin() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'service_id' => '0',
			),
			is_array( $atts ) ? $atts : array(),
			'bookready_staff_selector'
		);

		$service_id = absint( $atts['service_id'] );

		if ( ! $service_id ) {
			return '<p class="bookready-error">' . esc_html__( 'service_id is required for the staff selector.', 'bookready' ) . '</p>';
		}

		self::$public_assets_needed = true;
		self::enqueue_public_booking_assets( 0, $service_id );

		return sprintf(
			'<div id="bookready-staff-selector" class="bookready-staff-selector" data-service-id="%d"></div>',
			$service_id
		);
	}

	/**
	 * Enqueue admin SPA assets (never on wp-admin screens except via shortcode on front-end).
	 */
	private static function enqueue_admin_assets(): void {
		if ( is_admin() ) {
			return;
		}

		self::enqueue_admin_assets_internal( false );
	}

	/**
	 * Enqueue admin assets (wp-admin or front-end shortcode).
	 *
	 * @param bool $in_wp_admin Whether called from wp-admin screen.
	 */
	public static function enqueue_admin_assets_internal( bool $in_wp_admin = false ): void {
		if ( ! $in_wp_admin && is_admin() ) {
			return;
		}

		$js_path  = BRA_PLUGIN_DIR . 'assets/admin/js/bookready-admin.js';
		$css_path = BRA_PLUGIN_DIR . 'assets/admin/css/bookready-admin.css';

		if ( ! file_exists( $js_path ) ) {
			return;
		}

		$site_id = get_current_blog_id();

		if ( $in_wp_admin ) {
			wp_enqueue_media();
		}

		if ( file_exists( $css_path ) ) {
			wp_enqueue_style(
				'bookready-admin',
				BRA_PLUGIN_URL . 'assets/admin/css/bookready-admin.css',
				array(),
				(string) filemtime( $css_path )
			);
		}

		wp_enqueue_script(
			'bookready-admin',
			BRA_PLUGIN_URL . 'assets/admin/js/bookready-admin.js',
			array(),
			(string) filemtime( $js_path ),
			true
		);

		wp_localize_script(
			'bookready-admin',
			'BookReadyAdmin',
			array(
				'apiBase'   => esc_url_raw( rest_url( 'bookready/v1/' ) ),
				'nonce'     => wp_create_nonce( 'wp_rest' ),
				'siteId'    => $site_id,
				'currency'  => self::get_currency( $site_id ),
				'ajaxUrl'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'timezones' => timezone_identifiers_list(),
			)
		);
	}

	/**
	 * Enqueue public booking assets.
	 *
	 * @param int $preselected_service Optional service ID for booking widget.
	 * @param int $preselected_staff   Optional staff context service ID.
	 */
	private static function enqueue_public_booking_assets( int $preselected_service = 0, int $preselected_staff = 0 ): void {
		if ( is_admin() ) {
			return;
		}

		$css_path = BRA_PLUGIN_DIR . 'assets/public/css/bookready-booking.css';
		$js_path  = BRA_PLUGIN_DIR . 'assets/public/js/bookready-booking.js';

		if ( ! file_exists( $js_path ) ) {
			return;
		}

		$site_id = get_current_blog_id();

		if ( file_exists( $css_path ) && ! wp_style_is( 'bookready-booking', 'enqueued' ) ) {
			wp_enqueue_style(
				'bookready-booking',
				BRA_PLUGIN_URL . 'assets/public/css/bookready-booking.css',
				array(),
				(string) filemtime( $css_path )
			);
		}

		if ( ! wp_script_is( 'bookready-booking', 'enqueued' ) ) {
			wp_enqueue_script(
				'bookready-booking',
				BRA_PLUGIN_URL . 'assets/public/js/bookready-booking.js',
				array(),
				(string) filemtime( $js_path ),
				true
			);

			$stripe_public = BookReady_Stripe::get_public_settings( $site_id );

			wp_localize_script(
				'bookready-booking',
				'BookReadyPublic',
				self::get_public_script_data( $site_id, $preselected_service, $stripe_public )
			);
		}

		if ( $preselected_staff && wp_script_is( 'bookready-booking', 'enqueued' ) ) {
			wp_add_inline_script(
				'bookready-booking',
				'window.BookReadyPublic = window.BookReadyPublic || {}; window.BookReadyPublic.preselectedStaffService = ' . (int) $preselected_staff . ';',
				'before'
			);
		}
	}

	/**
	 * @param int                  $site_id           Site ID.
	 * @param int                  $preselected_service Service ID.
	 * @param array<string, mixed> $stripe_public     Public Stripe settings.
	 * @return array<string, mixed>
	 */
	private static function get_public_script_data( int $site_id, int $preselected_service, array $stripe_public ): array {
		$payment_modes = BookReady_Settings::get( 'payment_modes', array( 'online', 'offline' ) );

		if ( ! is_array( $payment_modes ) ) {
			$payment_modes = array( 'online', 'offline' );
		}

		$payment_modes = array_values(
			array_intersect(
				array_map( 'sanitize_text_field', $payment_modes ),
				array( 'online', 'deposit', 'offline' )
			)
		);

		if ( empty( $payment_modes ) ) {
			$payment_modes = array( 'offline' );
		}

		$url_service = isset( $_GET['service_id'] ) ? absint( $_GET['service_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $url_service && isset( $_GET['bookready_service'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$url_service = absint( $_GET['bookready_service'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		if ( $url_service && ! $preselected_service ) {
			$preselected_service = $url_service;
		}

		return array(
			'apiBase'            => esc_url_raw( rest_url( 'bookready/v1/' ) ),
			'nonce'              => wp_create_nonce( 'wp_rest' ),
			'siteId'             => $site_id,
			'preselectedService' => $preselected_service,
			'stripePublicKey'    => (string) ( $stripe_public['publishable_key'] ?? '' ),
			'currency'           => self::get_currency( $site_id ),
			'bookingPageUrl'     => self::get_booking_page_url(),
			'paymentModes'       => $payment_modes,
		);
	}

	/**
	 * Site currency (never exposes secret keys).
	 */
	private static function get_currency( int $site_id ): string {
		$stored = get_option( 'br_' . $site_id . '_currency', '' );

		if ( is_string( $stored ) && '' !== $stored ) {
			return strtoupper( $stored );
		}

		$stripe = BookReady_Stripe::get_settings( $site_id );

		return strtoupper( (string) ( $stripe['currency'] ?: 'usd' ) );
	}

	/**
	 * Find permalink of a page containing [bookready_booking].
	 */
	private static function get_booking_page_url(): string {
		static $cached = null;

		if ( null !== $cached ) {
			return $cached;
		}

		$pages = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'fields'         => 'ids',
			)
		);

		foreach ( $pages as $page_id ) {
			$content = (string) get_post_field( 'post_content', $page_id );

			if ( has_shortcode( $content, 'bookready_booking' ) ) {
				$cached = (string) get_permalink( $page_id );

				return $cached;
			}
		}

		$cached = home_url( '/' );

		return $cached;
	}
}
