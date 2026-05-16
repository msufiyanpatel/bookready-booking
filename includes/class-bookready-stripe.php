<?php
/**
 * Stripe integration using the official Stripe PHP SDK.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site-scoped Stripe payments, Connect OAuth, and webhooks.
 */
class BookReady_Stripe {

	private const OPTION_PREFIX = 'br_';

	private int $site_id;

	/**
	 * @param int $site_id WordPress blog / site ID.
	 */
	public function __construct( int $site_id ) {
		$this->site_id = $site_id;
		self::load_autoloader();

		$settings = self::get_settings( $site_id );

		if ( '' === $settings['secret_key'] ) {
			throw new RuntimeException( __( 'Stripe secret key is not configured for this site.', 'bookready' ) );
		}

		\Stripe\Stripe::setApiKey( $settings['secret_key'] );
	}

	/**
	 * Load Composer autoloader for stripe/stripe-php.
	 */
	public static function load_autoloader(): void {
		static $loaded = false;

		if ( $loaded ) {
			return;
		}

		$autoload = BRA_PLUGIN_DIR . 'vendor/autoload.php';

		if ( ! file_exists( $autoload ) ) {
			throw new RuntimeException(
				__( 'Stripe SDK not installed. Run: composer install --no-dev in the plugin directory.', 'bookready' )
			);
		}

		require_once $autoload;
		$loaded = true;
	}

	/**
	 * Build wp_options key for a site-scoped Stripe setting.
	 */
	public static function option_key( int $site_id, string $suffix ): string {
		return self::OPTION_PREFIX . $site_id . '_stripe_' . $suffix;
	}

	/**
	 * Settings safe for admin display (no secret key).
	 *
	 * @return array{mode: string, publishable_key: string, connected_account_id: string, currency: string, webhook_configured: bool}
	 */
	public static function get_public_settings( int $site_id ): array {
		return self::get_admin_stripe_settings( $site_id );
	}

	/**
	 * Stripe settings for the admin Payments UI (no secret keys returned).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_admin_stripe_settings( int $site_id ): array {
		$settings   = self::get_settings( $site_id );
		$client_id  = self::get_connect_client_id( $site_id );
		$has_secret = '' !== $settings['secret_key'];

		return array(
			'mode'                         => $settings['mode'],
			'publishable_key'              => $settings['publishable_key'],
			'connected_account_id'         => $settings['connected_account_id'],
			'connected'                    => '' !== $settings['connected_account_id'],
			'currency'                     => $settings['currency'],
			'webhook_configured'           => '' !== $settings['webhook_secret'],
			'secret_key_configured'        => $has_secret,
			'connect_available'            => '' !== $client_id,
			'connect_client_id_configured' => '' !== $client_id,
			'connect_client_id_locked'     => self::is_connect_client_id_locked( $site_id ),
			'connect_client_id'            => self::is_connect_client_id_locked( $site_id ) ? '' : $client_id,
		);
	}

	/**
	 * Resolve Stripe Connect application client ID (ca_…).
	 */
	public static function get_connect_client_id( int $site_id ): string {
		if ( defined( 'BOOKREADY_STRIPE_CONNECT_CLIENT_ID' ) && BOOKREADY_STRIPE_CONNECT_CLIENT_ID ) {
			return sanitize_text_field( (string) BOOKREADY_STRIPE_CONNECT_CLIENT_ID );
		}

		if ( is_multisite() ) {
			$network_id = (string) get_site_option( 'bookready_stripe_connect_client_id', '' );

			if ( '' !== $network_id ) {
				return sanitize_text_field( $network_id );
			}
		}

		return (string) get_option( self::option_key( $site_id, 'connect_client_id' ), '' );
	}

