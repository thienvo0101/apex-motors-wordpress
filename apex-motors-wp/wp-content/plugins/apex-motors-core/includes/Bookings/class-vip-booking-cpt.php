<?php
/**
 * Custom Post Type and meta schema registration for VIP Showroom Bookings.
 *
 * @package ApexMotors\Bookings
 */

declare(strict_types=1);

namespace ApexMotors\Bookings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the non-public apex_vip_booking CPT and its 11 canonical meta keys.
 */
final class Vip_Booking_CPT {

	public const POST_TYPE  = 'apex_vip_booking';
	public const OPTION_KEY = 'apex_motors_core_settings';

	/**
	 * Canonical VIP booking workflow statuses.
	 *
	 * @var string[]
	 */
	public const ALLOWED_STATUSES = array(
		'pending',
		'confirmed',
		'completed',
		'cancelled',
	);

	/**
	 * Canonical VIP appointment types.
	 *
	 * @var string[]
	 */
	public const ALLOWED_TYPES = array(
		'private_viewing',
		'test_drive',
		'concierge_consult',
	);

	/**
	 * Canonical default showroom time slots.
	 *
	 * @var string[]
	 */
	public const DEFAULT_TIME_SLOTS = array(
		'09:00-10:30',
		'11:00-12:30',
		'14:00-15:30',
		'16:00-17:30',
	);

	/**
	 * Register CPT and post meta initialization hooks.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_post_type' ), 10 );
		add_action( 'init', array( $this, 'register_meta_fields' ), 11 );
	}

	/**
	 * Register the non-public apex_vip_booking CPT (show_in_rest disabled to prevent PII leaks).
	 */
	public function register_post_type(): void {
		$labels = array(
			'name'               => _x( 'VIP Bookings', 'post type general name', 'apex-motors-core' ),
			'singular_name'      => _x( 'VIP Booking', 'post type singular name', 'apex-motors-core' ),
			'menu_name'          => _x( 'VIP Bookings', 'admin menu', 'apex-motors-core' ),
			'add_new'            => _x( 'Add Booking', 'vip booking', 'apex-motors-core' ),
			'add_new_item'       => __( 'Add New VIP Booking', 'apex-motors-core' ),
			'edit_item'          => __( 'Edit VIP Booking', 'apex-motors-core' ),
			'new_item'           => __( 'New VIP Booking', 'apex-motors-core' ),
			'view_item'          => __( 'View VIP Booking', 'apex-motors-core' ),
			'search_items'       => __( 'Search VIP Bookings', 'apex-motors-core' ),
			'not_found'          => __( 'No VIP bookings found.', 'apex-motors-core' ),
			'not_found_in_trash' => __( 'No VIP bookings found in Trash.', 'apex-motors-core' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'menu_position'       => 56,
				'menu_icon'           => 'dashicons-calendar-alt',
				'supports'            => array( 'title' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'          => 'manage_woocommerce',
					'read_post'          => 'manage_woocommerce',
					'delete_post'        => 'manage_woocommerce',
					'edit_posts'         => 'manage_woocommerce',
					'edit_others_posts'  => 'manage_woocommerce',
					'publish_posts'      => 'manage_woocommerce',
					'read_private_posts' => 'manage_woocommerce',
					'delete_posts'       => 'manage_woocommerce',
					'create_posts'       => 'manage_woocommerce',
				),
			)
		);
	}

	/**
	 * Register all 11 canonical _apex_booking_* post meta keys with strict sanitization.
	 */
	public function register_meta_fields(): void {
		$auth_callback = static function (): bool {
			return current_user_can( 'manage_woocommerce' );
		};

		$string_fields = array(
			'_apex_booking_status'    => array( __CLASS__, 'sanitize_status' ),
			'_apex_booking_name'      => 'sanitize_text_field',
			'_apex_booking_email'     => 'sanitize_email',
			'_apex_booking_phone'     => 'sanitize_text_field',
			'_apex_booking_date'      => 'sanitize_text_field',
			'_apex_booking_time_slot' => 'sanitize_text_field',
			'_apex_booking_type'      => array( __CLASS__, 'sanitize_type' ),
			'_apex_booking_notes'     => 'sanitize_textarea_field',
		);

		foreach ( $string_fields as $meta_key => $sanitize_callback ) {
			register_post_meta(
				self::POST_TYPE,
				$meta_key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => false,
					'sanitize_callback' => $sanitize_callback,
					'auth_callback'     => $auth_callback,
				)
			);
		}

