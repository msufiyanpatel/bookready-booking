<?php
/**
 * Database schema migrations for BookReady.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and drops site-scoped tables (br_{site_id}_*).
 */
class BookReady_DB {

	/**
	 * All logical table suffixes managed by this class.
	 *
	 * @return string[]
	 */
	public static function table_suffixes(): array {
		return array(
			'services',
			'staff',
			'staff_services',
			'availability',
			'blocked_dates',
			'bookings',
			'coupons',
			'settings',
		);
	}

	/**
	 * Resolve the full table name for a site.
	 *
	 * @param int    $site_id Site / blog ID.
	 * @param string $suffix  Table suffix without br_{id}_ prefix.
	 */
	public static function table_name( int $site_id, string $suffix ): string {
		global $wpdb;

		return $wpdb->prefix . 'br_' . $site_id . '_' . $suffix;
	}

	/**
	 * Create all plugin tables for a site.
	 *
	 * @param int $site_id Target site ID.
	 */
	public static function create_tables( int $site_id ): void {
		global $wpdb;

		$previous_blog = get_current_blog_id();
		$switched      = false;

		if ( $site_id !== $previous_blog && is_multisite() ) {
			switch_to_blog( $site_id );
			$switched = true;
		}

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();

		$services        = self::table_name( $site_id, 'services' );
		$staff           = self::table_name( $site_id, 'staff' );
		$staff_services  = self::table_name( $site_id, 'staff_services' );
		$availability    = self::table_name( $site_id, 'availability' );
		$blocked_dates   = self::table_name( $site_id, 'blocked_dates' );
		$bookings        = self::table_name( $site_id, 'bookings' );
		$coupons         = self::table_name( $site_id, 'coupons' );
		$settings        = self::table_name( $site_id, 'settings' );

		$sql_services = "CREATE TABLE {$services} (
			id int(11) NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL,
			description text,
			category varchar(100) DEFAULT NULL,
			duration int(11) NOT NULL DEFAULT 0,
			base_price decimal(10,2) NOT NULL DEFAULT 0.00,
			pricing_type enum('fixed','variable') NOT NULL DEFAULT 'fixed',
			deposit_pct decimal(5,2) DEFAULT NULL,
			service_image varchar(500) DEFAULT NULL,
			status enum('active','inactive') NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY category (category)
		) {$charset_collate};";