	/**
	 * Whether the Connect client ID is set via wp-config or network option (not editable per site).
	 */
	public static function is_connect_client_id_locked( int $site_id ): bool {
		unset( $site_id );

		if ( defined( 'BOOKREADY_STRIPE_CONNECT_CLIENT_ID' ) && BOOKREADY_STRIPE_CONNECT_CLIENT_ID ) {
			return true;
		}

		if ( is_multisite() && '' !== (string) get_site_option( 'bookready_stripe_connect_client_id', '' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Load Stripe settings for a site (includes secret key — never expose via REST/JS).
	 *
	 * @return array{mode: string, publishable_key: string, secret_key: string, connected_account_id: string, webhook_secret: string, currency: string, connect_client_id: string}
	 */
	public static function get_settings( int $site_id ): array {
		return array(
			'mode'                 => (string) get_option( self::option_key( $site_id, 'mode' ), 'test' ),
			'publishable_key'      => (string) get_option( self::option_key( $site_id, 'pk' ), '' ),
			'secret_key'           => (string) get_option( self::option_key( $site_id, 'sk' ), '' ),
			'connected_account_id' => (string) get_option( self::option_key( $site_id, 'account_id' ), '' ),
			'webhook_secret'       => (string) get_option( self::option_key( $site_id, 'webhook_secret' ), '' ),
			'currency'             => (string) get_option( self::option_key( $site_id, 'currency' ), 'usd' ),
			'connect_client_id'    => (string) get_option( self::option_key( $site_id, 'connect_client_id' ), '' ),
		);
	}

	/**
	 * Persist Stripe settings to wp_options (autoload = false).
	 *
	 * @param int                  $site_id Site ID.
	 * @param array<string, mixed> $data    Settings payload.
	 */
	public static function save_settings( int $site_id, array $data ): bool {
		if ( array_key_exists( 'connect_client_id', $data ) && self::is_connect_client_id_locked( $site_id ) ) {
			unset( $data['connect_client_id'] );
		}

		$map = array(
			'mode'                 => 'mode',
			'publishable_key'      => 'pk',
			'secret_key'           => 'sk',
			'connected_account_id' => 'account_id',
			'webhook_secret'       => 'webhook_secret',
			'currency'             => 'currency',
			'connect_client_id'    => 'connect_client_id',
		);

		$saved = true;

		foreach ( $map as $field => $suffix ) {
			if ( ! array_key_exists( $field, $data ) ) {
				continue;
			}

			$value = $data[ $field ];

			if ( 'mode' === $field ) {
				$value = in_array( $value, array( 'test', 'live' ), true ) ? $value : 'test';
			} elseif ( in_array( $field, array( 'publishable_key', 'secret_key', 'connected_account_id', 'webhook_secret', 'currency', 'connect_client_id' ), true ) ) {
				$value = sanitize_text_field( (string) $value );
			}

			$option_key = self::option_key( $site_id, $suffix );
			$current    = get_option( $option_key, null );

			if ( $current === $value ) {
				continue;
			}

			if ( false === update_option( $option_key, $value, false ) ) {
				$saved = false;
			}
		}

		return $saved;
	}

	/**
	 * Stripe request options (Connect account header when connected).
	 *
	 * @return array<string, string>
	 */
	private function request_options(): array {
		$account_id = self::get_settings( $this->site_id )['connected_account_id'];

		if ( '' !== $account_id ) {
			return array( 'stripe_account' => $account_id );
		}

		return array();
	}

	/**
	 * Create a PaymentIntent for the full charge.
	 *
	 * @param int                  $amount_cents Amount in cents.
	 * @param string               $currency     ISO currency.
	 * @param int                  $booking_id   Booking ID.
	 * @param array<string, mixed> $metadata     Extra metadata.
	 * @return array{client_secret: string, payment_intent_id: string}|WP_Error
	 */
	public function create_payment_intent( int $amount_cents, string $currency, int $booking_id, array $metadata = array() ) {
		try {
			$meta = array_merge(
				array(
					'booking_id' => (string) $booking_id,
					'blog_id'    => (string) $this->site_id,
				),
				array_map( 'strval', $metadata )
			);

			$intent = \Stripe\PaymentIntent::create(
				array(
					'amount'   => $amount_cents,
					'currency' => strtolower( $currency ),
					'metadata' => $meta,
					'automatic_payment_methods' => array( 'enabled' => true ),
				),
				$this->request_options()
			);

			return array(
				'client_secret'     => (string) $intent->client_secret,
				'payment_intent_id' => (string) $intent->id,
			);
		} catch ( \Stripe\Exception\ApiErrorException $e ) {
			return new WP_Error( 'stripe_error', $e->getMessage() );
		} catch ( Exception $e ) {
			return new WP_Error( 'stripe_error', $e->getMessage() );
		}
	}

	/**
	 * Create a PaymentIntent for a deposit (metadata stores total and remaining).
	 *
	 * @return array{client_secret: string, payment_intent_id: string}|WP_Error
	 */
	public function create_deposit_payment_intent( int $deposit_amount_cents, int $total_amount_cents, string $currency, int $booking_id ) {
		$remaining = max( 0, $total_amount_cents - $deposit_amount_cents );

		return $this->create_payment_intent(
			$deposit_amount_cents,
			$currency,
			$booking_id,
			array(
				'payment_type'    => 'deposit',
				'total_cents'     => (string) $total_amount_cents,
				'remaining_cents' => (string) $remaining,
			)
		);
	}

	/**
	 * Refund a PaymentIntent charge (full or partial).
	 *
	 * @param string   $stripe_intent_id PaymentIntent ID.
	 * @param int|null $amount_cents     Refund amount in cents; null = full refund.
	 */
	public function refund_payment( string $stripe_intent_id, ?int $amount_cents = null ): bool {
		try {
			$intent = \Stripe\PaymentIntent::retrieve( $stripe_intent_id, array(), $this->request_options() );

			$charge_id = is_string( $intent->latest_charge )
				? $intent->latest_charge
				: ( $intent->latest_charge->id ?? '' );

			if ( '' === $charge_id ) {
				return false;
			}

			$params = array( 'charge' => $charge_id );

			if ( null !== $amount_cents ) {
				$params['amount'] = $amount_cents;
			}

			\Stripe\Refund::create( $params, $this->request_options() );

			return true;
		} catch ( Exception $e ) {
			error_log( 'BookReady Stripe refund failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log

			return false;
		}
	}

	/**
	 * Process incoming Stripe webhook (signature verified).
	 *
	 * @param string $payload            Raw request body.
	 * @param string $signature_header   Stripe-Signature header value.
	 */
	public function handle_webhook( string $payload, string $signature_header ): void {
		$webhook_secret = self::get_settings( $this->site_id )['webhook_secret'];

		if ( '' === $webhook_secret ) {
			status_header( 400 );
			exit;
		}

		try {
			$event = \Stripe\Webhook::constructEvent( $payload, $signature_header, $webhook_secret );
		} catch ( Exception $e ) {
			status_header( 400 );
			exit;
		}

		switch ( $event->type ) {
			case 'payment_intent.succeeded':
				$this->on_payment_intent_succeeded( $event->data->object );
				break;

			case 'payment_intent.payment_failed':
				$this->on_payment_intent_failed( $event->data->object );
				break;
		}

		status_header( 200 );
		exit;
	}

	/**
	 * Build Stripe Connect OAuth authorization URL.
	 */
	public function get_connect_authorization_url( string $redirect_uri, string $state ): string {
		return self::build_connect_authorization_url( $this->site_id, $redirect_uri, $state );
	}

	/**
	 * Build Connect OAuth URL without requiring a configured secret key.
	 */
	public static function build_connect_authorization_url( int $site_id, string $redirect_uri, string $state ): string {
		$client_id = self::get_connect_client_id( $site_id );

		if ( '' === $client_id ) {
			throw new RuntimeException( __( 'Stripe Connect client ID is not configured.', 'bookready' ) );
		}

		return add_query_arg(
			array(
				'response_type' => 'code',
				'client_id'     => $client_id,
				'scope'         => 'read_write',
				'redirect_uri'  => $redirect_uri,
				'state'         => $state,
			),
			'https://connect.stripe.com/oauth/authorize'
		);
	}

	/**
	 * Exchange OAuth code for connected account ID and store it.
	 */
	public function complete_connect_oauth( string $code ): string|WP_Error {
		$settings = self::get_settings( $this->site_id );

		if ( '' === $settings['secret_key'] ) {
			return new WP_Error( 'stripe_not_configured', __( 'Stripe secret key is not configured.', 'bookready' ) );
		}

		$response = wp_remote_post(
			'https://connect.stripe.com/oauth/token',
			array(
				'body' => array(
					'client_secret' => $settings['secret_key'],
					'code'          => $code,
					'grant_type'    => 'authorization_code',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['stripe_user_id'] ) ) {
			$message = is_array( $body ) && isset( $body['error_description'] )
				? (string) $body['error_description']
				: __( 'Could not connect Stripe account.', 'bookready' );

			return new WP_Error( 'stripe_connect_failed', $message );
		}

		$account_id = sanitize_text_field( (string) $body['stripe_user_id'] );
		update_option( self::option_key( $this->site_id, 'account_id' ), $account_id, false );

		return $account_id;
	}

	/**
	 * @param object $intent Stripe PaymentIntent object.
	 */
	private function on_payment_intent_succeeded( object $intent ): void {
		global $wpdb;

		$booking_id = isset( $intent->metadata->booking_id ) ? (int) $intent->metadata->booking_id : 0;
		$blog_id    = isset( $intent->metadata->blog_id ) ? (int) $intent->metadata->blog_id : $this->site_id;

		if ( ! $booking_id ) {
			return;
		}

		$switched = false;

		if ( is_multisite() && get_current_blog_id() !== $blog_id ) {
			switch_to_blog( $blog_id );
			$switched = true;
		}

		$booking     = BookReady_Bookings::get_booking_row( $booking_id );
		$old_status  = $booking ? (string) $booking['status'] : 'pending';
		$table       = bra_table( 'bookings' );

		$wpdb->update(
			$table,
			array(
				'status'           => 'confirmed',
				'stripe_intent_id' => (string) $intent->id,
				'amount_paid'      => isset( $intent->amount_received )
					? (float) ( (int) $intent->amount_received / 100 )
					: 0,
			),
			array( 'id' => $booking_id ),
			array( '%s', '%s', '%f' ),
			array( '%d' )
		);

		$booking = BookReady_Bookings::get_booking_row( $booking_id );

		if ( $booking ) {
			BookReady_Slots::bust_cache( (int) $booking['staff_id'], (string) $booking['booking_date'] );

			/** @param int $booking_id Booking ID. */
			do_action( 'bookready_payment_received', $booking_id );

			if ( $old_status !== 'confirmed' ) {
				/**
				 * Fires when a booking status changes.
				 *
				 * @param int    $booking_id Booking ID.
				 * @param string $old_status Previous status.
				 * @param string $new_status New status.
				 */
				do_action( 'bookready_booking_status_changed', $booking_id, $old_status, 'confirmed' );
			}
		}

		if ( $switched ) {
			restore_current_blog();
		}
	}

	/**
	 * @param object $intent Stripe PaymentIntent object.
	 */
	private function on_payment_intent_failed( object $intent ): void {
		global $wpdb;

		$booking_id = isset( $intent->metadata->booking_id ) ? (int) $intent->metadata->booking_id : 0;

		if ( ! $booking_id ) {
			return;
		}

		$table = bra_table( 'bookings' );
		$wpdb->update(
			$table,
			array( 'status' => 'pending' ),
			array( 'id' => $booking_id ),
			array( '%s' ),
			array( '%d' )
		);

		$message = isset( $intent->last_payment_error->message )
			? (string) $intent->last_payment_error->message
			: 'Payment failed';

		error_log( sprintf( 'BookReady booking #%d payment failed: %s', $booking_id, $message ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
	}
}
