<?php
/**
 * Availability slot calculation and caching.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates bookable time slots for staff on a given date.
 */
class BookReady_Slots {

	private const CACHE_TTL = 900;

	/**
	 * Slot step in minutes (15, 30, or 60).
	 */
	private static function slot_interval(): int {
		$interval = (int) BookReady_Settings::get( 'slot_interval', 30 );

		return in_array( $interval, array( 15, 30, 60 ), true ) ? $interval : 30;
	}

	/**
	 * Per-staff cache generation; bumping invalidates all slot transients for that staff member.
	 */
	private static function cache_version( int $staff_id ): int {
		return (int) get_option( 'br_slots_v_' . $staff_id, 0 );
	}

	/**
	 * Transient key for slot cache.
	 */
	public static function cache_key( int $staff_id, string $date, int $service_id ): string {
		return 'br_slots_' . $staff_id . '_' . $date . '_' . $service_id . '_v' . self::cache_version( $staff_id );
	}

	/**
	 * Invalidate cached slots for a staff member (all dates and services).
	 */
	public static function bust_cache( int $staff_id, string $date = '' ): void {
		unset( $date );
		update_option( 'br_slots_v_' . $staff_id, self::cache_version( $staff_id ) + 1, false );
	}

	/**
	 * Normalize a time string to HH:MM (24-hour).
	 */
	public static function normalize_time( string $time ): string {
		$time = trim( $time );

		if ( preg_match( '/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $time, $matches ) ) {
			return sprintf( '%02d:%02d', (int) $matches[1], (int) $matches[2] );
		}

		$parsed = strtotime( $time );

		if ( false !== $parsed ) {
			return wp_date( 'H:i', $parsed );
		}

		return substr( $time, 0, 5 );
	}

	/**
	 * Calculate availability slots.
	 *
	 * @return array<int, array{time: string, available: bool}>
	 */
	public static function get_slots( int $service_id, int $staff_id, string $date, bool $skip_cache = false ): array|WP_Error {
		$cache_key = self::cache_key( $staff_id, $date, $service_id );

		if ( ! $skip_cache ) {
			$cached = get_transient( $cache_key );

			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		global $wpdb;

		$service = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . bra_table( 'services' ) . ' WHERE id = %d AND status = %s',
				$service_id,
				'active'
			),
			ARRAY_A
		);

		if ( ! $service ) {
			return new WP_Error( 'invalid_service', __( 'Service not found.', 'bookready' ) );
		}

		$staff = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . bra_table( 'staff' ) . ' WHERE id = %d AND status = %s',
				$staff_id,
				'active'
			),
			ARRAY_A
		);

		if ( ! $staff ) {
			return new WP_Error( 'invalid_staff', __( 'Staff member not found.', 'bookready' ) );
		}

		if ( self::is_date_blocked( $staff_id, $date ) ) {
			$slots = array();
			set_transient( $cache_key, $slots, self::CACHE_TTL );

			return $slots;
		}

		$duration = max( 1, (int) $service['duration'] );
		$dt       = new DateTime( $date, wp_timezone() );
		$day      = (int) $dt->format( 'w' );

		$windows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT start_time, end_time FROM ' . bra_table( 'availability' ) . '
				WHERE staff_id = %d AND day_of_week = %d
				ORDER BY start_time ASC',
				$staff_id,
				$day
			),
			ARRAY_A
		);

		if ( empty( $windows ) ) {
			$slots = array();
			set_transient( $cache_key, $slots, self::CACHE_TTL );

			return $slots;
		}

		$booked = self::get_booked_ranges( $staff_id, $date );
		$slots  = array();

		foreach ( $windows as $window ) {
			$window_start = self::time_to_minutes( (string) $window['start_time'] );
			$window_end   = self::time_to_minutes( (string) $window['end_time'] );

			for ( $start = $window_start; $start + $duration <= $window_end; $start += self::slot_interval() ) {
				$end       = $start + $duration;
				$available = true;

				foreach ( $booked as $range ) {
					if ( self::ranges_overlap( $start, $end, $range['start'], $range['end'] ) ) {
						$available = false;
						break;
					}
				}

				$time_key = self::minutes_to_time( $start );

				if ( $available && self::is_slot_too_soon( $date, $time_key ) ) {
					$available = false;
				}

				if ( ! isset( $slots[ $time_key ] ) ) {
					$slots[ $time_key ] = array(
						'time'      => $time_key,
						'available' => $available,
					);
				} elseif ( $available ) {
					$slots[ $time_key ]['available'] = true;
				}
			}
		}

		$result = array_values( $slots );
		usort(
			$result,
			static fn( $a, $b ) => strcmp( $a['time'], $b['time'] )
		);

		set_transient( $cache_key, $result, self::CACHE_TTL );

		return $result;
	}

	/**
	 * Check whether a specific slot can be booked.
	 */
	public static function is_slot_available( int $service_id, int $staff_id, string $date, string $time ): bool {
		$time  = self::normalize_time( $time );
		$slots = self::get_slots( $service_id, $staff_id, $date, true );

		if ( is_wp_error( $slots ) ) {
			return false;
		}

		foreach ( $slots as $slot ) {
			if ( self::normalize_time( (string) $slot['time'] ) === $time && $slot['available'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the slot starts before the minimum advance booking window.
	 */
	private static function is_slot_too_soon( string $date, string $time ): bool {
		$min_hours = (int) BookReady_Settings::get( 'min_advance_booking_hours', 1 );

		if ( $min_hours <= 0 ) {
			return false;
		}

		try {
			$slot_dt = new DateTime( $date . ' ' . self::normalize_time( $time ) . ':00', wp_timezone() );
			$min_dt  = new DateTime( 'now', wp_timezone() );
			$min_dt->modify( '+' . $min_hours . ' hours' );

			return $slot_dt < $min_dt;
		} catch ( Exception $e ) {
			return true;
		}
	}

	/**
	 * @return array<int, array{start: int, end: int}>
	 */
	private static function get_booked_ranges( int $staff_id, string $date ): array {
		global $wpdb;

		$bookings_table = bra_table( 'bookings' );
		$services_table = bra_table( 'services' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT b.booking_time, s.duration
				FROM {$bookings_table} b
				INNER JOIN {$services_table} s ON s.id = b.service_id
				WHERE b.staff_id = %d AND b.booking_date = %s
				AND b.status NOT IN ('cancelled', 'refunded')",
				$staff_id,
				$date
			),
			ARRAY_A
		);

		$ranges = array();

		foreach ( $rows ?: array() as $row ) {
			$start    = self::time_to_minutes( (string) $row['booking_time'] );
			$end      = $start + max( 1, (int) $row['duration'] );
			$ranges[] = array(
				'start' => $start,
				'end'   => $end,
			);
		}

		return $ranges;
	}

	private static function is_date_blocked( int $staff_id, string $date ): bool {
		global $wpdb;

		$table = bra_table( 'blocked_dates' );
		$count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table}
				WHERE staff_id = %d AND date_from <= %s AND date_to >= %s",
				$staff_id,
				$date,
				$date
			)
		);

		return $count > 0;
	}

	private static function ranges_overlap( int $a_start, int $a_end, int $b_start, int $b_end ): bool {
		return $a_start < $b_end && $b_start < $a_end;
	}

	private static function time_to_minutes( string $time ): int {
		$normalized = self::normalize_time( $time );
		$parts      = explode( ':', $normalized );

		return ( (int) $parts[0] * 60 ) + (int) ( $parts[1] ?? 0 );
	}

	private static function minutes_to_time( int $minutes ): string {
		return sprintf( '%02d:%02d', (int) floor( $minutes / 60 ), $minutes % 60 );
	}
}