		$sql_staff = "CREATE TABLE {$staff} (
			id int(11) NOT NULL AUTO_INCREMENT,
			full_name varchar(255) NOT NULL,
			email varchar(255) DEFAULT NULL,
			photo varchar(500) DEFAULT NULL,
			role_title varchar(100) DEFAULT NULL,
			bio text,
			price_override decimal(10,2) DEFAULT NULL,
			status enum('active','inactive') NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY email (email)
		) {$charset_collate};";

		$sql_staff_services = "CREATE TABLE {$staff_services} (
			staff_id int(11) NOT NULL,
			service_id int(11) NOT NULL,
			price_override decimal(10,2) DEFAULT NULL,
			PRIMARY KEY  (staff_id,service_id),
			KEY service_id (service_id)
		) {$charset_collate};";

		$sql_availability = "CREATE TABLE {$availability} (
			id int(11) NOT NULL AUTO_INCREMENT,
			staff_id int(11) NOT NULL,
			day_of_week tinyint(1) NOT NULL,
			start_time time NOT NULL,
			end_time time NOT NULL,
			PRIMARY KEY  (id),
			KEY staff_id (staff_id),
			KEY day_of_week (day_of_week)
		) {$charset_collate};";

		$sql_blocked_dates = "CREATE TABLE {$blocked_dates} (
			id int(11) NOT NULL AUTO_INCREMENT,
			staff_id int(11) NOT NULL,
			date_from date NOT NULL,
			date_to date NOT NULL,
			reason varchar(255) DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY staff_id (staff_id),
			KEY date_from (date_from),
			KEY date_to (date_to)
		) {$charset_collate};";

		$sql_bookings = "CREATE TABLE {$bookings} (
			id int(11) NOT NULL AUTO_INCREMENT,
			service_id int(11) NOT NULL,
			staff_id int(11) NOT NULL,
			customer_name varchar(255) NOT NULL,
			customer_email varchar(255) DEFAULT NULL,
			customer_phone varchar(50) DEFAULT NULL,
			booking_date date NOT NULL,
			booking_time time NOT NULL,
			status enum('pending','confirmed','cancelled','completed','no_show','awaiting_payment','refunded') NOT NULL DEFAULT 'pending',
			payment_mode enum('online','deposit','offline') NOT NULL,
			amount_total decimal(10,2) NOT NULL DEFAULT 0.00,
			amount_paid decimal(10,2) NOT NULL DEFAULT 0.00,
			coupon_id int(11) DEFAULT NULL,
			stripe_intent_id varchar(255) DEFAULT NULL,
			notes text,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY service_id (service_id),
			KEY staff_id (staff_id),
			KEY booking_date (booking_date),
			KEY status (status),
			KEY coupon_id (coupon_id)
		) {$charset_collate};";

		$sql_coupons = "CREATE TABLE {$coupons} (
			id int(11) NOT NULL AUTO_INCREMENT,
			code varchar(100) NOT NULL,
			discount_type enum('percentage','fixed') NOT NULL,
			discount_value decimal(10,2) NOT NULL DEFAULT 0.00,
			service_ids text,
			min_order_value decimal(10,2) DEFAULT NULL,
			usage_limit int(11) DEFAULT NULL,
			per_customer_limit int(11) NOT NULL DEFAULT 1,
			usage_count int(11) NOT NULL DEFAULT 0,
			expiry_date date DEFAULT NULL,
			status enum('active','inactive') NOT NULL DEFAULT 'active',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY code (code),
			KEY status (status),
			KEY expiry_date (expiry_date)
		) {$charset_collate};";

		$sql_settings = "CREATE TABLE {$settings} (
			setting_key varchar(100) NOT NULL,
			setting_value longtext NOT NULL,
			PRIMARY KEY  (setting_key)
		) {$charset_collate};";

		dbDelta( $sql_services );
		dbDelta( $sql_staff );
		dbDelta( $sql_staff_services );
		dbDelta( $sql_availability );
		dbDelta( $sql_blocked_dates );
		dbDelta( $sql_bookings );
		dbDelta( $sql_coupons );
		dbDelta( $sql_settings );

		self::ensure_innodb_engine( $site_id );
		self::create_foreign_keys( $site_id );

		update_option( BookReady_Security::option_key( 'db_version' ), BRA_VERSION, false );

		if ( $switched ) {
			restore_current_blog();
		}
	}

	/**
	 * Ensure all BookReady tables use InnoDB (required for foreign keys).
	 *
	 * @param int $site_id Target site ID.
	 */
	private static function ensure_innodb_engine( int $site_id ): void {
		global $wpdb;

		foreach ( self::table_suffixes() as $suffix ) {
			$table = self::table_name( $site_id, $suffix );

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "ALTER TABLE `{$table}` ENGINE=InnoDB" );
		}
	}

	/**
	 * Add foreign-key constraints (not handled reliably by dbDelta).
	 *
	 * @param int $site_id Target site ID.
	 */
	private static function create_foreign_keys( int $site_id ): void {
		global $wpdb;

		$staff          = self::table_name( $site_id, 'staff' );
		$services       = self::table_name( $site_id, 'services' );
		$staff_services = self::table_name( $site_id, 'staff_services' );

		$fk_staff = 'bra_' . $site_id . '_ss_staff_fk';
		$fk_svc   = 'bra_' . $site_id . '_ss_service_fk';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$staff_fk_exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
				WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s',
				DB_NAME,
				$staff_services,
				$fk_staff
			)
		);

		if ( ! $staff_fk_exists ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				"ALTER TABLE `{$staff_services}`
				ADD CONSTRAINT `{$fk_staff}`
				FOREIGN KEY (`staff_id`) REFERENCES `{$staff}` (`id`)
				ON DELETE CASCADE ON UPDATE CASCADE"
			);
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$service_fk_exists = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
				WHERE TABLE_SCHEMA = %s AND TABLE_NAME = %s AND CONSTRAINT_NAME = %s',
				DB_NAME,
				$staff_services,
				$fk_svc
			)
		);

		if ( ! $service_fk_exists ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query(
				"ALTER TABLE `{$staff_services}`
				ADD CONSTRAINT `{$fk_svc}`
				FOREIGN KEY (`service_id`) REFERENCES `{$services}` (`id`)
				ON DELETE CASCADE ON UPDATE CASCADE"
			);
		}
	}

	/**
	 * Drop all plugin tables for a site (destructive).
	 *
	 * @param int $site_id Target site ID.
	 */
	public static function drop_tables( int $site_id ): void {
		global $wpdb;

		$previous_blog = get_current_blog_id();
		$switched      = false;

		if ( $site_id !== $previous_blog && is_multisite() ) {
			switch_to_blog( $site_id );
			$switched = true;
		}

		$drop_order = array(
			'bookings',
			'blocked_dates',
			'availability',
			'staff_services',
			'coupons',
			'staff',
			'services',
			'settings',
		);

		$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 0' );

		foreach ( $drop_order as $suffix ) {
			$table = self::table_name( $site_id, $suffix );

			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
		}

		$wpdb->query( 'SET FOREIGN_KEY_CHECKS = 1' );

		delete_option( BookReady_Security::option_key( 'db_version' ) );

		if ( $switched ) {
			restore_current_blog();
		}
	}
}
