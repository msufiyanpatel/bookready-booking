<?php
/**
 * Email notifications for BookReady bookings.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends templated booking emails via wp_mail().
 */
class BookReady_Notifications {

	/**
	 * Register hooks and cron.
	 */
	public static function init(): void {
		add_action( 'bookready_booking_created', array( __CLASS__, 'on_booking_created' ), 10, 1 );
		add_action( 'bookready_booking_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 3 );
		add_action( 'bookready_refund_issued', array( __CLASS__, 'on_refund_issued' ), 10, 1 );
		add_action( 'bookready_payment_received', array( __CLASS__, 'on_payment_received' ), 10, 1 );
		add_action( 'bookready_send_reminders', array( __CLASS__, 'process_reminders' ) );

		if ( ! wp_next_scheduled( 'bookready_send_reminders' ) ) {
			wp_schedule_event( time(), 'hourly', 'bookready_send_reminders' );
		}
	}

	/**
	 * Unschedule reminder cron (call on deactivation).
	 */
	public static function deactivate(): void {
		$timestamp = wp_next_scheduled( 'bookready_send_reminders' );

		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'bookready_send_reminders' );
		}
	}

	/**
	 * @param int $booking_id Booking ID.
	 */
	public static function on_booking_created( int $booking_id ): void {
		self::send( 'new_booking_pending', $booking_id );
	}

	/**
	 * @param int    $booking_id Booking ID.
	 * @param string $old_status Previous status.
	 * @param string $new_status New status.
	 */
	public static function on_status_changed( int $booking_id, string $old_status, string $new_status ): void {
		unset( $old_status );

		switch ( $new_status ) {
			case 'confirmed':
				self::send( 'booking_confirmed', $booking_id );
				break;
			case 'cancelled':
				self::send( 'booking_cancelled', $booking_id );
				break;
			case 'completed':
				self::send( 'booking_completed', $booking_id );
				break;
		}
	}

	/**
	 * @param int $booking_id Booking ID.
	 */
	public static function on_refund_issued( int $booking_id ): void {
		self::send( 'refund_issued', $booking_id );
	}

	/**
	 * @param int $booking_id Booking ID.
	 */
	public static function on_payment_received( int $booking_id ): void {
		self::send( 'payment_received', $booking_id );
	}

	/**
	 * Main dispatcher — load data, resolve template, send mail.
	 *
	 * @param string $event      Notification event key.
	 * @param int    $booking_id Booking ID.
	 */
	public static function send( string $event, int $booking_id ): void {
		$site_id = get_current_blog_id();
		$data    = self::get_booking_email_data( $booking_id );

		if ( ! $data ) {
			return;
		}

		$template   = self::get_template( $event, $site_id );
		$subject    = self::replace_variables( $template['subject'], $data );
		$body_html  = self::replace_variables( $template['body_html'], $data );
		$recipients = self::get_recipients( $event, $data );

		$headers = array( 'Content-Type: text/html; charset=UTF-8' );

		foreach ( $recipients as $email ) {
			wp_mail( $email, $subject, $body_html, $headers );
		}
	}

	/**
	 * Notification event definitions for admin UI.
	 *
	 * @return array<int, array{id: string, label: string, recipients: string}>
	 */
	public static function get_events_config(): array {
		return array(
			array(
				'id'          => 'new_booking_pending',
				'label'       => __( 'New Booking (Pending)', 'bookready' ),
				'recipients'  => 'both',
			),
			array(
				'id'          => 'booking_confirmed',
				'label'       => __( 'Booking Confirmed', 'bookready' ),
				'recipients'  => 'customer',
			),
			array(
				'id'          => 'booking_cancelled',
				'label'       => __( 'Booking Cancelled', 'bookready' ),
				'recipients'  => 'both',
			),
			array(
				'id'          => 'appointment_reminder',
				'label'       => __( 'Appointment Reminder', 'bookready' ),
				'recipients'  => 'customer',
			),
			array(
				'id'          => 'booking_completed',
				'label'       => __( 'Booking Completed', 'bookready' ),
				'recipients'  => 'customer',
			),
			array(
				'id'          => 'refund_issued',
				'label'       => __( 'Refund Issued', 'bookready' ),
				'recipients'  => 'both',
			),
			array(
				'id'          => 'payment_received',
				'label'       => __( 'Payment Received', 'bookready' ),
				'recipients'  => 'both',
			),
		);
	}

	/**
	 * @return array<int, array{variable: string, description: string}>
	 */
	public static function get_variables_reference(): array {
		return array(
			array(
				'variable'    => '{customer_name}',
				'description' => __( 'Customer full name', 'bookready' ),
			),
			array(
				'variable'    => '{service_name}',
				'description' => __( 'Booked service name', 'bookready' ),
			),
			array(
				'variable'    => '{staff_name}',
				'description' => __( 'Assigned staff member', 'bookready' ),
			),
			array(
				'variable'    => '{booking_date}',
				'description' => __( 'Appointment date', 'bookready' ),
			),
			array(
				'variable'    => '{booking_time}',
				'description' => __( 'Appointment time', 'bookready' ),
			),
			array(
				'variable'    => '{booking_id}',
				'description' => __( 'Booking reference ID', 'bookready' ),
			),
			array(
				'variable'    => '{amount_paid}',
				'description' => __( 'Amount paid so far', 'bookready' ),
			),
			array(
				'variable'    => '{amount_due}',
				'description' => __( 'Remaining balance', 'bookready' ),
			),
			array(
				'variable'    => '{business_name}',
				'description' => __( 'Your business name', 'bookready' ),
			),
			array(
				'variable'    => '{cancel_link}',
				'description' => __( 'Signed cancellation URL', 'bookready' ),
			),
		);
	}

	/**
	 * @param string $event Event key.
	 */
	public static function is_valid_event( string $event ): bool {
		foreach ( self::get_events_config() as $cfg ) {
			if ( $cfg['id'] === $event ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param string $event Event key.
	 * @return array{subject: string, body_html: string, reminder_hours?: int}
	 */
	public static function get_template_for_admin( string $event ): array {
		$site_id  = get_current_blog_id();
		$template = self::get_template( $event, $site_id );

		$out = array(
			'event'      => $event,
			'subject'    => $template['subject'],
			'body_html'  => $template['body_html'],
			'recipients' => self::get_recipients_label( $event ),
		);

		if ( 'appointment_reminder' === $event ) {
			$out['reminder_hours'] = (int) BookReady_Settings::get( 'reminder_hours', 24 );
		}

		return $out;
	}

	/**
	 * @param string               $event Event key.
	 * @param array<string, mixed> $data  subject, body_html, optional reminder_hours.
	 */
	public static function save_template( string $event, array $data ): bool {
		if ( ! self::is_valid_event( $event ) ) {
			return false;
		}

		$key = 'email_template_' . sanitize_key( $event );

		BookReady_Settings::set(
			$key,
			array(
				'subject'   => sanitize_text_field( (string) ( $data['subject'] ?? '' ) ),
				'body_html' => wp_kses_post( (string) ( $data['body_html'] ?? '' ) ),
			)
		);

		if ( 'appointment_reminder' === $event && isset( $data['reminder_hours'] ) ) {
			$hours = max( 1, min( 168, (int) $data['reminder_hours'] ) );
			BookReady_Settings::set( 'reminder_hours', $hours );
		}

		return true;
	}

	/**
	 * @param string $event Event key.
	 */
	public static function get_recipients_label( string $event ): string {
		$map = array(
			'customer' => __( 'Customer', 'bookready' ),
			'admin'    => __( 'Admin', 'bookready' ),
			'both'     => __( 'Customer & Admin', 'bookready' ),
		);

		foreach ( self::get_events_config() as $cfg ) {
			if ( $cfg['id'] === $event ) {
				return $map[ $cfg['recipients'] ] ?? $cfg['recipients'];
			}
		}

		return '';
	}

	/**
	 * @param string $event   Event key.
	 * @param int    $site_id Site ID.
	 * @return array{subject: string, body_html: string}
	 */
	public static function get_template( string $event, int $site_id ): array {
		unset( $site_id );

		$key      = 'email_template_' . sanitize_key( $event );
		$stored   = BookReady_Settings::get( $key, array() );
		$defaults = self::default_templates();

		if ( is_array( $stored ) && ! empty( $stored['subject'] ) && ! empty( $stored['body_html'] ) ) {
			return array(
				'subject'    => (string) $stored['subject'],
				'body_html'  => (string) $stored['body_html'],
			);
		}

		if ( isset( $defaults[ $event ] ) ) {
			return $defaults[ $event ];
		}

		return array(
			'subject'   => sprintf( __( 'BookReady notification: %s', 'bookready' ), $event ),
			'body_html' => '<p>' . esc_html__( 'Booking notification.', 'bookready' ) . '</p>',
		);
	}

	/**
	 * @param string               $template_string Template with placeholders.
	 * @param array<string, mixed> $booking_data    Replacement data.
	 */
	public static function replace_variables( string $template_string, array $booking_data ): string {
		$replace = array(
			'{customer_name}'  => (string) ( $booking_data['customer_name'] ?? '' ),
			'{service_name}'   => (string) ( $booking_data['service_name'] ?? '' ),
			'{staff_name}'     => (string) ( $booking_data['staff_name'] ?? '' ),
			'{booking_date}'   => (string) ( $booking_data['booking_date'] ?? '' ),
			'{booking_time}'   => (string) ( $booking_data['booking_time'] ?? '' ),
			'{booking_id}'     => (string) ( $booking_data['booking_id'] ?? '' ),
			'{amount_paid}'    => (string) ( $booking_data['amount_paid'] ?? '' ),
			'{amount_due}'     => (string) ( $booking_data['amount_due'] ?? '' ),
			'{business_name}'  => (string) ( $booking_data['business_name'] ?? '' ),
			'{cancel_link}'    => (string) ( $booking_data['cancel_link'] ?? '' ),
		);

		return str_replace( array_keys( $replace ), array_values( $replace ), $template_string );
	}

	/**
	 * Generate a signed cancellation URL (token stored per booking).
	 */
	public static function get_cancel_link( int $booking_id ): string {
		$token = BookReady_Bookings::get_cancel_token( $booking_id );

		if ( '' === $token ) {
			$token = bin2hex( random_bytes( 16 ) );
			BookReady_Bookings::set_cancel_token( $booking_id, $token );
		}

		return add_query_arg(
			array(
				'bookready_cancel' => '1',
				'booking_id'       => $booking_id,
				'token'            => $token,
			),
			home_url( '/' )
		);
	}

	/**
	 * Hourly cron — send appointment reminders.
	 */
	public static function process_reminders(): void {
		global $wpdb;

		$hours = (int) BookReady_Settings::get( 'reminder_hours', 24 );

		if ( $hours < 1 ) {
			$hours = 24;
		}

		$tz       = wp_timezone();
		$now      = new DateTimeImmutable( 'now', $tz );
		$target   = $now->modify( '+' . $hours . ' hours' );
		$date     = $target->format( 'Y-m-d' );
		$hour     = (int) $target->format( 'H' );
		$table    = bra_table( 'bookings' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id FROM {$table}
				WHERE status = %s AND booking_date = %s",
				'confirmed',
				$date
			),
			ARRAY_A
		);

		foreach ( $rows ?: array() as $row ) {
			$booking_id = (int) $row['id'];
			$booking      = BookReady_Bookings::get_booking_row( $booking_id );

			if ( ! $booking ) {
				continue;
			}

			$booking_hour = (int) substr( (string) $booking['booking_time'], 0, 2 );

			if ( $booking_hour !== $hour ) {
				continue;
			}

			if ( self::reminder_already_sent( $booking_id ) ) {
				continue;
			}

			self::send( 'appointment_reminder', $booking_id );
			self::mark_reminder_sent( $booking_id );
		}
	}

	/**
	 * @return array<string, array{subject: string, body_html: string}>
	 */
	private static function default_templates(): array {
		return array(
			'new_booking_pending' => array(
				'subject'   => 'New Booking Request — {service_name} on {booking_date}',
				'body_html' => '<p>Hello {customer_name},</p><p>We received your booking request for <strong>{service_name}</strong> with {staff_name} on {booking_date} at {booking_time}.</p><p>Booking ID: {booking_id}</p><p>Status: pending confirmation.</p><p>{business_name}</p>',
			),
			'booking_confirmed' => array(
				'subject'   => 'Your Booking is Confirmed — {service_name} on {booking_date}',
				'body_html' => '<p>Hello {customer_name},</p><p>Your booking for <strong>{service_name}</strong> on {booking_date} at {booking_time} is confirmed.</p><p>Staff: {staff_name}</p><p>Amount paid: {amount_paid}</p><p>Need to cancel? <a href="{cancel_link}">Cancel booking</a></p><p>{business_name}</p>',
			),
			'booking_cancelled' => array(
				'subject'   => 'Booking Cancelled — {booking_id}',
				'body_html' => '<p>Hello {customer_name},</p><p>Booking #{booking_id} for {service_name} on {booking_date} at {booking_time} has been cancelled.</p><p>{business_name}</p>',
			),
			'appointment_reminder' => array(
				'subject'   => 'Reminder: {service_name} Tomorrow at {booking_time}',
				'body_html' => '<p>Hello {customer_name},</p><p>This is a reminder for your appointment: <strong>{service_name}</strong> with {staff_name} on {booking_date} at {booking_time}.</p><p>{business_name}</p>',
			),
			'booking_completed' => array(
				'subject'   => 'Thank You for Your Visit — {business_name}',
				'body_html' => '<p>Hello {customer_name},</p><p>Thank you for visiting {business_name}. We hope you enjoyed your {service_name} appointment.</p><p>{business_name}</p>',
			),
			'refund_issued' => array(
				'subject'   => 'Refund Processed for Booking {booking_id}',
				'body_html' => '<p>Hello {customer_name},</p><p>A refund has been processed for booking #{booking_id} ({service_name}). Amount refunded: {amount_paid}.</p><p>{business_name}</p>',
			),
			'payment_received' => array(
				'subject'   => 'Payment Confirmed — {service_name} Booking {booking_id}',
				'body_html' => '<p>Hello {customer_name},</p><p>Payment received for booking #{booking_id}: <strong>{service_name}</strong> on {booking_date} at {booking_time}.</p><p>Amount paid: {amount_paid}</p><p>Amount due: {amount_due}</p><p>{business_name}</p>',
			),
		);
	}

	/**
	 * @param string               $event Event key.
	 * @param array<string, mixed> $data  Booking email data.
	 * @return string[]
	 */
	private static function get_recipients( string $event, array $data ): array {
		$customer = ! empty( $data['customer_email'] ) && is_email( $data['customer_email'] )
			? (string) $data['customer_email']
			: '';

		$admin = (string) BookReady_Settings::get( 'notification_email', get_option( 'admin_email' ) );

		if ( ! is_email( $admin ) ) {
			$admin = (string) get_option( 'admin_email' );
		}

		$send_customer = in_array(
			$event,
			array(
				'new_booking_pending',
				'booking_confirmed',
				'booking_cancelled',
				'appointment_reminder',
				'booking_completed',
				'refund_issued',
				'payment_received',
			),
			true
		);

		$send_admin = in_array(
			$event,
			array(
				'new_booking_pending',
				'booking_cancelled',
				'refund_issued',
				'payment_received',
			),
			true
		);

		// Customer-only events.
		if ( in_array( $event, array( 'booking_confirmed', 'appointment_reminder', 'booking_completed' ), true ) ) {
			$send_admin = false;
		}

		$emails = array();

		if ( $send_customer && $customer ) {
			$emails[] = $customer;
		}

		if ( $send_admin && $admin ) {
			$emails[] = $admin;
		}

		return array_unique( $emails );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private static function get_booking_email_data( int $booking_id ): ?array {
		global $wpdb;

		$booking = BookReady_Bookings::get_booking_row( $booking_id );

		if ( ! $booking ) {
			return null;
		}

		$service = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT name FROM ' . bra_table( 'services' ) . ' WHERE id = %d',
				(int) $booking['service_id']
			),
			ARRAY_A
		);

		$staff = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT full_name FROM ' . bra_table( 'staff' ) . ' WHERE id = %d',
				(int) $booking['staff_id']
			),
			ARRAY_A
		);

		$amount_total = (float) $booking['amount_total'];
		$amount_paid  = (float) $booking['amount_paid'];
		$amount_due   = max( 0, round( $amount_total - $amount_paid, 2 ) );

		return array(
			'booking_id'      => (int) $booking['id'],
			'customer_name'   => $booking['customer_name'],
			'customer_email'  => $booking['customer_email'],
			'service_name'    => $service['name'] ?? '',
			'staff_name'      => $staff['full_name'] ?? '',
			'booking_date'    => $booking['booking_date'],
			'booking_time'    => substr( (string) $booking['booking_time'], 0, 5 ),
			'amount_paid'     => number_format( $amount_paid, 2 ),
			'amount_due'      => number_format( $amount_due, 2 ),
			'business_name'   => (string) BookReady_Settings::get( 'business_name', get_bloginfo( 'name' ) ),
			'cancel_link'     => self::get_cancel_link( $booking_id ),
		);
	}

	private static function reminder_already_sent( int $booking_id ): bool {
		return (bool) BookReady_Settings::get( 'reminder_sent_' . $booking_id, false );
	}

	private static function mark_reminder_sent( int $booking_id ): void {
		BookReady_Settings::set( 'reminder_sent_' . $booking_id, '1' );
	}
}
