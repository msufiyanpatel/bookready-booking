<?php
/**
 * REST API controller for BookReady.
 *
 * @package BookReady
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and handles bookready/v1 REST routes.
 */
class BookReady_REST_API {

	private const NAMESPACE = 'bookready/v1';

	/**
	 * Hook REST route registration.
	 */
	public function init(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all REST routes.
	 */
	public function register_routes(): void {
		// Services.
		register_rest_route(
			self::NAMESPACE,
			'/services',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_services' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_service' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/services/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_service' ),
					'permission_callback' => '__return_true',
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_service' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_service' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/services/(?P<id>\d+)/staff',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_service_staff' ),
					'permission_callback' => '__return_true',
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'assign_service_staff' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		// Staff.
		register_rest_route(
			self::NAMESPACE,
			'/staff',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_staff' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_staff' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/staff/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_staff' ),
					'permission_callback' => '__return_true',
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_staff' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_staff' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/staff/(?P<id>\d+)/services',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'assign_staff_services' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				'args'                => $this->id_arg(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/staff/(?P<id>\d+)/availability',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_staff_availability' ),
					'permission_callback' => '__return_true',
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'set_staff_availability' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/staff/(?P<id>\d+)/blocked-dates',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_staff_blocked_dates' ),
					'permission_callback' => '__return_true',
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'add_staff_blocked_date' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/staff/(?P<id>\d+)/blocked-dates/(?P<block_id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( $this, 'delete_staff_blocked_date' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				'args'                => array_merge(
					$this->id_arg(),
					array(
						'block_id' => array(
							'required'          => true,
							'validate_callback' => static fn( $value ): bool => is_numeric( $value ) && (int) $value > 0,
						),
					)
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_site_settings' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_site_settings' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/notifications',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_notification_templates' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/notification/(?P<event>[a-z0-9_]+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_notification_template' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'save_notification_template' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);

		// Dashboard.
		register_rest_route(
			self::NAMESPACE,
			'/dashboard/stats',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_dashboard_stats' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/public/config',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_public_config' ),
				'permission_callback' => '__return_true',
			)
		);

		// Availability slots.
		register_rest_route(
			self::NAMESPACE,
			'/availability',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_availability_slots' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'service_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'staff_id'   => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'date'       => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		// Bookings.
		register_rest_route(
			self::NAMESPACE,
			'/bookings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_bookings' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_booking' ),
					'permission_callback' => array( $this, 'check_public_rest_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_booking' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				'args'                => $this->id_arg(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings/(?P<id>\d+)/status',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => array( $this, 'update_booking_status' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				'args'                => $this->id_arg(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings/(?P<id>\d+)/cancel',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'cancel_booking' ),
				'permission_callback' => array( $this, 'check_public_rest_permission' ),
				'args'                => $this->id_arg(),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/bookings/(?P<id>\d+)/refund',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'refund_booking' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				'args'                => $this->id_arg(),
			)
		);

		// Coupons.
		register_rest_route(
			self::NAMESPACE,
			'/coupons',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_coupons' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_coupon' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/coupons/validate',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'validate_coupon' ),
				'permission_callback' => array( $this, 'check_public_rest_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/coupons/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_coupon' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_coupon' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
					'args'                => $this->id_arg(),
				),
			)
		);

		// Stripe.
		register_rest_route(
			self::NAMESPACE,
			'/stripe/webhook',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'stripe_webhook' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/stripe/connect',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'stripe_connect' ),
				'permission_callback' => array( $this, 'check_admin_rest_permission' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/stripe/callback',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'stripe_callback' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/stripe/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_stripe_settings' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_stripe_settings' ),
					'permission_callback' => array( $this, 'check_admin_rest_permission' ),
				),
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function id_arg(): array {
		return array(
			'id' => array(
				'required'          => true,
				'validate_callback' => static fn( $value ): bool => is_numeric( $value ) && (int) $value > 0,
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * Admin REST: valid nonce and bookready_admin capability (both required).
	 *
	 * @return true|WP_Error
	 */
	public function check_admin_rest_permission( WP_REST_Request $request ) {
		return BookReady_Security::check_admin_rest_permission( $request );
	}

	/**
	 * Public shortcode REST writes: valid REST nonce only.
	 *
	 * @return true|WP_Error
	 */
	public function check_public_rest_permission( WP_REST_Request $request ) {
		return BookReady_Security::check_public_rest_permission( $request );
	}

	/**
	 * Reject admin handlers when permission check fails.
	 *
	 * @return true|WP_REST_Response
	 */
	private function guard_admin( WP_REST_Request $request ) {
		$allowed = $this->check_admin_rest_permission( $request );

		if ( true === $allowed ) {
			return true;
		}

		if ( is_wp_error( $allowed ) ) {
			return $this->error_response( $allowed->get_error_message(), 403 );
		}

		return $this->error_response( __( 'Forbidden.', 'bookready' ), 403 );
	}

	/**
	 * @param mixed $data   Response data.
	 * @param int   $status HTTP status.
	 */
	private function success_response( $data, int $status = 200 ): WP_REST_Response {
		$response = array( 'success' => true, 'data' => $data );

		return new WP_REST_Response( $response, $status );
	}

	/**
	 * @param string     $message Error message.
	 * @param int        $status  HTTP status.
	 * @param mixed|null $data    Optional error data.
	 */
	private function error_response( string $message, int $status = 400, $data = null ): WP_REST_Response {
		$response = array(
			'success' => false,
			'message' => $message,
		);

		if ( null !== $data ) {
			$response['data'] = $data;
		}

		return new WP_REST_Response( $response, $status );
	}

	// -------------------------------------------------------------------------
	// Services
	// -------------------------------------------------------------------------

	/**
	 * GET /services — list active services.
	 */
	public function list_services( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table  = bra_table( 'services' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );

		if ( 'all' === $status && current_user_can( 'bookready_admin' ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				"SELECT * FROM {$table} ORDER BY name ASC",
				ARRAY_A
			);
		} else {
			$category = sanitize_text_field( (string) $request->get_param( 'category' ) );

			if ( '' !== $category ) {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$table} WHERE status = %s AND category = %s ORDER BY name ASC",
						'active',
						$category
					),
					ARRAY_A
				);
			} else {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT * FROM {$table} WHERE status = %s ORDER BY name ASC",
						'active'
					),
					ARRAY_A
				);
			}
		}

		$items = array_map( array( $this, 'format_service' ), $rows ?: array() );

		if ( current_user_can( 'bookready_admin' ) && $request->get_param( 'with_staff' ) ) {
			foreach ( $items as $index => $item ) {
				$items[ $index ]['assigned_staff'] = $this->get_service_staff_ids( (int) $item['id'] );
			}
		}

		return $this->success_response( $items );
	}

	/**
	 * GET /services/{id}
	 */
	public function get_service( WP_REST_Request $request ): WP_REST_Response {
		$service = $this->get_service_row( (int) $request['id'] );

		if ( ! $service ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		return $this->success_response( $this->format_service( $service ) );
	}

	/**
	 * POST /services
	 */
	public function create_service( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$data = $this->sanitize_service_input( $request );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		$table = bra_table( 'services' );
		$inserted = $wpdb->insert( $table, $data );

		if ( false === $inserted ) {
			return $this->error_response( __( 'Could not create service.', 'bookready' ), 500 );
		}

		$service = $this->get_service_row( (int) $wpdb->insert_id );

		return $this->success_response( $this->format_service( $service ), 201 );
	}

	/**
	 * PUT /services/{id}
	 */
	public function update_service( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];

		if ( ! $this->get_service_row( $id ) ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		$data = $this->sanitize_service_input( $request, false );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		if ( empty( $data ) ) {
			return $this->error_response( __( 'No valid fields to update.', 'bookready' ), 400 );
		}

		$table = bra_table( 'services' );
		$updated = $wpdb->update( $table, $data, array( 'id' => $id ) );

		if ( false === $updated ) {
			return $this->error_response( __( 'Could not update service.', 'bookready' ), 500 );
		}

		$service = $this->get_service_row( $id );

		return $this->success_response( $this->format_service( $service ) );
	}

	/**
	 * DELETE /services/{id} — soft delete.
	 */
	public function delete_service( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];

		if ( ! $this->get_service_row( $id ) ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		$table = bra_table( 'services' );
		$updated = $wpdb->update(
			$table,
			array( 'status' => 'inactive' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return $this->error_response( __( 'Could not delete service.', 'bookready' ), 500 );
		}

		return $this->success_response(
			array(
				'id'     => $id,
				'status' => 'inactive',
			)
		);
	}

	/**
	 * GET /services/{id}/staff
	 */
	public function get_service_staff( WP_REST_Request $request ): WP_REST_Response {
		$service_id = (int) $request['id'];

		if ( ! $this->get_service_row( $service_id ) ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		return $this->success_response( $this->get_service_staff_list( $service_id ) );
	}

	/**
	 * POST /services/{id}/staff — replace staff assigned to a service.
	 */
	public function assign_service_staff( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$service_id = (int) $request['id'];

		if ( ! $this->get_service_row( $service_id ) ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		if ( ! isset( $params['staff_ids'] ) || ! is_array( $params['staff_ids'] ) ) {
			return $this->error_response( __( 'staff_ids array is required.', 'bookready' ), 400 );
		}

		$staff_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $params['staff_ids'] )
				)
			)
		);

		foreach ( $staff_ids as $staff_id ) {
			if ( ! $this->get_staff_row( $staff_id ) ) {
				return $this->error_response(
					sprintf(
						/* translators: %d: staff ID */
						__( 'Staff member %d not found.', 'bookready' ),
						$staff_id
					),
					404
				);
			}
		}

		$link_table = bra_table( 'staff_services' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->delete( $link_table, array( 'service_id' => $service_id ), array( '%d' ) );

		foreach ( $staff_ids as $staff_id ) {
			$wpdb->insert(
				$link_table,
				array(
					'staff_id'   => $staff_id,
					'service_id' => $service_id,
				),
				array( '%d', '%d' )
			);
		}

		return $this->success_response(
			array(
				'service_id' => $service_id,
				'staff_ids'  => $staff_ids,
				'staff'      => $this->get_service_staff_list( $service_id, false ),
			)
		);
	}

	// -------------------------------------------------------------------------
	// Staff
	// -------------------------------------------------------------------------

	/**
	 * GET /staff — list active staff.
	 */
	public function list_staff( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table  = bra_table( 'staff' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );

		if ( 'all' === $status && current_user_can( 'bookready_admin' ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				"SELECT * FROM {$table} ORDER BY full_name ASC",
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY full_name ASC",
					'active'
				),
				ARRAY_A
			);
		}

		$items = array_map( array( $this, 'format_staff' ), $rows ?: array() );

		if ( current_user_can( 'bookready_admin' ) && $request->get_param( 'with_services' ) ) {
			foreach ( $items as $index => $item ) {
				$items[ $index ]['services'] = $this->get_staff_services( (int) $item['id'] );
			}
		}

		return $this->success_response( $items );
	}

	/**
	 * GET /staff/{id} — staff with services and availability.
	 */
	public function get_staff( WP_REST_Request $request ): WP_REST_Response {
		$staff_id = (int) $request['id'];
		$staff    = $this->get_staff_row( $staff_id );

		if ( ! $staff ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$formatted = $this->format_staff( $staff );
		$formatted['services']     = $this->get_staff_services( $staff_id );
		$formatted['availability'] = $this->get_availability_rows( $staff_id );

		return $this->success_response( $formatted );
	}

	/**
	 * POST /staff
	 */
	public function create_staff( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$data = $this->sanitize_staff_input( $request );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		$table = bra_table( 'staff' );
		$inserted = $wpdb->insert( $table, $data );

		if ( false === $inserted ) {
			return $this->error_response( __( 'Could not create staff member.', 'bookready' ), 500 );
		}

		$staff = $this->get_staff_row( (int) $wpdb->insert_id );

		return $this->success_response( $this->format_staff( $staff ), 201 );
	}

	/**
	 * PUT /staff/{id}
	 */
	public function update_staff( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];

		if ( ! $this->get_staff_row( $id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$data = $this->sanitize_staff_input( $request, false );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		if ( empty( $data ) ) {
			return $this->error_response( __( 'No valid fields to update.', 'bookready' ), 400 );
		}

		$table = bra_table( 'staff' );
		$updated = $wpdb->update( $table, $data, array( 'id' => $id ) );

		if ( false === $updated ) {
			return $this->error_response( __( 'Could not update staff member.', 'bookready' ), 500 );
		}

		$staff = $this->get_staff_row( $id );

		return $this->success_response( $this->format_staff( $staff ) );
	}

	/**
	 * DELETE /staff/{id} — soft delete.
	 */
	public function delete_staff( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];

		if ( ! $this->get_staff_row( $id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$table = bra_table( 'staff' );
		$updated = $wpdb->update(
			$table,
			array( 'status' => 'inactive' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return $this->error_response( __( 'Could not delete staff member.', 'bookready' ), 500 );
		}

		return $this->success_response(
			array(
				'id'     => $id,
				'status' => 'inactive',
			)
		);
	}

	/**
	 * POST /staff/{id}/services
	 */
	public function assign_staff_services( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$staff_id = (int) $request['id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		if ( ! isset( $params['service_ids'] ) || ! is_array( $params['service_ids'] ) ) {
			return $this->error_response( __( 'service_ids array is required.', 'bookready' ), 400 );
		}

		$service_ids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $params['service_ids'] )
				)
			)
		);

		foreach ( $service_ids as $service_id ) {
			if ( ! $this->get_service_row( $service_id ) ) {
				return $this->error_response(
					sprintf(
						/* translators: %d: service ID */
						__( 'Service %d not found.', 'bookready' ),
						$service_id
					),
					404
				);
			}
		}

		$link_table = bra_table( 'staff_services' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->delete( $link_table, array( 'staff_id' => $staff_id ), array( '%d' ) );

		foreach ( $service_ids as $service_id ) {
			$wpdb->insert(
				$link_table,
				array(
					'staff_id'   => $staff_id,
					'service_id' => $service_id,
				),
				array( '%d', '%d' )
			);
		}

		return $this->success_response(
			array(
				'staff_id'    => $staff_id,
				'service_ids' => $service_ids,
				'services'    => $this->get_staff_services( $staff_id ),
			)
		);
	}

	// -------------------------------------------------------------------------
	// Availability & blocked dates
	// -------------------------------------------------------------------------

	/**
	 * GET /staff/{id}/availability
	 */
	public function get_staff_availability( WP_REST_Request $request ): WP_REST_Response {
		$staff_id = (int) $request['id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		return $this->success_response( $this->get_availability_rows( $staff_id ) );
	}

	/**
	 * POST /staff/{id}/availability — replace weekly schedule.
	 */
	public function set_staff_availability( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$staff_id = (int) $request['id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$schedule = $params['schedule'] ?? $params['availability'] ?? null;

		if ( ! is_array( $schedule ) ) {
			return $this->error_response( __( 'schedule array is required.', 'bookready' ), 400 );
		}

		$table = bra_table( 'availability' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->delete( $table, array( 'staff_id' => $staff_id ), array( '%d' ) );

		$inserted = array();

		foreach ( $schedule as $slot ) {
			if ( ! is_array( $slot ) ) {
				continue;
			}

			$sanitized = $this->sanitize_availability_slot( $slot );

			if ( is_wp_error( $sanitized ) ) {
				return $this->error_response( $sanitized->get_error_message(), 400 );
			}

			$sanitized['staff_id'] = $staff_id;
			$wpdb->insert( $table, $sanitized );
			$inserted[] = $this->format_availability(
				array_merge( $sanitized, array( 'id' => (int) $wpdb->insert_id ) )
			);
		}

		BookReady_Slots::bust_cache( $staff_id );

		return $this->success_response( $inserted );
	}

	/**
	 * GET /staff/{id}/blocked-dates
	 */
	public function get_staff_blocked_dates( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$staff_id = (int) $request['id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$table = bra_table( 'blocked_dates' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE staff_id = %d ORDER BY date_from ASC",
				$staff_id
			),
			ARRAY_A
		);

		$items = array_map( array( $this, 'format_blocked_date' ), $rows ?: array() );

		return $this->success_response( $items );
	}

	/**
	 * POST /staff/{id}/blocked-dates
	 */
	public function add_staff_blocked_date( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$staff_id = (int) $request['id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$data = $this->sanitize_blocked_date_input( $params );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		$data['staff_id'] = $staff_id;
		$table            = bra_table( 'blocked_dates' );
		$inserted         = $wpdb->insert( $table, $data );

		if ( false === $inserted ) {
			return $this->error_response( __( 'Could not add blocked date.', 'bookready' ), 500 );
		}

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT * FROM ' . bra_table( 'blocked_dates' ) . ' WHERE id = %d',
				(int) $wpdb->insert_id
			),
			ARRAY_A
		);

		BookReady_Slots::bust_cache( $staff_id );

		return $this->success_response( $this->format_blocked_date( $row ), 201 );
	}

	/**
	 * DELETE /staff/{id}/blocked-dates/{block_id}
	 */
	public function delete_staff_blocked_date( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$staff_id = (int) $request['id'];
		$block_id = (int) $request['block_id'];

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		$table = bra_table( 'blocked_dates' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d AND staff_id = %d",
				$block_id,
				$staff_id
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return $this->error_response( __( 'Blocked date not found.', 'bookready' ), 404 );
		}

		$deleted = $wpdb->delete(
			$table,
			array(
				'id'       => $block_id,
				'staff_id' => $staff_id,
			),
			array( '%d', '%d' )
		);

		if ( false === $deleted ) {
			return $this->error_response( __( 'Could not delete blocked date.', 'bookready' ), 500 );
		}

		BookReady_Slots::bust_cache( $staff_id );

		return $this->success_response(
			array(
				'id'       => $block_id,
				'staff_id' => $staff_id,
				'deleted'  => true,
			)
		);
	}

	/**
	 * GET /settings — admin site settings for the SPA.
	 */
	public function get_site_settings( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		$site_id       = get_current_blog_id();
		$payment_modes = BookReady_Settings::get( 'payment_modes', array( 'online', 'offline' ) );

		if ( ! is_array( $payment_modes ) ) {
			$payment_modes = array( 'online', 'offline' );
		}

		$payment_modes = array_values(
			array_filter(
				array_map( 'sanitize_text_field', $payment_modes )
			)
		);

		$stripe = BookReady_Stripe::get_public_settings( $site_id );
		$full   = BookReady_Stripe::get_settings( $site_id );

		$business_email = (string) BookReady_Settings::get( 'business_email', '' );
		if ( '' === $business_email ) {
			$business_email = (string) BookReady_Settings::get( 'notification_email', get_option( 'admin_email' ) );
		}

		return $this->success_response(
			array(
				'payment_modes'              => $payment_modes,
				'deposit_enabled'            => in_array( 'deposit', $payment_modes, true ),
				'deposit_pct'                => (float) BookReady_Settings::get( 'deposit_pct', 50 ),
				'currency'                   => strtoupper( (string) ( $full['currency'] ?: 'USD' ) ),
				'business_name'              => (string) BookReady_Settings::get( 'business_name', get_bloginfo( 'name' ) ),
				'business_email'             => $business_email,
				'phone'                      => (string) BookReady_Settings::get( 'phone', '' ),
				'address'                    => (string) BookReady_Settings::get( 'address', '' ),
				'timezone'                   => (string) BookReady_Settings::get( 'timezone', wp_timezone_string() ),
				'date_format'                => (string) BookReady_Settings::get( 'date_format', 'DD/MM/YYYY' ),
				'time_format'                => (string) BookReady_Settings::get( 'time_format', '12hr' ),
				'min_advance_booking_hours'  => (int) BookReady_Settings::get( 'min_advance_booking_hours', 1 ),
				'max_advance_booking_days'   => (int) BookReady_Settings::get( 'max_advance_booking_days', 90 ),
				'cancellation_hours_before'  => (int) BookReady_Settings::get( 'cancellation_hours_before', 24 ),
				'slot_interval'              => (int) BookReady_Settings::get( 'slot_interval', 30 ),
				'stripe'                     => array_merge(
					$stripe,
					array(
						'connected'             => '' !== $full['connected_account_id'],
						'connected_account_id'  => $full['connected_account_id'],
						'secret_key_configured' => '' !== $full['secret_key'],
					)
				),
			)
		);
	}

	/**
	 * PUT /settings — save payment modes and business settings.
	 */
	public function save_site_settings( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		if ( isset( $params['payment_modes'] ) ) {
			if ( ! is_array( $params['payment_modes'] ) ) {
				return $this->error_response( __( 'payment_modes must be an array.', 'bookready' ), 400 );
			}

			$allowed = array( 'online', 'deposit', 'offline' );
			$modes   = array_values(
				array_intersect(
					array_map( 'sanitize_text_field', $params['payment_modes'] ),
					$allowed
				)
			);

			if ( empty( $modes ) ) {
				return $this->error_response( __( 'At least one payment mode must be enabled.', 'bookready' ), 400 );
			}

			BookReady_Settings::set( 'payment_modes', $modes );
		}

		if ( isset( $params['deposit_pct'] ) ) {
			$pct = max( 1, min( 100, (float) $params['deposit_pct'] ) );
			BookReady_Settings::set( 'deposit_pct', $pct );
		}

		if ( isset( $params['business_name'] ) ) {
			BookReady_Settings::set( 'business_name', sanitize_text_field( (string) $params['business_name'] ) );
		}

		if ( isset( $params['timezone'] ) ) {
			$tz = sanitize_text_field( (string) $params['timezone'] );
			if ( $tz && in_array( $tz, timezone_identifiers_list(), true ) ) {
				BookReady_Settings::set( 'timezone', $tz );
			}
		}

		if ( isset( $params['currency'] ) ) {
			BookReady_Stripe::save_settings(
				get_current_blog_id(),
				array( 'currency' => strtolower( sanitize_text_field( (string) $params['currency'] ) ) )
			);
		}

		if ( isset( $params['business_email'] ) ) {
			$email = sanitize_email( (string) $params['business_email'] );
			if ( is_email( $email ) ) {
				BookReady_Settings::set( 'business_email', $email );
				BookReady_Settings::set( 'notification_email', $email );
			}
		}

		if ( isset( $params['phone'] ) ) {
			BookReady_Settings::set( 'phone', sanitize_text_field( (string) $params['phone'] ) );
		}

		if ( isset( $params['address'] ) ) {
			BookReady_Settings::set( 'address', sanitize_textarea_field( (string) $params['address'] ) );
		}

		if ( isset( $params['date_format'] ) ) {
			$allowed_formats = array( 'DD/MM/YYYY', 'MM/DD/YYYY', 'YYYY-MM-DD' );
			$format          = sanitize_text_field( (string) $params['date_format'] );
			if ( in_array( $format, $allowed_formats, true ) ) {
				BookReady_Settings::set( 'date_format', $format );
			}
		}

		if ( isset( $params['time_format'] ) ) {
			$tf = sanitize_text_field( (string) $params['time_format'] );
			if ( in_array( $tf, array( '12hr', '24hr' ), true ) ) {
				BookReady_Settings::set( 'time_format', $tf );
			}
		}

		if ( isset( $params['min_advance_booking_hours'] ) ) {
			BookReady_Settings::set(
				'min_advance_booking_hours',
				max( 0, (int) $params['min_advance_booking_hours'] )
			);
		}

		if ( isset( $params['max_advance_booking_days'] ) ) {
			BookReady_Settings::set(
				'max_advance_booking_days',
				max( 1, (int) $params['max_advance_booking_days'] )
			);
		}

		if ( isset( $params['cancellation_hours_before'] ) ) {
			BookReady_Settings::set(
				'cancellation_hours_before',
				max( 0, (int) $params['cancellation_hours_before'] )
			);
		}

		if ( isset( $params['slot_interval'] ) ) {
			$interval = (int) $params['slot_interval'];
			if ( in_array( $interval, array( 15, 30, 60 ), true ) ) {
				BookReady_Settings::set( 'slot_interval', $interval );
			}
		}

		return $this->get_site_settings( $request );
	}

	/**
	 * GET /settings/notifications — all templates and variable reference.
	 */
	public function get_notification_templates( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		$templates = array();
		foreach ( BookReady_Notifications::get_events_config() as $cfg ) {
			$templates[] = BookReady_Notifications::get_template_for_admin( $cfg['id'] );
		}

		return $this->success_response(
			array(
				'events'    => BookReady_Notifications::get_events_config(),
				'templates' => $templates,
				'variables' => BookReady_Notifications::get_variables_reference(),
			)
		);
	}

	/**
	 * GET /settings/notification/{event}
	 */
	public function get_notification_template( WP_REST_Request $request ): WP_REST_Response {
		$event = sanitize_key( (string) $request->get_param( 'event' ) );

		if ( ! BookReady_Notifications::is_valid_event( $event ) ) {
			return $this->error_response( __( 'Unknown notification event.', 'bookready' ), 404 );
		}

		return $this->success_response( BookReady_Notifications::get_template_for_admin( $event ) );
	}

	/**
	 * PUT /settings/notification/{event}
	 */
	public function save_notification_template( WP_REST_Request $request ): WP_REST_Response {
		$event = sanitize_key( (string) $request->get_param( 'event' ) );

		if ( ! BookReady_Notifications::is_valid_event( $event ) ) {
			return $this->error_response( __( 'Unknown notification event.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		if ( empty( $params['subject'] ) || ! isset( $params['body_html'] ) ) {
			return $this->error_response( __( 'Subject and email body are required.', 'bookready' ), 400 );
		}

		$data = array(
			'subject'   => (string) $params['subject'],
			'body_html' => (string) $params['body_html'],
		);

		if ( 'appointment_reminder' === $event && isset( $params['reminder_hours'] ) ) {
			$data['reminder_hours'] = (int) $params['reminder_hours'];
		}

		if ( ! BookReady_Notifications::save_template( $event, $data ) ) {
			return $this->error_response( __( 'Could not save notification template.', 'bookready' ), 500 );
		}

		return $this->success_response( BookReady_Notifications::get_template_for_admin( $event ) );
	}

	/**
	 * @param array<string, mixed> $row Booking row (optional service_name, staff_name).
	 * @return array<string, mixed>
	 */
	private function format_booking_row( array $row ): array {
		$formatted = BookReady_Bookings::format_booking( $row );

		if ( isset( $row['service_name'] ) ) {
			$formatted['service_name'] = $row['service_name'];
		}

		if ( isset( $row['staff_name'] ) ) {
			$formatted['staff_name'] = $row['staff_name'];
		}

		$formatted['amount_due'] = max( 0, (float) $formatted['amount_total'] - (float) $formatted['amount_paid'] );
		$formatted['can_refund'] = ! empty( $formatted['stripe_intent_id'] )
			&& ! in_array( $formatted['status'], array( 'refunded', 'cancelled' ), true );

		return $formatted;
	}

	/**
	 * GET /public/config — payment modes and booking display settings (no secrets).
	 */
	public function get_public_config( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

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

		$site_id = get_current_blog_id();
		$stripe  = BookReady_Stripe::get_public_settings( $site_id );

		return $this->success_response(
			array(
				'payment_modes'              => $payment_modes,
				'deposit_pct'                => (float) BookReady_Settings::get( 'deposit_pct', 50 ),
				'currency'                   => strtoupper( self::get_site_currency_code( $site_id ) ),
				'business_name'              => (string) BookReady_Settings::get( 'business_name', get_bloginfo( 'name' ) ),
				'offline_instructions'       => (string) BookReady_Settings::get(
					'offline_payment_instructions',
					__( 'Please pay when you arrive for your appointment.', 'bookready' )
				),
				'min_advance_booking_hours'  => (int) BookReady_Settings::get( 'min_advance_booking_hours', 1 ),
				'max_advance_booking_days'   => (int) BookReady_Settings::get( 'max_advance_booking_days', 90 ),
				'stripe_publishable_key'     => (string) ( $stripe['publishable_key'] ?? '' ),
			)
		);
	}

	/**
	 * @param int $site_id Site ID.
	 */
	private static function get_site_currency_code( int $site_id ): string {
		$stored = get_option( 'br_' . $site_id . '_currency', '' );

		if ( is_string( $stored ) && '' !== $stored ) {
			return strtoupper( $stored );
		}

		$stripe = BookReady_Stripe::get_settings( $site_id );

		return strtoupper( (string) ( $stripe['currency'] ?: 'USD' ) );
	}

	// -------------------------------------------------------------------------
	// Availability slots
	// -------------------------------------------------------------------------

	/**
	 * GET /availability
	 */
	public function get_availability_slots( WP_REST_Request $request ): WP_REST_Response {
		$service_id = (int) $request['service_id'];
		$staff_id   = (int) $request['staff_id'];
		$date       = sanitize_text_field( (string) $request['date'] );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return $this->error_response( __( 'Invalid date format. Use YYYY-MM-DD.', 'bookready' ), 400 );
		}

		$slots = BookReady_Slots::get_slots( $service_id, $staff_id, $date );

		if ( is_wp_error( $slots ) ) {
			return $this->error_response( $slots->get_error_message(), 400 );
		}

		return $this->success_response(
			array(
				'service_id' => $service_id,
				'staff_id'   => $staff_id,
				'date'       => $date,
				'slots'      => $slots,
			)
		);
	}

	/**
	 * GET /dashboard/stats
	 */
	public function get_dashboard_stats( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		global $wpdb;

		$bookings_table = bra_table( 'bookings' );
		$services_table = bra_table( 'services' );
		$staff_table    = bra_table( 'staff' );

		$month_start = gmdate( 'Y-m-01' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$total_bookings = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bookings_table}" );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$revenue_this_month = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COALESCE(SUM(amount_paid), 0) FROM {$bookings_table}
				WHERE booking_date >= %s AND status IN ('confirmed', 'completed')",
				$month_start
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$pending_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$bookings_table} WHERE status IN (%s, %s)",
				'pending',
				'awaiting_payment'
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$active_staff = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$staff_table} WHERE status = %s",
				'active'
			)
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$recent_rows = $wpdb->get_results(
			"SELECT b.id, b.customer_name, b.booking_date, b.booking_time, b.status, b.amount_total,
				s.name AS service_name
			FROM {$bookings_table} b
			LEFT JOIN {$services_table} s ON s.id = b.service_id
			ORDER BY b.created_at DESC
			LIMIT 10",
			ARRAY_A
		);

		$recent_bookings = array();

		foreach ( $recent_rows ?: array() as $row ) {
			$recent_bookings[] = array(
				'id'            => (int) $row['id'],
				'customer_name' => $row['customer_name'],
				'service_name'  => $row['service_name'] ?? '',
				'booking_date'  => $row['booking_date'],
				'booking_time'  => substr( (string) $row['booking_time'], 0, 5 ),
				'status'        => $row['status'],
				'amount'        => (float) $row['amount_total'],
			);
		}

		return $this->success_response(
			array(
				'total_bookings'    => $total_bookings,
				'revenue_this_month' => round( $revenue_this_month, 2 ),
				'pending_count'     => $pending_count,
				'active_staff'      => $active_staff,
				'recent_bookings'   => $recent_bookings,
				'currency'          => strtoupper(
					(string) BookReady_Stripe::get_settings( get_current_blog_id() )['currency'] ?: 'USD'
				),
			)
		);
	}

	// -------------------------------------------------------------------------
	// Bookings
	// -------------------------------------------------------------------------

	/**
	 * GET /bookings
	 */
	public function list_bookings( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table  = bra_table( 'bookings' );
		$where  = array( '1=1' );
		$values = array();

		if ( $request->get_param( 'status' ) ) {
			$where[]  = 'status = %s';
			$values[] = sanitize_text_field( (string) $request['status'] );
		}

		if ( $request->get_param( 'service_id' ) ) {
			$where[]  = 'service_id = %d';
			$values[] = (int) $request['service_id'];
		}

		if ( $request->get_param( 'staff_id' ) ) {
			$where[]  = 'staff_id = %d';
			$values[] = (int) $request['staff_id'];
		}

		if ( $request->get_param( 'date_from' ) ) {
			$where[]  = 'booking_date >= %s';
			$values[] = sanitize_text_field( (string) $request['date_from'] );
		}

		if ( $request->get_param( 'date_to' ) ) {
			$where[]  = 'booking_date <= %s';
			$values[] = sanitize_text_field( (string) $request['date_to'] );
		}

		$services_table = bra_table( 'services' );
		$staff_table    = bra_table( 'staff' );

		$sql = "SELECT b.*, s.name AS service_name, st.full_name AS staff_name
			FROM {$table} b
			LEFT JOIN {$services_table} s ON s.id = b.service_id
			LEFT JOIN {$staff_table} st ON st.id = b.staff_id
			WHERE " . implode( ' AND ', $where ) . ' ORDER BY b.booking_date DESC, b.booking_time DESC';

		if ( ! empty( $values ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $wpdb->prepare( $sql, ...$values );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		$items = array_map( array( $this, 'format_booking_row' ), $rows ?: array() );

		return $this->success_response( $items );
	}

	/**
	 * GET /bookings/{id}
	 */
	public function get_booking( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id    = (int) $request['id'];
		$table = bra_table( 'bookings' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT b.*, s.name AS service_name, st.full_name AS staff_name
				FROM {$table} b
				LEFT JOIN " . bra_table( 'services' ) . " s ON s.id = b.service_id
				LEFT JOIN " . bra_table( 'staff' ) . " st ON st.id = b.staff_id
				WHERE b.id = %d",
				$id
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return $this->error_response( __( 'Booking not found.', 'bookready' ), 404 );
		}

		return $this->success_response( $this->format_booking_row( $row ) );
	}

	/**
	 * POST /bookings
	 */
	public function create_booking( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		if ( ! empty( $params['website'] ) ) {
			return $this->error_response( __( 'Invalid submission.', 'bookready' ), 400 );
		}

		if ( BookReady_Bookings::is_rate_limited() ) {
			return $this->error_response( __( 'Too many booking attempts. Please try again later.', 'bookready' ), 429 );
		}

		BookReady_Bookings::increment_rate_limit();

		$service_id    = absint( $params['service_id'] ?? 0 );
		$staff_id      = absint( $params['staff_id'] ?? 0 );
		$booking_date  = sanitize_text_field( (string) ( $params['booking_date'] ?? '' ) );
		$booking_time  = BookReady_Slots::normalize_time(
			sanitize_text_field( (string) ( $params['booking_time'] ?? '' ) )
		);
		$customer_name = sanitize_text_field( (string) ( $params['customer_name'] ?? '' ) );
		$payment_mode  = sanitize_text_field( (string) ( $params['payment_mode'] ?? 'online' ) );

		if ( ! $service_id || ! $staff_id || ! $booking_date || ! $booking_time || ! $customer_name ) {
			return $this->error_response( __( 'Missing required booking fields.', 'bookready' ), 400 );
		}

		$customer_email = sanitize_email( (string) ( $params['customer_email'] ?? '' ) );

		if ( ! is_email( $customer_email ) ) {
			return $this->error_response( __( 'A valid email address is required.', 'bookready' ), 400 );
		}

		if ( ! in_array( $payment_mode, array( 'online', 'deposit', 'offline' ), true ) ) {
			return $this->error_response( __( 'Invalid payment_mode.', 'bookready' ), 400 );
		}

		$service = $this->get_service_row( $service_id );

		if ( ! $service || 'active' !== $service['status'] ) {
			return $this->error_response( __( 'Service not found.', 'bookready' ), 404 );
		}

		if ( ! $this->get_staff_row( $staff_id ) ) {
			return $this->error_response( __( 'Staff member not found.', 'bookready' ), 404 );
		}

		if ( ! BookReady_Slots::is_slot_available( $service_id, $staff_id, $booking_date, $booking_time ) ) {
			return $this->error_response( __( 'Selected time slot is no longer available.', 'bookready' ), 409 );
		}

		$subtotal   = (float) $service['base_price'];
		$coupon_id = null;

		if ( ! empty( $params['coupon_code'] ) ) {
			$coupon_result = BookReady_Bookings::validate_coupon(
				(string) $params['coupon_code'],
				$service_id,
				$subtotal
			);

			if ( is_wp_error( $coupon_result ) ) {
				return $this->error_response( $coupon_result->get_error_message(), 400 );
			}

			$subtotal  = (float) $coupon_result['final_amount'];
			$coupon_id = (int) $coupon_result['coupon_id'];
		}

		$amount_total = BookReady_Bookings::calculate_charge_amount( $service, $subtotal, $payment_mode );
		$status       = 'offline' === $payment_mode ? 'awaiting_payment' : 'pending';

		$booking_data = array(
			'service_id'       => $service_id,
			'staff_id'         => $staff_id,
			'customer_name'    => $customer_name,
			'customer_email'   => $customer_email,
			'customer_phone'   => sanitize_text_field( (string) ( $params['customer_phone'] ?? '' ) ),
			'booking_date'     => $booking_date,
			'booking_time'     => $booking_time,
			'status'           => $status,
			'payment_mode'     => $payment_mode,
			'amount_total'     => $subtotal,
			'amount_paid'      => 0,
			'coupon_id'        => $coupon_id,
			'stripe_intent_id' => null,
			'notes'            => sanitize_textarea_field( (string) ( $params['notes'] ?? '' ) ),
		);

		$table    = bra_table( 'bookings' );
		$inserted = $wpdb->insert( $table, $booking_data );

		if ( false === $inserted ) {
			return $this->error_response( __( 'Could not create booking.', 'bookready' ), 500 );
		}

		$booking_id = (int) $wpdb->insert_id;
		$cancel_token = bin2hex( random_bytes( 16 ) );
		BookReady_Bookings::set_cancel_token( $booking_id, $cancel_token );

		if ( $coupon_id ) {
			BookReady_Bookings::increment_coupon_usage( $coupon_id );
		}

		BookReady_Slots::bust_cache( $staff_id, $booking_date );

		$booking = BookReady_Bookings::get_booking_row( $booking_id );
		$response_data = BookReady_Bookings::format_booking( $booking );
		$response_data['cancel_token'] = $cancel_token;

		$client_secret = null;

		if ( in_array( $payment_mode, array( 'online', 'deposit' ), true ) ) {
			try {
				$stripe   = new BookReady_Stripe( get_current_blog_id() );
				$settings = BookReady_Stripe::get_settings( get_current_blog_id() );
				$currency = $settings['currency'];
				$subtotal_cents = (int) round( $subtotal * 100 );
				$charge_cents   = (int) round( $amount_total * 100 );

				if ( 'deposit' === $payment_mode ) {
					$intent = $stripe->create_deposit_payment_intent(
						$charge_cents,
						$subtotal_cents,
						$currency,
						$booking_id
					);
				} else {
					$intent = $stripe->create_payment_intent(
						$charge_cents,
						$currency,
						$booking_id
					);
				}
			} catch ( Exception $e ) {
				$intent = new WP_Error( 'stripe_error', $e->getMessage() );
			}

			if ( is_wp_error( $intent ) ) {
				$wpdb->update(
					$table,
					array( 'status' => 'cancelled' ),
					array( 'id' => $booking_id ),
					array( '%s' ),
					array( '%d' )
				);
				BookReady_Slots::bust_cache( $staff_id, $booking_date );

				return $this->error_response( $intent->get_error_message(), 502 );
			}

			$wpdb->update(
				$table,
				array( 'stripe_intent_id' => $intent['payment_intent_id'] ),
				array( 'id' => $booking_id ),
				array( '%s' ),
				array( '%d' )
			);

			$response_data['stripe_intent_id'] = $intent['payment_intent_id'];
			$response_data['client_secret']    = $intent['client_secret'];
			$response_data['charge_amount']  = $amount_total;
			$booking                           = BookReady_Bookings::get_booking_row( $booking_id );
		}

		/**
		 * Fires after a new booking is created.
		 *
		 * @param int $booking_id Booking ID.
		 */
		do_action( 'bookready_booking_created', $booking_id );

		return $this->success_response( $response_data, 201 );
	}

	/**
	 * PUT /bookings/{id}/status
	 */
	public function update_booking_status( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];
		$booking = BookReady_Bookings::get_booking_row( $id );

		if ( ! $booking ) {
			return $this->error_response( __( 'Booking not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$status     = sanitize_text_field( (string) ( $params['status'] ?? '' ) );
		$old_status = (string) $booking['status'];
		$allowed    = array( 'pending', 'confirmed', 'cancelled', 'completed', 'no_show', 'awaiting_payment', 'refunded' );

		if ( ! in_array( $status, $allowed, true ) ) {
			return $this->error_response( __( 'Invalid booking status.', 'bookready' ), 400 );
		}

		$table = bra_table( 'bookings' );
		$wpdb->update(
			$table,
			array( 'status' => $status ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( 'cancelled' === $status ) {
			BookReady_Slots::bust_cache( (int) $booking['staff_id'], (string) $booking['booking_date'] );
		}

		if ( $old_status !== $status ) {
			/**
			 * Fires when a booking status changes.
			 *
			 * @param int    $id         Booking ID.
			 * @param string $old_status Previous status.
			 * @param string $new_status New status.
			 */
			do_action( 'bookready_booking_status_changed', $id, $old_status, $status );
		}

		$updated = BookReady_Bookings::get_booking_row( $id );

		return $this->success_response( $this->format_booking_row( $updated ) );
	}

	/**
	 * POST /bookings/{id}/cancel
	 */
	public function cancel_booking( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id      = (int) $request['id'];
		$booking = BookReady_Bookings::get_booking_row( $id );

		if ( ! $booking ) {
			return $this->error_response( __( 'Booking not found.', 'bookready' ), 404 );
		}

		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$token = sanitize_text_field( (string) ( $params['cancel_token'] ?? $params['token'] ?? '' ) );

		if ( ! BookReady_Bookings::verify_cancel_token( $id, $token ) ) {
			return $this->error_response( __( 'Invalid cancellation token.', 'bookready' ), 403 );
		}

		if ( ! BookReady_Bookings::can_cancel_booking( $booking ) ) {
			return $this->error_response(
				__( 'Cancellation is no longer allowed for this booking.', 'bookready' ),
				403
			);
		}

		if ( in_array( $booking['status'], array( 'cancelled', 'refunded', 'completed' ), true ) ) {
			return $this->error_response( __( 'Booking cannot be cancelled.', 'bookready' ), 400 );
		}

		$table = bra_table( 'bookings' );
		$wpdb->update(
			$table,
			array( 'status' => 'cancelled' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		BookReady_Slots::bust_cache( (int) $booking['staff_id'], (string) $booking['booking_date'] );

		$old_status = (string) $booking['status'];

		/**
		 * Fires when a booking status changes.
		 *
		 * @param int    $id         Booking ID.
		 * @param string $old_status Previous status.
		 * @param string $new_status New status.
		 */
		do_action( 'bookready_booking_status_changed', $id, $old_status, 'cancelled' );

		$updated = BookReady_Bookings::get_booking_row( $id );

		return $this->success_response( BookReady_Bookings::format_booking( $updated ) );
	}

	/**
	 * POST /bookings/{id}/refund
	 */
	public function refund_booking( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id      = (int) $request['id'];
		$booking = BookReady_Bookings::get_booking_row( $id );

		if ( ! $booking ) {
			return $this->error_response( __( 'Booking not found.', 'bookready' ), 404 );
		}

		if ( empty( $booking['stripe_intent_id'] ) ) {
			return $this->error_response( __( 'No Stripe payment found for this booking.', 'bookready' ), 400 );
		}

		try {
			$stripe = new BookReady_Stripe( get_current_blog_id() );
			$ok     = $stripe->refund_payment( (string) $booking['stripe_intent_id'] );
		} catch ( Exception $e ) {
			return $this->error_response( $e->getMessage(), 502 );
		}

		if ( ! $ok ) {
			return $this->error_response( __( 'Stripe refund failed.', 'bookready' ), 502 );
		}

		$table = bra_table( 'bookings' );
		$wpdb->update(
			$table,
			array( 'status' => 'refunded' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		BookReady_Slots::bust_cache( (int) $booking['staff_id'], (string) $booking['booking_date'] );

		/**
		 * Fires after a booking refund is processed.
		 *
		 * @param int $id Booking ID.
		 */
		do_action( 'bookready_refund_issued', $id );

		$updated = BookReady_Bookings::get_booking_row( $id );

		return $this->success_response(
			array(
				'booking'  => $this->format_booking_row( $updated ),
				'refunded' => true,
			)
		);
	}

	// -------------------------------------------------------------------------
	// Coupons
	// -------------------------------------------------------------------------

	/**
	 * GET /coupons
	 */
	public function list_coupons( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$table  = bra_table( 'coupons' );
		$status = sanitize_text_field( (string) $request->get_param( 'status' ) );

		if ( 'all' === $status && current_user_can( 'bookready_admin' ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY created_at DESC", ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC",
					'active'
				),
				ARRAY_A
			);
		}

		return $this->success_response( array_map( array( $this, 'format_coupon' ), $rows ?: array() ) );
	}

	/**
	 * POST /coupons
	 */
	public function create_coupon( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$data = $this->sanitize_coupon_input( $request );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		$table    = bra_table( 'coupons' );
		$inserted = $wpdb->insert( $table, $data );

		if ( false === $inserted ) {
			return $this->error_response( __( 'Could not create coupon.', 'bookready' ), 500 );
		}

		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", (int) $wpdb->insert_id ),
			ARRAY_A
		);

		return $this->success_response( $this->format_coupon( $row ), 201 );
	}

	/**
	 * PUT /coupons/{id}
	 */
	public function update_coupon( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id    = (int) $request['id'];
		$table = bra_table( 'coupons' );
		$existing = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);

		if ( ! $existing ) {
			return $this->error_response( __( 'Coupon not found.', 'bookready' ), 404 );
		}

		$data = $this->sanitize_coupon_input( $request, false );

		if ( is_wp_error( $data ) ) {
			return $this->error_response( $data->get_error_message(), 400 );
		}

		if ( empty( $data ) ) {
			return $this->error_response( __( 'No valid fields to update.', 'bookready' ), 400 );
		}

		$wpdb->update( $table, $data, array( 'id' => $id ) );
		$row = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ),
			ARRAY_A
		);

		return $this->success_response( $this->format_coupon( $row ) );
	}

	/**
	 * DELETE /coupons/{id} — deactivate.
	 */
	public function delete_coupon( WP_REST_Request $request ): WP_REST_Response {
		global $wpdb;

		$id = (int) $request['id'];
		$table = bra_table( 'coupons' );

		$updated = $wpdb->update(
			$table,
			array( 'status' => 'inactive' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);

		if ( false === $updated ) {
			return $this->error_response( __( 'Coupon not found.', 'bookready' ), 404 );
		}

		return $this->success_response( array( 'id' => $id, 'status' => 'inactive' ) );
	}

	/**
	 * POST /coupons/validate
	 */
	public function validate_coupon( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$code       = sanitize_text_field( (string) ( $params['code'] ?? '' ) );
		$service_id = absint( $params['service_id'] ?? 0 );
		$amount     = floatval( $params['amount'] ?? 0 );

		if ( ! $code || ! $service_id || $amount <= 0 ) {
			return $this->error_response( __( 'code, service_id, and amount are required.', 'bookready' ), 400 );
		}

		$result = BookReady_Bookings::validate_coupon( $code, $service_id, $amount );

		if ( is_wp_error( $result ) ) {
			return $this->success_response(
				array(
					'valid'   => false,
					'message' => $result->get_error_message(),
				)
			);
		}

		return $this->success_response( $result );
	}

	/**
	 * POST /stripe/webhook — delegates to BookReady_Stripe::handle_webhook().
	 */
	public function stripe_webhook( WP_REST_Request $request ): WP_REST_Response {
		$payload   = $request->get_body();
		$signature = (string) $request->get_header( 'Stripe-Signature' );

		try {
			$stripe = new BookReady_Stripe( get_current_blog_id() );
			$stripe->handle_webhook( $payload, $signature );
		} catch ( Exception $e ) {
			return $this->error_response( $e->getMessage(), 400 );
		}

		return $this->success_response( array( 'received' => true ) );
	}

	/**
	 * POST /stripe/connect — start Stripe Connect OAuth (admin).
	 */
	public function stripe_connect( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		$site_id      = get_current_blog_id();
		$redirect_uri = rest_url( self::NAMESPACE . '/stripe/callback' );
		$state        = wp_generate_password( 32, false );

		set_transient( 'br_stripe_oauth_' . $state, $site_id, 15 * MINUTE_IN_SECONDS );

		try {
			$url = BookReady_Stripe::build_connect_authorization_url( $site_id, $redirect_uri, $state );
		} catch ( Exception $e ) {
			return $this->error_response( $e->getMessage(), 400 );
		}

		return $this->success_response(
			array(
				'authorization_url' => $url,
			)
		);
	}

	/**
	 * GET /stripe/callback — OAuth return handler.
	 */
	public function stripe_callback( WP_REST_Request $request ): WP_REST_Response {
		$code  = sanitize_text_field( (string) $request->get_param( 'code' ) );
		$state = sanitize_text_field( (string) $request->get_param( 'state' ) );
		$error = sanitize_text_field( (string) $request->get_param( 'error' ) );

		if ( $error ) {
			return $this->error_response(
				sanitize_text_field( (string) $request->get_param( 'error_description' ) ) ?: $error,
				400
			);
		}

		if ( ! $code || ! $state ) {
			return $this->error_response( __( 'Missing OAuth code or state.', 'bookready' ), 400 );
		}

		$site_id = (int) get_transient( 'br_stripe_oauth_' . $state );

		if ( ! $site_id ) {
			return $this->error_response( __( 'Invalid or expired OAuth state.', 'bookready' ), 403 );
		}

		delete_transient( 'br_stripe_oauth_' . $state );

		try {
			$stripe     = new BookReady_Stripe( (int) $site_id );
			$account_id = $stripe->complete_connect_oauth( $code );
		} catch ( Exception $e ) {
			return $this->error_response( $e->getMessage(), 502 );
		}

		if ( is_wp_error( $account_id ) ) {
			return $this->error_response( $account_id->get_error_message(), 502 );
		}

		return $this->success_response(
			array(
				'connected_account_id' => $account_id,
				'message'                => __( 'Stripe account connected successfully.', 'bookready' ),
			)
		);
	}

	/**
	 * GET /stripe/settings — public-safe Stripe settings (admin).
	 */
	public function get_stripe_settings( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		return $this->success_response(
			BookReady_Stripe::get_public_settings( get_current_blog_id() )
		);
	}

	/**
	 * POST /stripe/settings — save Stripe settings (admin; secret never returned).
	 */
	public function save_stripe_settings( WP_REST_Request $request ): WP_REST_Response {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$allowed = array( 'mode', 'publishable_key', 'secret_key', 'connected_account_id', 'webhook_secret', 'currency', 'connect_client_id' );
		$data    = array();

		foreach ( $allowed as $key ) {
			if ( array_key_exists( $key, $params ) ) {
				$data[ $key ] = $params[ $key ];
			}
		}

		if ( empty( $data ) ) {
			return $this->error_response( __( 'No settings provided.', 'bookready' ), 400 );
		}

		$saved = BookReady_Stripe::save_settings( get_current_blog_id(), $data );

		if ( ! $saved ) {
			return $this->error_response( __( 'Could not save Stripe settings.', 'bookready' ), 500 );
		}

		return $this->success_response(
			BookReady_Stripe::get_public_settings( get_current_blog_id() )
		);
	}

	/**
	 * @param array<string, mixed> $row Coupon row.
	 * @return array<string, mixed>
	 */
	private function format_coupon( array $row ): array {
		return array(
			'id'                  => (int) $row['id'],
			'code'                => $row['code'],
			'discount_type'       => $row['discount_type'],
			'discount_value'      => (float) $row['discount_value'],
			'service_ids'         => $row['service_ids'],
			'min_order_value'     => null !== $row['min_order_value'] ? (float) $row['min_order_value'] : null,
			'usage_limit'         => null !== $row['usage_limit'] ? (int) $row['usage_limit'] : null,
			'per_customer_limit'  => (int) $row['per_customer_limit'],
			'usage_count'         => (int) $row['usage_count'],
			'expiry_date'         => $row['expiry_date'],
			'status'              => $row['status'],
			'created_at'          => $row['created_at'],
			'blog_id'             => get_current_blog_id(),
		);
	}

	/**
	 * @param bool $require_code Whether code is required.
	 * @return array<string, mixed>|WP_Error
	 */
	private function sanitize_coupon_input( WP_REST_Request $request, bool $require_code = true ) {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$data = array();

		if ( isset( $params['code'] ) ) {
			$data['code'] = sanitize_text_field( (string) $params['code'] );
		}

		if ( isset( $params['discount_type'] ) ) {
			$type = sanitize_text_field( (string) $params['discount_type'] );

			if ( ! in_array( $type, array( 'percentage', 'fixed' ), true ) ) {
				return new WP_Error( 'invalid_type', __( 'Invalid discount_type.', 'bookready' ) );
			}

			$data['discount_type'] = $type;
		}

		if ( isset( $params['discount_value'] ) ) {
			$data['discount_value'] = floatval( $params['discount_value'] );
		}

		if ( array_key_exists( 'service_ids', $params ) ) {
			if ( is_array( $params['service_ids'] ) ) {
				$data['service_ids'] = implode( ',', array_map( 'absint', $params['service_ids'] ) );
			} else {
				$data['service_ids'] = sanitize_text_field( (string) $params['service_ids'] );
			}
		}

		if ( array_key_exists( 'min_order_value', $params ) ) {
			$data['min_order_value'] = null === $params['min_order_value'] || '' === $params['min_order_value']
				? null
				: floatval( $params['min_order_value'] );
		}

		if ( array_key_exists( 'usage_limit', $params ) ) {
			$data['usage_limit'] = null === $params['usage_limit'] || '' === $params['usage_limit']
				? null
				: absint( $params['usage_limit'] );
		}

		if ( isset( $params['per_customer_limit'] ) ) {
			$data['per_customer_limit'] = absint( $params['per_customer_limit'] );
		}

		if ( array_key_exists( 'expiry_date', $params ) ) {
			$data['expiry_date'] = $params['expiry_date']
				? sanitize_text_field( (string) $params['expiry_date'] )
				: null;
		}

		if ( isset( $params['status'] ) ) {
			$status = sanitize_text_field( (string) $params['status'] );

			if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
				return new WP_Error( 'invalid_status', __( 'Invalid status.', 'bookready' ) );
			}

			$data['status'] = $status;
		}

		if ( $require_code && empty( $data['code'] ) ) {
			return new WP_Error( 'missing_code', __( 'Coupon code is required.', 'bookready' ) );
		}

		if ( $require_code && empty( $data['discount_type'] ) ) {
			$data['discount_type'] = sanitize_text_field( (string) ( $params['discount_type'] ?? 'percentage' ) );
		}

		if ( $require_code && ! isset( $data['discount_value'] ) ) {
			$data['discount_value'] = floatval( $params['discount_value'] ?? 0 );
		}

		return $data;
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * @return array<string, mixed>|null
	 */
	private function get_service_row( int $id ): ?array {
		global $wpdb;

		$table = bra_table( 'services' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d",
				$id
			),
			ARRAY_A
		);

		return $row ?: null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	private function get_staff_row( int $id ): ?array {
		global $wpdb;

		$table = bra_table( 'staff' );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d",
				$id
			),
			ARRAY_A
		);

		return $row ?: null;
	}

	/**
	 * @return int[]
	 */
	private function get_service_staff_ids( int $service_id ): array {
		global $wpdb;

		$link_table = bra_table( 'staff_services' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT staff_id FROM {$link_table} WHERE service_id = %d ORDER BY staff_id ASC",
				$service_id
			)
		);

		return array_map( 'intval', $ids ?: array() );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function get_service_staff_list( int $service_id, bool $active_only = true ): array {
		global $wpdb;

		$staff_table = bra_table( 'staff' );
		$link_table  = bra_table( 'staff_services' );
		$sql         = "SELECT s.*, ss.price_override AS link_price_override
			FROM {$staff_table} s
			INNER JOIN {$link_table} ss ON ss.staff_id = s.id
			WHERE ss.service_id = %d";

		if ( $active_only ) {
			$sql .= " AND s.status = 'active'";
		}

		$sql .= ' ORDER BY s.full_name ASC';

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare( $sql, $service_id ),
			ARRAY_A
		);

		$items = array();

		foreach ( $rows ?: array() as $row ) {
			$staff = $this->format_staff( $row );
			$staff['link_price_override'] = null !== $row['link_price_override']
				? (float) $row['link_price_override']
				: null;

			$staff_services = $this->get_staff_services( (int) $staff['id'] );
			$staff['services'] = array_map(
				static function ( array $service ): array {
					return array(
						'id'       => (int) $service['id'],
						'name'     => (string) $service['name'],
						'category' => (string) ( $service['category'] ?? '' ),
					);
				},
				$staff_services
			);

			$items[] = $staff;
		}

		return $items;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function get_staff_services( int $staff_id ): array {
		global $wpdb;

		$services_table = bra_table( 'services' );
		$link_table     = bra_table( 'staff_services' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT s.*, ss.price_override AS link_price_override
				FROM {$services_table} s
				INNER JOIN {$link_table} ss ON ss.service_id = s.id
				WHERE ss.staff_id = %d
				ORDER BY s.name ASC",
				$staff_id
			),
			ARRAY_A
		);

		$items = array();

		foreach ( $rows ?: array() as $row ) {
			$service = $this->format_service( $row );
			$service['link_price_override'] = null !== $row['link_price_override']
				? (float) $row['link_price_override']
				: null;
			$items[] = $service;
		}

		return $items;
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function get_availability_rows( int $staff_id ): array {
		global $wpdb;

		$table = bra_table( 'availability' );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE staff_id = %d ORDER BY day_of_week ASC, start_time ASC",
				$staff_id
			),
			ARRAY_A
		);

		return array_map( array( $this, 'format_availability' ), $rows ?: array() );
	}

	/**
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function format_service( array $row ): array {
		return array(
			'id'            => (int) $row['id'],
			'name'          => $row['name'],
			'description'   => $row['description'],
			'category'      => $row['category'],
			'duration'      => (int) $row['duration'],
			'base_price'    => (float) $row['base_price'],
			'pricing_type'  => $row['pricing_type'],
			'deposit_pct'   => null !== $row['deposit_pct'] ? (float) $row['deposit_pct'] : null,
			'service_image' => $row['service_image'],
			'status'        => $row['status'],
			'created_at'    => $row['created_at'],
			'blog_id'       => get_current_blog_id(),
		);
	}

	/**
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function format_staff( array $row ): array {
		return array(
			'id'             => (int) $row['id'],
			'full_name'      => $row['full_name'],
			'email'          => $row['email'],
			'photo'          => $row['photo'],
			'role_title'     => $row['role_title'],
			'bio'            => $row['bio'],
			'price_override' => null !== $row['price_override'] ? (float) $row['price_override'] : null,
			'status'         => $row['status'],
			'created_at'     => $row['created_at'],
			'blog_id'        => get_current_blog_id(),
		);
	}

	/**
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function format_availability( array $row ): array {
		return array(
			'id'          => isset( $row['id'] ) ? (int) $row['id'] : 0,
			'staff_id'    => (int) $row['staff_id'],
			'day_of_week' => (int) $row['day_of_week'],
			'start_time'  => $row['start_time'],
			'end_time'    => $row['end_time'],
		);
	}

	/**
	 * @param array<string, mixed> $row Raw DB row.
	 * @return array<string, mixed>
	 */
	private function format_blocked_date( array $row ): array {
		return array(
			'id'        => (int) $row['id'],
			'staff_id'  => (int) $row['staff_id'],
			'date_from' => $row['date_from'],
			'date_to'   => $row['date_to'],
			'reason'    => $row['reason'],
		);
	}

	/**
	 * @param bool $require_name Whether name is required (create vs update).
	 * @return array<string, mixed>|WP_Error
	 */
	private function sanitize_service_input( WP_REST_Request $request, bool $require_name = true ) {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$data  = array();
		$fields = array(
			'name'          => 'sanitize_text_field',
			'description'   => 'sanitize_textarea_field',
			'category'      => 'sanitize_text_field',
			'duration'      => 'absint',
			'base_price'    => 'floatval',
			'deposit_pct'   => 'floatval',
			'service_image' => 'esc_url_raw',
		);

		foreach ( $fields as $field => $sanitizer ) {
			if ( ! array_key_exists( $field, $params ) ) {
				continue;
			}

			$value = call_user_func( $sanitizer, $params[ $field ] );

			if ( in_array( $field, array( 'duration' ), true ) ) {
				$data[ $field ] = (int) $value;
			} elseif ( in_array( $field, array( 'base_price', 'deposit_pct' ), true ) ) {
				$data[ $field ] = $value;
			} else {
				$data[ $field ] = $value;
			}
		}

		if ( array_key_exists( 'pricing_type', $params ) ) {
			$pricing = sanitize_text_field( (string) $params['pricing_type'] );

			if ( ! in_array( $pricing, array( 'fixed', 'variable' ), true ) ) {
				return new WP_Error( 'invalid_pricing_type', __( 'Invalid pricing_type.', 'bookready' ) );
			}

			$data['pricing_type'] = $pricing;
		}

		if ( array_key_exists( 'status', $params ) ) {
			$status = sanitize_text_field( (string) $params['status'] );

			if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
				return new WP_Error( 'invalid_status', __( 'Invalid status.', 'bookready' ) );
			}

			$data['status'] = $status;
		}

		if ( $require_name && empty( $data['name'] ) && empty( $params['name'] ) ) {
			return new WP_Error( 'missing_name', __( 'Service name is required.', 'bookready' ) );
		}

		if ( $require_name && ! empty( $params['name'] ) ) {
			$data['name'] = sanitize_text_field( (string) $params['name'] );
		}

		return $data;
	}

	/**
	 * @param bool $require_name Whether full_name is required.
	 * @return array<string, mixed>|WP_Error
	 */
	private function sanitize_staff_input( WP_REST_Request $request, bool $require_name = true ) {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_params();
		}

		$data = array();

		if ( array_key_exists( 'full_name', $params ) ) {
			$data['full_name'] = sanitize_text_field( (string) $params['full_name'] );
		}

		if ( array_key_exists( 'email', $params ) ) {
			$email = sanitize_email( (string) $params['email'] );

			if ( $email && ! is_email( $email ) ) {
				return new WP_Error( 'invalid_email', __( 'Invalid email address.', 'bookready' ) );
			}

			$data['email'] = $email;
		}

		if ( array_key_exists( 'photo', $params ) ) {
			$data['photo'] = esc_url_raw( (string) $params['photo'] );
		}

		if ( array_key_exists( 'role_title', $params ) ) {
			$data['role_title'] = sanitize_text_field( (string) $params['role_title'] );
		}

		if ( array_key_exists( 'bio', $params ) ) {
			$data['bio'] = sanitize_textarea_field( (string) $params['bio'] );
		}

		if ( array_key_exists( 'price_override', $params ) ) {
			$data['price_override'] = '' === $params['price_override'] || null === $params['price_override']
				? null
				: floatval( $params['price_override'] );
		}

		if ( array_key_exists( 'status', $params ) ) {
			$status = sanitize_text_field( (string) $params['status'] );

			if ( ! in_array( $status, array( 'active', 'inactive' ), true ) ) {
				return new WP_Error( 'invalid_status', __( 'Invalid status.', 'bookready' ) );
			}

			$data['status'] = $status;
		}

		if ( $require_name && empty( $data['full_name'] ) ) {
			return new WP_Error( 'missing_name', __( 'Staff full_name is required.', 'bookready' ) );
		}

		return $data;
	}

	/**
	 * @param array<string, mixed> $slot Raw slot.
	 * @return array<string, mixed>|WP_Error
	 */
	private function sanitize_availability_slot( array $slot ) {
		if ( ! isset( $slot['day_of_week'], $slot['start_time'], $slot['end_time'] ) ) {
			return new WP_Error( 'invalid_slot', __( 'Each slot requires day_of_week, start_time, and end_time.', 'bookready' ) );
		}

		$day = (int) $slot['day_of_week'];

		if ( $day < 0 || $day > 6 ) {
			return new WP_Error( 'invalid_day', __( 'day_of_week must be between 0 and 6.', 'bookready' ) );
		}

		$start = sanitize_text_field( (string) $slot['start_time'] );
		$end   = sanitize_text_field( (string) $slot['end_time'] );

		if ( ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $start ) || ! preg_match( '/^\d{2}:\d{2}(:\d{2})?$/', $end ) ) {
			return new WP_Error( 'invalid_time', __( 'Invalid time format. Use HH:MM or HH:MM:SS.', 'bookready' ) );
		}

		return array(
			'day_of_week' => $day,
			'start_time'  => $start,
			'end_time'    => $end,
		);
	}

	/**
	 * @param array<string, mixed> $params Request body.
	 * @return array<string, mixed>|WP_Error
	 */
	private function sanitize_blocked_date_input( array $params ) {
		if ( empty( $params['date_from'] ) || empty( $params['date_to'] ) ) {
			return new WP_Error( 'missing_dates', __( 'date_from and date_to are required.', 'bookready' ) );
		}

		$date_from = sanitize_text_field( (string) $params['date_from'] );
		$date_to   = sanitize_text_field( (string) $params['date_to'] );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
			return new WP_Error( 'invalid_date', __( 'Dates must be in YYYY-MM-DD format.', 'bookready' ) );
		}

		if ( $date_from > $date_to ) {
			return new WP_Error( 'invalid_range', __( 'date_from must not be after date_to.', 'bookready' ) );
		}

		$data = array(
			'date_from' => $date_from,
			'date_to'   => $date_to,
		);

		if ( isset( $params['reason'] ) ) {
			$data['reason'] = sanitize_text_field( (string) $params['reason'] );
		}

		return $data;
	}
}
