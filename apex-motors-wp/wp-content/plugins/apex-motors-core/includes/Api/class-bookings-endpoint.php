<?php
/**
 * REST endpoint for VIP Private Viewing, Test Drive, and Concierge Consultation bookings.
 *
 * Route: POST /wp-json/apex-motors/v1/vip-bookings
 *
 * @package ApexMotors\Api
 */

declare(strict_types=1);

namespace ApexMotors\Api;

use ApexMotors\Bookings\Vip_Booking_CPT;

defined( 'ABSPATH' ) || exit;

/**
 * Handles public and authenticated VIP appointment submissions with strict abuse protection.
 */
final class Bookings_Endpoint {

	public const NONCE_ACTION        = 'apex_motors_vip_booking';
	public const RATE_LIMIT_BUCKET   = 'vip';
	public const RATE_LIMIT_MAX      = 5;
	public const RATE_LIMIT_WINDOW   = 900;
	public const MAX_BOOKING_DAYS    = 90;
	public const MAX_NAME_LENGTH     = 120;
	public const MAX_EMAIL_LENGTH    = 190;
	public const MAX_NOTES_LENGTH    = 1000;

	/**
	 * Register REST route and non-blocking email notification listener.
	 */
	public function register_routes(): void {
		register_rest_route(
			Rest_Controller::get_namespace(),
			'/vip-bookings',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_booking' ),
				'permission_callback' => array( $this, 'check_permission' ),
			)
		);

