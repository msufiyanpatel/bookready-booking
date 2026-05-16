<?php
/**
 * Booking creation, coupons, notifications, and security helpers.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core booking business logic.
 */
class BookReady_Bookings {

	private const RATE_LIMIT_MAX = 10;
	private const RATE_LIMIT_TTL = HOUR_IN_SECONDS;

	/**
	 * @return array<string, mixed>|WP_Error
	 */
	public static function validate_coupon( string $code, int $service_id, float $amount ) {
		global $wpdb;

		$table = bra_table( 'coupons' );
		$code  = sanitize_text_field( $code );

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE code = %s AND status = %s",
				$code,
				'active'
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return new WP_Error( 'invalid_coupon', __( 'Invalid coupon code.', 'bookready' ) );
		}

		if ( ! empty( $row['expiry_date'] ) && $row['expiry_date'] < gmdate( 'Y-m-d' ) ) {
			return new WP_Error( 'expired_coupon', __( 'This coupon has expired.', 'bookready' ) );
		}

		if ( null !== $row['usage_limit'] && (int) $row['usage_count'] >= (int) $row['usage_limit'] ) {
			return new WP_Error( 'coupon_limit', __( 'This coupon has reached its usage limit.', 'bookready' ) );
		}

		if ( null !== $row['min_order_value'] && $amount < (float) $row['min_order_value'] ) {
			return new WP_Error( 'min_order', __( 'Order does not meet the minimum value for this coupon.', 'bookready' ) );
		}

		if ( ! empty( $row['service_ids'] ) ) {
			$allowed = array_filter( array_map( 'absint', explode( ',', (string) $row['service_ids'] ) ) );

			if ( ! empty( $allowed ) && ! in_array( $service_id, $allowed, true ) ) {
				return new WP_Error( 'coupon_service', __( 'Coupon is not valid for this service.', 'bookready' ) );
			}
		}

		$discount = self::calculate_discount( $row, $amount );
		$final    = max( 0, round( $amount - $discount, 2 ) );

		return array(
			'valid'           => true,
			'coupon_id'       => (int) $row['id'],
			'discount_type'   => $row['discount_type'],
			'discount_value'  => (float) $row['discount_value'],
			'discount_amount' => $discount,
			'final_amount'    => $final,
		);
	}

	/**
	 * @param array<string, mixed> $coupon_row Coupon DB row.
	 */
	public static function calculate_discount( array $coupon_row, float $amount ): float {
		if ( 'percentage' === $coupon_row['discount_type'] ) {
			return round( $amount * ( (float) $coupon_row['discount_value'] / 100 ), 2 );
		}

		return min( $amount, (float) $coupon_row['discount_value'] );
	}

	/**
	 * @param array<string, mixed> $service Service row.
	 */
	public static function calculate_charge_amount( array $service, float $subtotal, string $payment_mode ): float {
		if ( 'deposit' === $payment_mode ) {
			$pct = null !== $service['deposit_pct'] ? (float) $service['deposit_pct'] : 0;

			if ( $pct > 0 ) {
				return round( $subtotal * ( $pct / 100 ), 2 );
			}
		}

		return $subtotal;
	}

	/**
	 * Check booking rate limit for current IP.
	 */
	public static function is_rate_limited(): bool {
		$key   = self::rate_limit_key();
		$count = (int) get_transient( $key );

		return $count >= self::RATE_LIMIT_MAX;
	}

	/**
	 * Increment booking attempt counter for IP.
	 */
	public static function increment_rate_limit(): void {
		$key   = self::rate_limit_key();
		$count = (int) get_transient( $key );
		$count++;

		set_transient( $key, $count, self::RATE_LIMIT_TTL );
	}

	private static function rate_limit_key(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: 'unknown';

		// Per-site transients; site id in key for object-cache clarity on multisite.
		return 'br_rate_' . get_current_blog_id() . '_' . md5( $ip );
	}

	/**
	 * Store and retrieve cancel token for a booking.
	 */
	public static function set_cancel_token( int $booking_id, string $token ): void {
		update_option( self::cancel_token_option_key( $booking_id ), $token, false );
	}

	public static function get_cancel_token( int $booking_id ): string {
		return (string) get_option( self::cancel_token_option_key( $booking_id ), '' );
	}

	public static function verify_cancel_token( int $booking_id, string $token ): bool {
		$stored = self::get_cancel_token( $booking_id );

		return '' !== $stored && hash_equals( $stored, sanitize_text_field( $token ) );
	}

	private static function cancel_token_option_key( int $booking_id ): string {
		return 'br_' . get_current_blog_id() . '_cancel_' . $booking_id;
	}

	/**
	 * Increment coupon usage after successful booking.
	 */
	public static function increment_coupon_usage( int $coupon_id ): void {
		global $wpdb;

		$table = bra_table( 'coupons' );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET usage_count = usage_count + 1 WHERE id = %d",
				$coupon_id
			)
		);
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function get_booking_row( int $id ): ?array {
		global $wpdb;

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . bra_table( 'bookings' ) . ' WHERE id = %d',
				$id
			),
			ARRAY_A
		);

		return $row ?: null;
	}

	/**
	 * @param array<string, mixed> $row Booking row.
	 * @return array<string, mixed>
	 */
	public static function format_booking( array $row ): array {
		return array(
			'id'               => (int) $row['id'],
			'service_id'       => (int) $row['service_id'],
			'staff_id'         => (int) $row['staff_id'],
			'customer_name'    => $row['customer_name'],
			'customer_email'   => $row['customer_email'],
			'customer_phone'   => $row['customer_phone'],
			'booking_date'     => $row['booking_date'],
			'booking_time'     => substr( (string) $row['booking_time'], 0, 5 ),
			'status'           => $row['status'],
			'payment_mode'     => $row['payment_mode'],
			'amount_total'     => (float) $row['amount_total'],
			'amount_paid'      => (float) $row['amount_paid'],
			'coupon_id'        => null !== $row['coupon_id'] ? (int) $row['coupon_id'] : null,
			'stripe_intent_id' => $row['stripe_intent_id'],
			'notes'            => $row['notes'],
			'created_at'       => $row['created_at'],
			'blog_id'          => get_current_blog_id(),
		);
	}

	/**
	 * Whether cancellation is still allowed by policy.
	 *
	 * @param array<string, mixed> $booking Booking row.
	 */
	public static function can_cancel_booking( array $booking ): bool {
		$hours_before = (int) BookReady_Settings::get( 'cancellation_hours_before', 24 );

		if ( $hours_before <= 0 ) {
			return true;
		}

		$datetime = strtotime( $booking['booking_date'] . ' ' . $booking['booking_time'] );

		if ( false === $datetime ) {
			return false;
		}

		$cutoff = $datetime - ( $hours_before * HOUR_IN_SECONDS );

		return time() < $cutoff;
	}
}