		$integer_fields = array(
			'_apex_booking_product_id',
			'_apex_booking_variation_id',
			'_apex_booking_user_id',
		);

		foreach ( $integer_fields as $meta_key ) {
			register_post_meta(
				self::POST_TYPE,
				$meta_key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => false,
					'sanitize_callback' => 'absint',
					'auth_callback'     => $auth_callback,
				)
			);
		}
	}

	/**
	 * Sanitize booking status strictly against the 4-state allowlist.
	 *
	 * @param mixed $value Raw status value.
	 * @return string
	 */
	public static function sanitize_status( $value ): string {
		$status = sanitize_key( (string) $value );
		return in_array( $status, self::ALLOWED_STATUSES, true ) ? $status : 'pending';
	}

	/**
	 * Sanitize booking type strictly against the 3-type allowlist.
	 *
	 * @param mixed $value Raw type value.
	 * @return string
	 */
	public static function sanitize_type( $value ): string {
		$type = sanitize_key( (string) $value );
		return in_array( $type, self::ALLOWED_TYPES, true ) ? $type : 'private_viewing';
	}

	/**
	 * Format canonical VIP booking reference code (APX-VIP-%05d).
	 *
	 * @param int $booking_id Post ID of the booking.
	 * @return string
	 */
	public static function format_reference( int $booking_id ): string {
		return sprintf( 'APX-VIP-%05d', absint( $booking_id ) );
	}

	/**
	 * Return human-readable English label for a booking status.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function get_status_label( string $status ): string {
		$labels = array(
			'pending'   => __( 'Pending', 'apex-motors-core' ),
			'confirmed' => __( 'Confirmed', 'apex-motors-core' ),
			'completed' => __( 'Completed', 'apex-motors-core' ),
			'cancelled' => __( 'Cancelled', 'apex-motors-core' ),
		);

		return $labels[ $status ] ?? __( 'Pending', 'apex-motors-core' );
	}

	/**
	 * Return human-readable English label for a booking type.
	 *
	 * @param string $type Booking type slug.
	 * @return string
	 */
	public static function get_type_label( string $type ): string {
		$labels = array(
			'private_viewing'   => __( 'Private Viewing', 'apex-motors-core' ),
			'test_drive'        => __( 'Test Drive', 'apex-motors-core' ),
			'concierge_consult' => __( 'Concierge Consultation', 'apex-motors-core' ),
		);

		return $labels[ $type ] ?? __( 'Private Viewing', 'apex-motors-core' );
	}

	/**
	 * Fetch active allowed booking time slots from showroom settings with canonical defaults.
	 *
	 * @return string[]
	 */
	public static function get_allowed_time_slots(): array {
		$settings = array();
		if ( class_exists( '\\ApexMotors\\Settings\\Settings_Page' ) && method_exists( '\\ApexMotors\\Settings\\Settings_Page', 'get_settings' ) ) {
			$loaded = \ApexMotors\Settings\Settings_Page::get_settings();
			if ( is_array( $loaded ) ) {
				$settings = $loaded;
			}
		} else {
			$loaded = get_option( self::OPTION_KEY, array() );
			if ( is_array( $loaded ) ) {
				$settings = $loaded;
			}
		}

		if ( ! empty( $settings['booking_time_slots'] ) && is_array( $settings['booking_time_slots'] ) ) {
			$clean = array_values(
				array_filter(
					array_map( 'sanitize_text_field', $settings['booking_time_slots'] )
				)
			);
			if ( ! empty( $clean ) ) {
				return $clean;
			}
		}

		return self::DEFAULT_TIME_SLOTS;
	}
}