		if ( ! has_action( 'apex_motors_core_vip_booking_created', array( $this, 'send_booking_notifications' ) ) ) {
			add_action( 'apex_motors_core_vip_booking_created', array( $this, 'send_booking_notifications' ), 10, 2 );
		}
	}

	/**
	 * Verify custom booking action nonce for both guests and logged-in clients.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @return true|\WP_Error
	 */
	public function check_permission( \WP_REST_Request $request ) {
		if ( ! Rest_Controller::verify_action_nonce( $request, 'X-Apex-Nonce', '_apex_nonce', self::NONCE_ACTION ) ) {
			return Rest_Controller::error(
				'apex_invalid_nonce',
				__( 'Security token is missing or expired. Please refresh the page and submit again.', 'apex-motors-core' ),
				403
			);
		}

		return true;
	}

	/**
	 * Validate, rate-limit, deduplicate, and persist a new apex_vip_booking post.
	 *
	 * @param \WP_REST_Request $request Incoming booking request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_booking( \WP_REST_Request $request ) {
		// 1. Honeypot anti-spam trap (must remain strictly empty).
		$honeypot = trim( sanitize_text_field( self::get_string_param( $request, 'website_url' ) ) );
		if ( '' !== $honeypot ) {
			return Rest_Controller::error(
				'apex_spam_detected',
				__( 'Submission rejected due to invalid form data.', 'apex-motors-core' ),
				400
			);
		}

		// 2. Fixed-window IP transient rate limiting (5 submissions per 15 minutes).
		$rate_check = Rest_Controller::check_rate_limit(
			self::RATE_LIMIT_BUCKET,
			self::RATE_LIMIT_MAX,
			self::RATE_LIMIT_WINDOW
		);
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		// 3. Sanitize and strictly validate all booking fields.
		$booking_type   = sanitize_key( self::get_string_param( $request, 'booking_type' ) );
		$product_id     = absint( $request->get_param( 'product_id' ) );
		$variation_id   = absint( $request->get_param( 'variation_id' ) );
		$name           = trim( sanitize_text_field( self::get_string_param( $request, 'name' ) ) );
		$email          = sanitize_email( self::get_string_param( $request, 'email' ) );
		$phone          = trim( sanitize_text_field( self::get_string_param( $request, 'phone' ) ) );
		$preferred_date = trim( sanitize_text_field( self::get_string_param( $request, 'preferred_date' ) ) );
		$time_slot      = trim( sanitize_text_field( self::get_string_param( $request, 'time_slot' ) ) );
		$notes          = trim( sanitize_textarea_field( self::get_string_param( $request, 'notes' ) ) );

		$errors = array();

		if ( ! in_array( $booking_type, Vip_Booking_CPT::ALLOWED_TYPES, true ) ) {
			$errors['booking_type'] = __( 'Please choose a valid appointment type.', 'apex-motors-core' );
		}

		$requires_vehicle = in_array( $booking_type, array( 'private_viewing', 'test_drive' ), true );
		if ( $requires_vehicle && $product_id <= 0 ) {
			$errors['product_id'] = __( 'Please select a vehicle for your private viewing or test drive.', 'apex-motors-core' );
		} elseif ( $product_id > 0 && ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) ) {
			$errors['product_id'] = __( 'The selected vehicle is no longer available.', 'apex-motors-core' );
		}

		if ( $variation_id > 0 ) {
			if (
				$product_id <= 0 ||
				'product_variation' !== get_post_type( $variation_id ) ||
				'publish' !== get_post_status( $variation_id ) ||
				(int) wp_get_post_parent_id( $variation_id ) !== $product_id
			) {
				$errors['variation_id'] = __( 'The selected trim or color configuration does not match this vehicle.', 'apex-motors-core' );
			}
		}

		$name_len = self::str_length( $name );
		if ( $name_len < 2 || $name_len > self::MAX_NAME_LENGTH ) {
			$errors['name'] = __( 'Full name must be between 2 and 120 characters.', 'apex-motors-core' );
		}

		if ( ! is_email( $email ) || strlen( $email ) > self::MAX_EMAIL_LENGTH ) {
			$errors['email'] = __( 'Please enter a valid email address.', 'apex-motors-core' );
		}

		if ( 1 !== preg_match( '/^\+?[0-9\s\-\(\)]{7,25}$/', $phone ) ) {
			$errors['phone'] = __( 'Please enter a valid contact phone number (7–25 digits/characters).', 'apex-motors-core' );
		}

		$timezone = wp_timezone();
		$parsed   = \DateTimeImmutable::createFromFormat( '!Y-m-d', $preferred_date, $timezone );
		$tomorrow = ( new \DateTimeImmutable( 'tomorrow', $timezone ) )->setTime( 0, 0, 0 );
		$max_date = ( new \DateTimeImmutable( '+' . self::MAX_BOOKING_DAYS . ' days', $timezone ) )->setTime( 0, 0, 0 );

		if ( false === $parsed || $parsed->format( 'Y-m-d' ) !== $preferred_date || $parsed < $tomorrow || $parsed > $max_date ) {
			$errors['preferred_date'] = __( 'Preferred date must be at least 1 day in the future and within 90 days.', 'apex-motors-core' );
		}

		if ( ! in_array( $time_slot, Vip_Booking_CPT::get_allowed_time_slots(), true ) ) {
			$errors['time_slot'] = __( 'Selected time slot is not available.', 'apex-motors-core' );
		}

		if ( self::str_length( $notes ) > self::MAX_NOTES_LENGTH ) {
			$errors['notes'] = __( 'Notes may not exceed 1,000 characters.', 'apex-motors-core' );
		}

		if ( ! empty( $errors ) ) {
			return Rest_Controller::error(
				'apex_validation_failed',
				__( 'Please correct the highlighted booking fields.', 'apex-motors-core' ),
				422,
				array( 'errors' => $errors )
			);
		}

		// 4. Prevent duplicate active booking for identical email + date + time slot.
		if ( $this->has_duplicate_booking( $email, $preferred_date, $time_slot ) ) {
			return Rest_Controller::error(
				'apex_booking_duplicate',
				__( 'An active VIP appointment already exists for this email, date, and time slot.', 'apex-motors-core' ),
				409
			);
		}

		// 5. Create apex_vip_booking post with server-forced pending status.
		$user_id    = get_current_user_id();
		$booking_id = wp_insert_post(
			array(
				'post_type'   => Vip_Booking_CPT::POST_TYPE,
				'post_status' => 'publish',
				'post_author' => $user_id,
				'post_title'  => sprintf( 'APX-VIP-PENDING — %s (%s)', $name, $preferred_date ),
			),
			true
		);

		if ( is_wp_error( $booking_id ) || ! is_int( $booking_id ) || $booking_id <= 0 ) {
			return Rest_Controller::error(
				'apex_booking_insert_failed',
				__( 'Unable to save your VIP appointment right now. Please try again shortly.', 'apex-motors-core' ),
				500
			);
		}

		$reference = Vip_Booking_CPT::format_reference( $booking_id );

		wp_update_post(
			array(
				'ID'         => $booking_id,
				'post_title' => sprintf( '%s — %s (%s)', $reference, $name, $preferred_date ),
			)
		);

		// Persist all 11 canonical _apex_booking_* meta keys (status always forced to pending).
		$meta_payload = array(
			'_apex_booking_status'       => 'pending',
			'_apex_booking_product_id'   => $product_id,
			'_apex_booking_variation_id' => $variation_id,
			'_apex_booking_user_id'      => $user_id,
			'_apex_booking_name'         => $name,
			'_apex_booking_email'        => $email,
			'_apex_booking_phone'        => $phone,
			'_apex_booking_date'         => $preferred_date,
			'_apex_booking_time_slot'    => $time_slot,
			'_apex_booking_type'         => $booking_type,
			'_apex_booking_notes'        => $notes,
		);

		foreach ( $meta_payload as $meta_key => $meta_value ) {
			update_post_meta( $booking_id, $meta_key, $meta_value );
		}

		$vehicle_title = $this->resolve_vehicle_title( $product_id, $variation_id );

		$booking_data = array(
			'id'             => $booking_id,
			'reference'      => $reference,
			'status'         => 'pending',
			'booking_type'   => $booking_type,
			'product_id'     => $product_id,
			'variation_id'   => $variation_id,
			'vehicle_title'  => $vehicle_title,
			'preferred_date' => $preferred_date,
			'time_slot'      => $time_slot,
			'name'           => $name,
			'email'          => $email,
			'phone'          => $phone,
			'notes'          => $notes,
			'linked_account' => $user_id > 0,
		);

		/**
		 * Fires after a VIP booking is created via the REST API.
		 *
		 * @param int                  $booking_id   Booking post ID.
		 * @param array<string, mixed> $booking_data Normalized booking payload.
		 */
		do_action( 'apex_motors_core_vip_booking_created', $booking_id, $booking_data );

		return new \WP_REST_Response(
			array(
				'success' => true,
				'booking' => array(
					'id'             => $booking_id,
					'reference'      => $reference,
					'status'         => 'pending',
					'booking_type'   => $booking_type,
					'product_id'     => $product_id,
					'variation_id'   => $variation_id,
					'vehicle_title'  => $vehicle_title,
					'preferred_date' => $preferred_date,
					'time_slot'      => $time_slot,
					'linked_account' => $user_id > 0,
				),
				'message' => sprintf(
					/* translators: %s: VIP booking reference code */
					__( 'Your VIP appointment request (%s) has been received. Our concierge will confirm shortly.', 'apex-motors-core' ),
					$reference
				),
			),
			201
		);
	}

	/**
	 * Send non-blocking client confirmation and concierge alert emails.
	 * Failures in local XAMPP without SMTP never abort the HTTP 201 response.
	 *
	 * @param int                  $booking_id   Booking post ID.
	 * @param array<string, mixed> $booking_data Normalized booking payload.
	 */
	public function send_booking_notifications( int $booking_id, array $booking_data ): void {
		$reference     = (string) ( $booking_data['reference'] ?? Vip_Booking_CPT::format_reference( $booking_id ) );
		$client_name   = (string) ( $booking_data['name'] ?? '' );
		$client_email  = sanitize_email( (string) ( $booking_data['email'] ?? '' ) );
		$client_phone  = (string) ( $booking_data['phone'] ?? '' );
		$vehicle_title = (string) ( $booking_data['vehicle_title'] ?? '' );
		$type_label    = Vip_Booking_CPT::get_type_label( (string) ( $booking_data['booking_type'] ?? 'private_viewing' ) );
		$date          = (string) ( $booking_data['preferred_date'] ?? '' );
		$slot          = (string) ( $booking_data['time_slot'] ?? '' );
		$notes         = (string) ( $booking_data['notes'] ?? '' );

		// 1. Client acknowledgment email.
		if ( is_email( $client_email ) ) {
			$client_subject = sprintf(
				/* translators: %s: VIP booking reference */
				__( 'Apex Motors — VIP Appointment Request Received (%s)', 'apex-motors-core' ),
				$reference
			);

			$client_body = sprintf(
				/* translators: 1: client name, 2: reference, 3: type, 4: vehicle, 5: date, 6: slot */
				__( "Dear %1\$s,\n\nThank you for scheduling with Apex Motors. Your request is currently Pending Showroom Confirmation.\n\nReference: %2\$s\nAppointment Type: %3\$s\nVehicle: %4\$s\nPreferred Date: %5\$s\nTime Slot: %6\$s\n\nOur showroom concierge will contact you shortly to confirm your private session.\n\nWarm regards,\nApex Motors Showroom", 'apex-motors-core' ),
				$client_name,
				$reference,
				$type_label,
				'' !== $vehicle_title ? $vehicle_title : __( 'General Concierge Consultation', 'apex-motors-core' ),
				$date,
				$slot
			);

			$sent_client = wp_mail( $client_email, $client_subject, $client_body );
			if ( ! $sent_client && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( sprintf( '[Apex Motors] Client booking receipt email could not be sent for %s (non-blocking).', $reference ) );
			}
		}

		// 2. Concierge / admin alert email (reads apex_motors_core_settings['concierge_email'] with admin_email fallback).
		$concierge_email = $this->get_concierge_email();
		if ( is_email( $concierge_email ) ) {
			$admin_link = admin_url( 'post.php?post=' . absint( $booking_id ) . '&action=edit' );
			$admin_subj = sprintf(
				/* translators: 1: reference, 2: client name */
				__( '[Apex Motors] New VIP Booking %1$s — %2$s', 'apex-motors-core' ),
				$reference,
				$client_name
			);

			$admin_body = sprintf(
				"New VIP Booking Submitted:\n\nReference: %s\nType: %s\nVehicle: %s\nDate & Slot: %s (%s)\nClient: %s\nEmail: %s\nPhone: %s\nNotes: %s\n\nManage in WP Admin: %s",
				$reference,
				$type_label,
				'' !== $vehicle_title ? $vehicle_title : 'General Concierge Consultation',
				$date,
				$slot,
				$client_name,
				$client_email,
				$client_phone,
				'' !== $notes ? $notes : '(None)',
				$admin_link
			);

			$sent_admin = wp_mail( $concierge_email, $admin_subj, $admin_body );
			if ( ! $sent_admin && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
				error_log( sprintf( '[Apex Motors] Concierge alert email could not be sent for %s (non-blocking).', $reference ) );
			}
		}
	}

	/**
	 * Check whether an active (pending or confirmed) booking already exists for the same client slot.
	 *
	 * @param string $email          Sanitized email.
	 * @param string $preferred_date YYYY-MM-DD date.
	 * @param string $time_slot      Time slot string.
	 * @return bool
	 */
	private function has_duplicate_booking( string $email, string $preferred_date, string $time_slot ): bool {
		$query = new \WP_Query(
			array(
				'post_type'              => Vip_Booking_CPT::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => array(
					'relation' => 'AND',
					array(
						'key'     => '_apex_booking_status',
						'value'   => array( 'pending', 'confirmed' ),
						'compare' => 'IN',
					),
					array(
						'key'   => '_apex_booking_email',
						'value' => $email,
					),
					array(
						'key'   => '_apex_booking_date',
						'value' => $preferred_date,
					),
					array(
						'key'   => '_apex_booking_time_slot',
						'value' => $time_slot,
					),
				),
			)
		);

		return $query->have_posts();
	}

	/**
	 * Resolve concierge recipient email from apex_motors_core_settings with admin_email fallback.
	 *
	 * @return string
	 */
	private function get_concierge_email(): string {
		$settings = array();
		if ( class_exists( '\\ApexMotors\\Settings\\Settings_Page' ) && method_exists( '\\ApexMotors\\Settings\\Settings_Page', 'get_settings' ) ) {
			$loaded = \ApexMotors\Settings\Settings_Page::get_settings();
			if ( is_array( $loaded ) ) {
				$settings = $loaded;
			}
		} else {
			$loaded = get_option( Vip_Booking_CPT::OPTION_KEY, array() );
			if ( is_array( $loaded ) ) {
				$settings = $loaded;
			}
		}

		$configured = isset( $settings['concierge_email'] ) ? sanitize_email( (string) $settings['concierge_email'] ) : '';
		if ( is_email( $configured ) ) {
			return $configured;
		}

		return sanitize_email( (string) get_option( 'admin_email', '' ) );
	}

	/**
	 * Build a display title for the requested vehicle and optional trim/color variation.
	 *
	 * @param int $product_id   Parent product ID.
	 * @param int $variation_id Optional variation ID.
	 * @return string
	 */
	private function resolve_vehicle_title( int $product_id, int $variation_id ): string {
		if ( $product_id <= 0 ) {
			return '';
		}

		$title = (string) get_the_title( $product_id );
		if ( $variation_id > 0 && function_exists( 'wc_get_product' ) ) {
			$variation = wc_get_product( $variation_id );
			if ( $variation instanceof \WC_Product_Variation ) {
				$attributes = array_values( array_filter( $variation->get_attributes() ) );
				if ( ! empty( $attributes ) ) {
					return $title . ' — ' . implode( ' / ', $attributes );
				}
			}
		}

		return $title;
	}

	/**
	 * Safely extract a scalar request parameter as string (prevents array-to-string warnings).
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @param string           $key     Parameter name.
	 * @return string
	 */
	private static function get_string_param( \WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );
		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Multibyte-safe string length helper.
	 *
	 * @param string $value Input string.
	 * @return int
	 */
	private static function str_length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}
}
