<?php
/**
 * Vehicle technical specification and deposit metadata schema plus
 * WooCommerce Product Data "Apex Vehicle Specs" admin tab and variation override.
 *
 * @package ApexMotors\Catalog
 */

declare(strict_types=1);

namespace ApexMotors\Catalog;

defined( 'ABSPATH' ) || exit;

final class Vehicle_Meta {

	public const META_DEPOSIT_AMOUNT  = '_apex_deposit_amount';
	public const META_ENGINE          = '_apex_engine';
	public const META_HORSEPOWER      = '_apex_horsepower';
	public const META_TORQUE          = '_apex_torque';
	public const META_ZERO_TO_HUNDRED = '_apex_zero_to_hundred';
	public const META_TOP_SPEED       = '_apex_top_speed';
	public const META_TRANSMISSION    = '_apex_transmission';
	public const META_DRIVETRAIN      = '_apex_drivetrain';
	public const META_CURB_WEIGHT     = '_apex_curb_weight';
	public const META_MODEL_YEAR      = '_apex_model_year';
	public const META_HERO_VIDEO_URL  = '_apex_hero_video_url';

	private const NONCE_ACTION = 'apex_motors_core_save_vehicle_meta';
	private const NONCE_NAME   = 'apex_vehicle_meta_nonce';

	/**
	 * Complete canonical list of all 11 brand-new vehicle meta keys.
	 *
	 * @var string[]
	 */
	public const ALL_KEYS = array(
		self::META_DEPOSIT_AMOUNT,
		self::META_ENGINE,
		self::META_HORSEPOWER,
		self::META_TORQUE,
		self::META_ZERO_TO_HUNDRED,
		self::META_TOP_SPEED,
		self::META_TRANSMISSION,
		self::META_DRIVETRAIN,
		self::META_CURB_WEIGHT,
		self::META_MODEL_YEAR,
		self::META_HERO_VIDEO_URL,
	);

	/**
	 * Register meta definitions, WooCommerce Product Data panel hooks, and cache invalidation.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta_fields' ), 20 );
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_data_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_data_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ), 20 );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'render_variation_deposit_field' ), 20, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'save_variation_deposit_meta' ), 20, 2 );

		// Invalidate cached showroom filter bounds whenever a product is modified or removed.
		add_action( 'woocommerce_process_product_meta', array( self::class, 'flush_catalog_bounds_cache' ), 99, 1 );
		add_action( 'woocommerce_update_product', array( self::class, 'flush_catalog_bounds_cache' ), 99, 1 );
		add_action( 'save_post_product', array( self::class, 'flush_catalog_bounds_cache' ), 99, 1 );
		add_action( 'trashed_post', array( self::class, 'flush_catalog_bounds_cache' ), 10, 1 );
		add_action( 'deleted_post', array( self::class, 'flush_catalog_bounds_cache' ), 10, 2 );
	}

	/**
	 * Register all 11 _apex_* post meta keys on product (and deposit override on product_variation).
	 */
	public function register_meta_fields(): void {
		$auth_callback = static function ( bool $allowed, string $meta_key, int $object_id ): bool {
			return current_user_can( 'edit_post', $object_id );
		};

		$schema = array(
			self::META_DEPOSIT_AMOUNT  => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( self::class, 'sanitize_deposit_amount' ),
			),
			self::META_ENGINE          => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn ( mixed $val ): string => self::sanitize_limited_text( $val, 120 ),
			),
			self::META_HORSEPOWER      => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => static fn ( mixed $val ): int => self::sanitize_bounded_int( $val, 1, 3000 ),
			),
			self::META_TORQUE          => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => static fn ( mixed $val ): int => self::sanitize_bounded_int( $val, 1, 5000 ),
			),
			self::META_ZERO_TO_HUNDRED => array(
				'type'              => 'string',
				'default'           => '0.00',
				'sanitize_callback' => array( self::class, 'sanitize_zero_to_hundred' ),
			),
			self::META_TOP_SPEED       => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => static fn ( mixed $val ): int => self::sanitize_bounded_int( $val, 100, 600 ),
			),
			self::META_TRANSMISSION    => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn ( mixed $val ): string => self::sanitize_limited_text( $val, 100 ),
			),
			self::META_DRIVETRAIN      => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn ( mixed $val ): string => self::sanitize_limited_text( $val, 80 ),
			),
			self::META_CURB_WEIGHT     => array(
				'type'              => 'integer',
				'default'           => 0,
				'sanitize_callback' => static fn ( mixed $val ): int => self::sanitize_bounded_int( $val, 100, 4000 ),
			),
			self::META_MODEL_YEAR      => array(
				'type'              => 'integer',
				'default'           => self::default_model_year(),
				'sanitize_callback' => array( self::class, 'sanitize_model_year' ),
			),
			self::META_HERO_VIDEO_URL  => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => array( self::class, 'sanitize_hero_video_url' ),
			),
		);

		foreach ( $schema as $meta_key => $config ) {
			register_post_meta(
				'product',
				$meta_key,
				array(
					'type'              => $config['type'],
					'single'            => true,
					'default'           => $config['default'],
					'show_in_rest'      => false,
					'sanitize_callback' => $config['sanitize_callback'],
					'auth_callback'     => $auth_callback,
				)
			);
		}

		// Optional variation-level reservation deposit override.
		register_post_meta(
			'product_variation',
			self::META_DEPOSIT_AMOUNT,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => false,
				'sanitize_callback' => array( self::class, 'sanitize_deposit_amount' ),
				'auth_callback'     => $auth_callback,
			)
		);
	}

	/**
	 * Append the Apex Vehicle Specs tab to WooCommerce's Product Data metabox.
	 *
	 * @param array<string, array<string, mixed>> $tabs Existing tabs.
	 * @return array<string, array<string, mixed>>
	 */
	public function add_product_data_tab( array $tabs ): array {
		$tabs['apex_vehicle_specs'] = array(
			'label'    => __( 'Apex Vehicle Specs', 'apex-motors-core' ),
			'target'   => 'apex_vehicle_specs_data',
			'class'    => array( 'show_if_variable', 'show_if_simple' ),
			'priority' => 25,
		);

		return $tabs;
	}

	/**
	 * Render the Apex Vehicle Specs panel grouped into Reservation/Model Info
	 * and Performance & Technical Specifications.
	 */
	public function render_product_data_panel(): void {
		global $post;

		if ( ! $post instanceof \WP_Post ) {
			return;
		}

		$product_id  = (int) $post->ID;
		$deposit_raw = (string) get_post_meta( $product_id, self::META_DEPOSIT_AMOUNT, true );
		$model_year  = absint( get_post_meta( $product_id, self::META_MODEL_YEAR, true ) );
		if ( 0 === $model_year ) {
			$model_year = self::default_model_year();
		}
		?>
		<div id="apex_vehicle_specs_data" class="panel woocommerce_options_panel hidden">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Reservation & Model Info (Brand-New Inventory)', 'apex-motors-core' ); ?></strong></p>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => self::META_DEPOSIT_AMOUNT,
						'label'             => __( 'Reservation Deposit (USD)', 'apex-motors-core' ),
						'placeholder'       => __( 'Leave blank for global default ($5,000 / $1,500)', 'apex-motors-core' ),
						'desc_tip'          => true,
						'description'       => __( 'Optional per-model deposit amount in USD (0–500,000). Leave empty to inherit the showroom category default.', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => $deposit_raw,
						'custom_attributes' => array(
							'min'  => '0',
							'max'  => '500000',
							'step' => '0.01',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_MODEL_YEAR,
						'label'             => __( 'Model Year', 'apex-motors-core' ),
						'desc_tip'          => true,
						'description'       => __( 'Brand-new factory model year (2018–2035).', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => (string) $model_year,
						'custom_attributes' => array(
							'min'  => '2018',
							'max'  => '2035',
							'step' => '1',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_HERO_VIDEO_URL,
						'label'       => __( 'Hero Video URL (Optional)', 'apex-motors-core' ),
						'placeholder' => 'https://example.com/wp-content/uploads/showcase-loop.mp4',
						'desc_tip'    => true,
						'description' => __( 'Optional direct .mp4 or .webm ambient loop URL for the single vehicle hero banner.', 'apex-motors-core' ),
						'type'        => 'url',
						'value'       => (string) get_post_meta( $product_id, self::META_HERO_VIDEO_URL, true ),
					)
				);
				?>
			</div>

			<div class="options_group">
				<p class="form-field"><strong><?php esc_html_e( 'Performance & Technical Specifications', 'apex-motors-core' ); ?></strong></p>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => self::META_ENGINE,
						'label'             => __( 'Engine / Powertrain', 'apex-motors-core' ),
						'placeholder'       => __( 'e.g. 3.0L Twin-Turbo V6 Plug-In Hybrid', 'apex-motors-core' ),
						'value'             => (string) get_post_meta( $product_id, self::META_ENGINE, true ),
						'custom_attributes' => array( 'maxlength' => '120' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_HORSEPOWER,
						'label'             => __( 'Horsepower (HP)', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => self::format_numeric_field_value( get_post_meta( $product_id, self::META_HORSEPOWER, true ) ),
						'custom_attributes' => array(
							'min'  => '1',
							'max'  => '3000',
							'step' => '1',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_TORQUE,
						'label'             => __( 'Torque (Nm)', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => self::format_numeric_field_value( get_post_meta( $product_id, self::META_TORQUE, true ) ),
						'custom_attributes' => array(
							'min'  => '1',
							'max'  => '5000',
							'step' => '1',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_ZERO_TO_HUNDRED,
						'label'             => __( '0–100 km/h (seconds)', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => self::format_numeric_field_value( get_post_meta( $product_id, self::META_ZERO_TO_HUNDRED, true ) ),
						'custom_attributes' => array(
							'min'  => '0.5',
							'max'  => '15.0',
							'step' => '0.01',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_TOP_SPEED,
						'label'             => __( 'Top Speed (km/h)', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => self::format_numeric_field_value( get_post_meta( $product_id, self::META_TOP_SPEED, true ) ),
						'custom_attributes' => array(
							'min'  => '100',
							'max'  => '600',
							'step' => '1',
						),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_TRANSMISSION,
						'label'             => __( 'Transmission', 'apex-motors-core' ),
						'placeholder'       => __( 'e.g. 8-Speed Dual-Clutch (DCT)', 'apex-motors-core' ),
						'value'             => (string) get_post_meta( $product_id, self::META_TRANSMISSION, true ),
						'custom_attributes' => array( 'maxlength' => '100' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_DRIVETRAIN,
						'label'             => __( 'Drivetrain', 'apex-motors-core' ),
						'placeholder'       => __( 'e.g. RWD, AWD (e-4WD), Chain Drive', 'apex-motors-core' ),
						'value'             => (string) get_post_meta( $product_id, self::META_DRIVETRAIN, true ),
						'custom_attributes' => array( 'maxlength' => '80' ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'                => self::META_CURB_WEIGHT,
						'label'             => __( 'Curb Weight (kg)', 'apex-motors-core' ),
						'type'              => 'number',
						'value'             => self::format_numeric_field_value( get_post_meta( $product_id, self::META_CURB_WEIGHT, true ) ),
						'custom_attributes' => array(
							'min'  => '100',
							'max'  => '4000',
							'step' => '1',
						),
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Validate, sanitize, and save all 11 vehicle meta keys on WooCommerce product save.
	 *
	 * @param int $post_id Product post ID.
	 */
	public function save_product_meta( int $post_id ): void {
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_NAME ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		// Deposit amount: empty string clears override so global category default applies.
		if ( isset( $_POST[ self::META_DEPOSIT_AMOUNT ] ) ) {
			$deposit = self::sanitize_deposit_amount( wp_unslash( $_POST[ self::META_DEPOSIT_AMOUNT ] ) );
			if ( '' === $deposit ) {
				delete_post_meta( $post_id, self::META_DEPOSIT_AMOUNT );
			} else {
				update_post_meta( $post_id, self::META_DEPOSIT_AMOUNT, $deposit );
			}
		}

		if ( isset( $_POST[ self::META_ENGINE ] ) ) {
			update_post_meta(
				$post_id,
				self::META_ENGINE,
				self::sanitize_limited_text( wp_unslash( $_POST[ self::META_ENGINE ] ), 120 )
			);
		}

		if ( isset( $_POST[ self::META_HORSEPOWER ] ) ) {
			update_post_meta(
				$post_id,
				self::META_HORSEPOWER,
				self::sanitize_bounded_int( wp_unslash( $_POST[ self::META_HORSEPOWER ] ), 1, 3000 )
			);
		}

		if ( isset( $_POST[ self::META_TORQUE ] ) ) {
			update_post_meta(
				$post_id,
				self::META_TORQUE,
				self::sanitize_bounded_int( wp_unslash( $_POST[ self::META_TORQUE ] ), 1, 5000 )
			);
		}

		if ( isset( $_POST[ self::META_ZERO_TO_HUNDRED ] ) ) {
			update_post_meta(
				$post_id,
				self::META_ZERO_TO_HUNDRED,
				self::sanitize_zero_to_hundred( wp_unslash( $_POST[ self::META_ZERO_TO_HUNDRED ] ) )
			);
		}

		if ( isset( $_POST[ self::META_TOP_SPEED ] ) ) {
			update_post_meta(
				$post_id,
				self::META_TOP_SPEED,
				self::sanitize_bounded_int( wp_unslash( $_POST[ self::META_TOP_SPEED ] ), 100, 600 )
			);
		}

		if ( isset( $_POST[ self::META_TRANSMISSION ] ) ) {
			update_post_meta(
				$post_id,
				self::META_TRANSMISSION,
				self::sanitize_limited_text( wp_unslash( $_POST[ self::META_TRANSMISSION ] ), 100 )
			);
		}

		if ( isset( $_POST[ self::META_DRIVETRAIN ] ) ) {
			update_post_meta(
				$post_id,
				self::META_DRIVETRAIN,
				self::sanitize_limited_text( wp_unslash( $_POST[ self::META_DRIVETRAIN ] ), 80 )
			);
		}

		if ( isset( $_POST[ self::META_CURB_WEIGHT ] ) ) {
			update_post_meta(
				$post_id,
				self::META_CURB_WEIGHT,
				self::sanitize_bounded_int( wp_unslash( $_POST[ self::META_CURB_WEIGHT ] ), 100, 4000 )
			);
		}

		if ( isset( $_POST[ self::META_MODEL_YEAR ] ) ) {
			update_post_meta(
				$post_id,
				self::META_MODEL_YEAR,
				self::sanitize_model_year( wp_unslash( $_POST[ self::META_MODEL_YEAR ] ) )
			);
		}

		if ( isset( $_POST[ self::META_HERO_VIDEO_URL ] ) ) {
			$video_url = self::sanitize_hero_video_url( wp_unslash( $_POST[ self::META_HERO_VIDEO_URL ] ) );
			if ( '' === $video_url ) {
				delete_post_meta( $post_id, self::META_HERO_VIDEO_URL );
			} else {
				update_post_meta( $post_id, self::META_HERO_VIDEO_URL, $video_url );
			}
		}
	}

	/**
	 * Render optional per-variation reservation deposit override inside WooCommerce variation pricing UI.
	 *
	 * @param int                   $loop           Variation loop index.
	 * @param array<string, mixed>  $variation_data Variation meta array.
	 * @param \WP_Post              $variation      Variation post object.
	 */
	public function render_variation_deposit_field( int $loop, array $variation_data, \WP_Post $variation ): void {
		$value = (string) get_post_meta( (int) $variation->ID, self::META_DEPOSIT_AMOUNT, true );

		woocommerce_wp_text_input(
			array(
				'id'                => 'apex_variation_deposit_amount_' . $loop,
				'name'              => 'apex_variation_deposit_amount[' . $loop . ']',
				'label'             => __( 'Variation Deposit Override (USD)', 'apex-motors-core' ),
				'placeholder'       => __( 'Inherit parent model deposit', 'apex-motors-core' ),
				'desc_tip'          => true,
				'description'       => __( 'Optional reservation deposit override in USD for this specific trim/color variation.', 'apex-motors-core' ),
				'value'             => $value,
				'type'              => 'number',
				'wrapper_class'     => 'form-row form-row-full',
				'custom_attributes' => array(
					'min'  => '0',
					'max'  => '500000',
					'step' => '0.01',
				),
			)
		);
	}

	/**
	 * Save optional variation-level _apex_deposit_amount meta.
	 *
	 * @param int $variation_id Variation post ID.
	 * @param int $loop         Variation loop index.
	 */
	public function save_variation_deposit_meta( int $variation_id, int $loop ): void {
		if ( ! current_user_can( 'edit_post', $variation_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by WooCommerce prior to woocommerce_save_product_variation.
		if ( ! isset( $_POST['apex_variation_deposit_amount'] ) || ! is_array( $_POST['apex_variation_deposit_amount'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! array_key_exists( $loop, $_POST['apex_variation_deposit_amount'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw     = wp_unslash( $_POST['apex_variation_deposit_amount'][ $loop ] );
		$deposit = self::sanitize_deposit_amount( $raw );

		if ( '' === $deposit ) {
			delete_post_meta( $variation_id, self::META_DEPOSIT_AMOUNT );
			return;
		}

		update_post_meta( $variation_id, self::META_DEPOSIT_AMOUNT, $deposit );
	}

	/**
	 * Retrieve all 11 sanitized vehicle specifications for a given product ID.
	 *
	 * @param int $product_id WooCommerce product post ID.
	 * @return array<string, mixed>
	 */
	public static function get_specs( int $product_id ): array {
		$deposit_raw = get_post_meta( $product_id, self::META_DEPOSIT_AMOUNT, true );
		$deposit_val = ( is_numeric( $deposit_raw ) && (float) $deposit_raw > 0 )
			? round( (float) $deposit_raw, 2 )
			: null;

		$year = absint( get_post_meta( $product_id, self::META_MODEL_YEAR, true ) );
		if ( $year < 2018 || $year > 2035 ) {
			$year = self::default_model_year();
		}

		return array(
			'deposit_amount'  => $deposit_val,
			'engine'          => (string) get_post_meta( $product_id, self::META_ENGINE, true ),
			'horsepower'      => absint( get_post_meta( $product_id, self::META_HORSEPOWER, true ) ),
			'torque'          => absint( get_post_meta( $product_id, self::META_TORQUE, true ) ),
			'zero_to_hundred' => round( (float) get_post_meta( $product_id, self::META_ZERO_TO_HUNDRED, true ), 2 ),
			'top_speed'       => absint( get_post_meta( $product_id, self::META_TOP_SPEED, true ) ),
			'transmission'    => (string) get_post_meta( $product_id, self::META_TRANSMISSION, true ),
			'drivetrain'      => (string) get_post_meta( $product_id, self::META_DRIVETRAIN, true ),
			'curb_weight'     => absint( get_post_meta( $product_id, self::META_CURB_WEIGHT, true ) ),
			'model_year'      => $year,
			'hero_video_url'  => (string) get_post_meta( $product_id, self::META_HERO_VIDEO_URL, true ),
		);
	}

	/**
	 * Invalidate cached showroom filter facets/bounds transient when a product changes.
	 *
	 * @param int   $post_id Optional post ID from lifecycle hook.
	 * @param mixed $post    Optional deleted/saved post object.
	 */
	public static function flush_catalog_bounds_cache( int $post_id = 0, mixed $post = null ): void {
		if ( $post instanceof \WP_Post && 'product' !== $post->post_type ) {
			return;
		}

		if ( $post_id > 0 && ! ( $post instanceof \WP_Post ) ) {
			$post_type = get_post_type( $post_id );
			if ( is_string( $post_type ) && 'product' !== $post_type ) {
				return;
			}
		}

		delete_transient( 'apex_motors_catalog_bounds' );
	}

	/**
	 * Sanitize optional USD deposit amount ('%.2f' or empty string when blank/zero).
	 *
	 * @param mixed $value Raw deposit input.
	 * @return string
	 */
	public static function sanitize_deposit_amount( mixed $value ): string {
		$trimmed = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return '';
		}

		$amount = round( (float) $trimmed, 2 );
		if ( $amount <= 0.0 ) {
			return '';
		}

		$clamped = min( 500000.0, max( 0.0, $amount ) );

		return sprintf( '%.2f', $clamped );
	}

	/**
	 * Sanitize bounded positive integer specification (0 when blank/zero; clamped when positive).
	 *
	 * @param mixed $value Raw numeric input.
	 * @param int   $min   Inclusive lower bound when positive.
	 * @param int   $max   Inclusive upper bound.
	 * @return int
	 */
	public static function sanitize_bounded_int( mixed $value, int $min, int $max ): int {
		$trimmed = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return 0;
		}

		$int_val = absint( round( (float) $trimmed ) );
		if ( 0 === $int_val ) {
			return 0;
		}

		return min( $max, max( $min, $int_val ) );
	}

	/**
	 * Sanitize 0-100 km/h sprint time in seconds as a formatted decimal string
	 * ('0.00' when blank/zero, else clamped to '0.50'-'15.00').
	 *
	 * Returning a string prevents infinite recursion in WC_Post_Data::update_post_metadata()
	 * when WooCommerce converts float post meta on products back into strings.
	 *
	 * @param mixed $value Raw sprint time input.
	 * @return string
	 */
	public static function sanitize_zero_to_hundred( mixed $value ): string {
		$trimmed = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return '0.00';
		}

		$float_val = round( (float) $trimmed, 2 );
		if ( $float_val <= 0.0 ) {
			return '0.00';
		}

		$clamped = min( 15.0, max( 0.5, $float_val ) );

		return sprintf( '%.2f', $clamped );
	}

	/**
	 * Sanitize brand-new model year strictly within 2018-2035.
	 *
	 * @param mixed $value Raw model year input.
	 * @return int
	 */
	public static function sanitize_model_year( mixed $value ): int {
		$year = absint( is_scalar( $value ) ? (string) $value : '0' );
		if ( 0 === $year ) {
			return self::default_model_year();
		}

		return min( 2035, max( 2018, $year ) );
	}

	/**
	 * Sanitize optional hero showcase video URL (HTTP/HTTPS .mp4 or .webm only).
	 *
	 * @param mixed $value Raw URL input.
	 * @return string
	 */
	public static function sanitize_hero_video_url( mixed $value ): string {
		$raw = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $raw ) {
			return '';
		}

		$url = esc_url_raw( $raw, array( 'http', 'https' ) );
		if ( '' === $url ) {
			return '';
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );
		if ( ! is_string( $path ) || ! preg_match( '/\.(mp4|webm)$/i', $path ) ) {
			return '';
		}

		return $url;
	}

	/**
	 * Sanitize single-line text meta clamped to a maximum UTF-8 character count.
	 *
	 * @param mixed $value      Raw text input.
	 * @param int   $max_length Maximum UTF-8 characters.
	 * @return string
	 */
	public static function sanitize_limited_text( mixed $value, int $max_length ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}

		$clean = sanitize_text_field( (string) $value );

		return mb_substr( $clean, 0, $max_length );
	}

	/**
	 * Compute the default current brand-new model year clamped to 2018-2035.
	 *
	 * @return int
	 */
	private static function default_model_year(): int {
		return min( 2035, max( 2018, (int) gmdate( 'Y' ) ) );
	}

	/**
	 * Format numeric meta for admin inputs so stored 0 renders blank rather than forcing invalid inputs.
	 *
	 * @param mixed $value Stored post meta value.
	 * @return string
	 */
	private static function format_numeric_field_value( mixed $value ): string {
		if ( ! is_numeric( $value ) || (float) $value <= 0.0 ) {
			return '';
		}

		return (string) $value;
	}
}
