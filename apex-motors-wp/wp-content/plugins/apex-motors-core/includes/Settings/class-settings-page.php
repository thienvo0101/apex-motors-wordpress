<?php
/**
 * WP Admin showroom settings page backed by the single apex_motors_core_settings option.
 *
 * @package ApexMotors\Settings
 */

declare(strict_types=1);

namespace ApexMotors\Settings;

defined( 'ABSPATH' ) || exit;

final class Settings_Page {

	public const OPTION_KEY   = 'apex_motors_core_settings';
	public const OPTION_GROUP = 'apex_motors_core_settings_group';
	public const PAGE_SLUG    = 'apex-motors-settings';

	/**
	 * Canonical showroom appointment time slots shared across Spec 01, Spec 02, and Spec 03.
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
	 * Register WP Admin menu and Settings API hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'register_menu_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter(
			'option_page_capability_' . self::OPTION_GROUP,
			static fn (): string => 'manage_woocommerce'
		);
	}

	/**
	 * Return canonical default showroom settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults(): array {
		return array(
			'default_deposit_supercar'  => 5000.00,
			'default_deposit_superbike' => 1500.00,
			'concierge_email'           => '',
			'default_tax_rate'          => 8.25,
			'default_reg_fee'           => 1250.00,
			'default_doc_fee'           => 995.00,
			'default_apr'               => 6.49,
			'booking_time_slots'        => self::DEFAULT_TIME_SLOTS,
		);
	}

	/**
	 * Retrieve merged showroom settings guaranteed to contain valid typed defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$defaults = self::get_defaults();
		$saved    = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			return $defaults;
		}

		$merged = wp_parse_args( $saved, $defaults );

		$merged['default_deposit_supercar']  = round( max( 0.0, (float) $merged['default_deposit_supercar'] ), 2 );
		$merged['default_deposit_superbike'] = round( max( 0.0, (float) $merged['default_deposit_superbike'] ), 2 );
		$merged['concierge_email']           = is_string( $merged['concierge_email'] ) ? sanitize_email( $merged['concierge_email'] ) : '';
		$merged['default_tax_rate']          = round( min( 30.0, max( 0.0, (float) $merged['default_tax_rate'] ) ), 3 );
		$merged['default_reg_fee']           = round( max( 0.0, (float) $merged['default_reg_fee'] ), 2 );
		$merged['default_doc_fee']           = round( max( 0.0, (float) $merged['default_doc_fee'] ), 2 );
		$merged['default_apr']               = round( min( 25.0, max( 0.0, (float) $merged['default_apr'] ) ), 2 );
		$merged['booking_time_slots']        = self::normalize_time_slots( $merged['booking_time_slots'] );

		return $merged;
	}

	/**
	 * Retrieve a single showroom setting value by key.
	 *
	 * @param string $key      Setting key inside apex_motors_core_settings.
	 * @param mixed  $fallback Fallback value if key is absent.
	 * @return mixed
	 */
	public static function get( string $key, mixed $fallback = null ): mixed {
		$settings = self::get_settings();

		return array_key_exists( $key, $settings ) ? $settings[ $key ] : $fallback;
	}

	/**
	 * Retrieve the authoritative concierge notification email (falling back to WP admin_email).
	 *
	 * @return string
	 */
	public static function get_concierge_email(): string {
		$email = (string) self::get( 'concierge_email', '' );
		if ( '' !== $email && is_email( $email ) ) {
			return $email;
		}

		$admin_email = sanitize_email( (string) get_option( 'admin_email', '' ) );

		return is_email( $admin_email ) ? $admin_email : '';
	}

	/**
	 * Retrieve the active list of allowed VIP booking time windows.
	 *
	 * @return string[]
	 */
	public static function get_booking_time_slots(): array {
		$slots = self::get( 'booking_time_slots', self::DEFAULT_TIME_SLOTS );

		return is_array( $slots ) && ! empty( $slots ) ? $slots : self::DEFAULT_TIME_SLOTS;
	}

	/**
	 * Register the top-level Apex Motors menu and Settings submenu (manage_woocommerce).
	 */
	public function register_menu_page(): void {
		add_menu_page(
			__( 'Apex Motors Settings', 'apex-motors-core' ),
			__( 'Apex Motors', 'apex-motors-core' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-performance',
			55
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Apex Motors Settings', 'apex-motors-core' ),
			__( 'Settings', 'apex-motors-core' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register WordPress Settings API option, sections, and fields.
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		add_settings_section(
			'apex_motors_deposits_section',
			__( 'Reservation Deposit Defaults (USD)', 'apex-motors-core' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Fallback reservation deposits applied when a vehicle model or trim does not specify a custom _apex_deposit_amount override.', 'apex-motors-core' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'default_deposit_supercar',
			__( 'Default Supercar Deposit ($)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_deposits_section',
			array(
				'key'         => 'default_deposit_supercar',
				'min'         => 0,
				'max'         => 500000,
				'step'        => '0.01',
				'description' => __( 'Default USD reservation deposit for Supercars (locked default: $5,000.00).', 'apex-motors-core' ),
			)
		);

		add_settings_field(
			'default_deposit_superbike',
			__( 'Default Superbike Deposit ($)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_deposits_section',
			array(
				'key'         => 'default_deposit_superbike',
				'min'         => 0,
				'max'         => 500000,
				'step'        => '0.01',
				'description' => __( 'Default USD reservation deposit for Superbikes (locked default: $1,500.00).', 'apex-motors-core' ),
			)
		);

		add_settings_section(
			'apex_motors_concierge_section',
			__( 'VIP Concierge & Appointment Windows', 'apex-motors-core' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Configure VIP Private Viewing, Test Drive, and Concierge Consultation notifications and allowed time slots.', 'apex-motors-core' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'concierge_email',
			__( 'Concierge Notification Email', 'apex-motors-core' ),
			array( $this, 'render_email_field' ),
			self::PAGE_SLUG,
			'apex_motors_concierge_section',
			array(
				'key'         => 'concierge_email',
				'description' => __( 'Leave blank to use the WordPress Site Administration Email.', 'apex-motors-core' ),
			)
		);

		add_settings_field(
			'booking_time_slots',
			__( 'Allowed VIP Booking Time Slots', 'apex-motors-core' ),
			array( $this, 'render_time_slots_field' ),
			self::PAGE_SLUG,
			'apex_motors_concierge_section',
			array(
				'key'         => 'booking_time_slots',
				'description' => __( 'One HH:MM-HH:MM window per line (e.g. 09:00-10:30).', 'apex-motors-core' ),
			)
		);

		add_settings_section(
			'apex_motors_financing_section',
			__( 'On-Road & Financing Calculator Defaults', 'apex-motors-core' ),
			static function (): void {
				echo '<p>' . esc_html__( 'Baseline USD tax, fee, and APR values localized to the single-vehicle Financing Calculator.', 'apex-motors-core' ) . '</p>';
			},
			self::PAGE_SLUG
		);

		add_settings_field(
			'default_tax_rate',
			__( 'Default Sales / Luxury Tax Rate (%)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_financing_section',
			array(
				'key'         => 'default_tax_rate',
				'min'         => 0,
				'max'         => 30,
				'step'        => '0.05',
				'description' => __( 'Percentage applied to Base MSRP (0%–30%).', 'apex-motors-core' ),
			)
		);

		add_settings_field(
			'default_reg_fee',
			__( 'Default Registration Fee ($)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_financing_section',
			array(
				'key'         => 'default_reg_fee',
				'min'         => 0,
				'max'         => 50000,
				'step'        => '1',
				'description' => __( 'Estimated title and state/regional registration fee in USD.', 'apex-motors-core' ),
			)
		);

		add_settings_field(
			'default_doc_fee',
			__( 'Default Documentation / PDI Fee ($)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_financing_section',
			array(
				'key'         => 'default_doc_fee',
				'min'         => 0,
				'max'         => 50000,
				'step'        => '1',
				'description' => __( 'Showroom documentation and pre-delivery inspection fee in USD (default: $995.00).', 'apex-motors-core' ),
			)
		);

		add_settings_field(
			'default_apr',
			__( 'Default Annual Interest Rate (APR %)', 'apex-motors-core' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'apex_motors_financing_section',
			array(
				'key'         => 'default_apr',
				'min'         => 0,
				'max'         => 25,
				'step'        => '0.01',
				'description' => __( 'Annual financing APR percentage (0%–25%; 0.00% promotional financing supported).', 'apex-motors-core' ),
			)
		);
	}

	/**
	 * Sanitize and clamp all submitted showroom settings.
	 *
	 * @param mixed $raw Submitted option payload.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( mixed $raw ): array {
		$defaults = self::get_defaults();
		$existing = self::get_settings();
		$input    = is_array( $raw ) ? $raw : array();

		$clean = array(
			'default_deposit_supercar'  => self::clamp_float( $input['default_deposit_supercar'] ?? $defaults['default_deposit_supercar'], 0.0, 500000.0, 2 ),
			'default_deposit_superbike' => self::clamp_float( $input['default_deposit_superbike'] ?? $defaults['default_deposit_superbike'], 0.0, 500000.0, 2 ),
			'default_tax_rate'          => self::clamp_float( $input['default_tax_rate'] ?? $defaults['default_tax_rate'], 0.0, 30.0, 3 ),
			'default_reg_fee'           => self::clamp_float( $input['default_reg_fee'] ?? $defaults['default_reg_fee'], 0.0, 50000.0, 2 ),
			'default_doc_fee'           => self::clamp_float( $input['default_doc_fee'] ?? $defaults['default_doc_fee'], 0.0, 50000.0, 2 ),
			'default_apr'               => self::clamp_float( $input['default_apr'] ?? $defaults['default_apr'], 0.0, 25.0, 2 ),
			'concierge_email'           => '',
			'booking_time_slots'        => self::normalize_time_slots( $input['booking_time_slots'] ?? $defaults['booking_time_slots'] ),
		);

		$raw_email = isset( $input['concierge_email'] ) && is_scalar( $input['concierge_email'] )
			? trim( (string) $input['concierge_email'] )
			: '';

		if ( '' !== $raw_email ) {
			$sanitized_email = sanitize_email( $raw_email );
			if ( is_email( $sanitized_email ) ) {
				$clean['concierge_email'] = $sanitized_email;
			} else {
				$clean['concierge_email'] = (string) $existing['concierge_email'];
				add_settings_error(
					self::OPTION_KEY,
					'apex_invalid_concierge_email',
					__( 'Concierge Notification Email must be a valid email address or left blank.', 'apex-motors-core' ),
					'error'
				);
			}
		}

		return $clean;
	}

	/**
	 * Render a numeric Settings API field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_number_field( array $args ): void {
		$key      = (string) $args['key'];
		$settings = self::get_settings();
		$value    = $settings[ $key ] ?? '';
		?>
		<input
			type="number"
			id="<?php echo esc_attr( 'apex_' . $key ); ?>"
			name="<?php echo esc_attr( self::OPTION_KEY . '[' . $key . ']' ); ?>"
			value="<?php echo esc_attr( (string) $value ); ?>"
			min="<?php echo esc_attr( (string) ( $args['min'] ?? 0 ) ); ?>"
			max="<?php echo esc_attr( (string) ( $args['max'] ?? 500000 ) ); ?>"
			step="<?php echo esc_attr( (string) ( $args['step'] ?? '0.01' ) ); ?>"
			class="regular-text"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( (string) $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the concierge email input field.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_email_field( array $args ): void {
		$key      = (string) $args['key'];
		$settings = self::get_settings();
		$value    = (string) ( $settings[ $key ] ?? '' );
		?>
		<input
			type="email"
			id="<?php echo esc_attr( 'apex_' . $key ); ?>"
			name="<?php echo esc_attr( self::OPTION_KEY . '[' . $key . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			placeholder="<?php echo esc_attr( (string) get_option( 'admin_email', '' ) ); ?>"
			class="regular-text"
		/>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( (string) $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the newline-delimited VIP booking time slots textarea.
	 *
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function render_time_slots_field( array $args ): void {
		$key   = (string) $args['key'];
		$slots = self::get_booking_time_slots();
		?>
		<textarea
			id="<?php echo esc_attr( 'apex_' . $key ); ?>"
			name="<?php echo esc_attr( self::OPTION_KEY . '[' . $key . ']' ); ?>"
			rows="5"
			cols="25"
			class="code"
		><?php echo esc_textarea( implode( "\n", $slots ) ); ?></textarea>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( (string) $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render the Apex Motors Settings admin screen with strict capability enforcement.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access Apex Motors settings.', 'apex-motors-core' ),
				esc_html__( 'Access Denied', 'apex-motors-core' ),
				array( 'response' => 403 )
			);
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Apex Motors — Showroom Settings', 'apex-motors-core' ); ?></h1>
			<?php settings_errors( self::OPTION_KEY ); ?>
			<?php
			/**
			 * Fires below Settings API notices so companion admin tools (such as the
			 * Curated Showcase Importer) can render escaped action feedback notices.
			 */
			do_action( 'apex_motors_core_settings_page_notices' );
			?>

			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( __( 'Save Showroom Settings', 'apex-motors-core' ) );
				?>
			</form>

			<?php
			/**
			 * Fires after the main showroom settings form, allowing tools such as the
			 * Curated Showcase Importer to render their own nonce-protected admin form.
			 */
			do_action( 'apex_motors_core_settings_page_after_form' );
			?>
		</div>
		<?php
	}

	/**
	 * Clamp a numeric input within [min, max] rounded to fixed decimal precision.
	 *
	 * @param mixed $value     Raw numeric input.
	 * @param float $min       Inclusive minimum.
	 * @param float $max       Inclusive maximum.
	 * @param int   $precision Decimal places.
	 * @return float
	 */
	private static function clamp_float( mixed $value, float $min, float $max, int $precision ): float {
		$numeric = is_numeric( $value ) ? (float) $value : $min;

		return round( min( $max, max( $min, $numeric ) ), $precision );
	}

	/**
	 * Parse and validate showroom time slots (HH:MM-HH:MM), falling back to canonical defaults.
	 *
	 * @param mixed $raw Array or newline-separated string of slots.
	 * @return string[]
	 */
	private static function normalize_time_slots( mixed $raw ): array {
		$candidates = array();

		if ( is_array( $raw ) ) {
			$candidates = $raw;
		} elseif ( is_string( $raw ) ) {
			$candidates = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
		}

		$valid = array();
		foreach ( $candidates as $slot ) {
			if ( ! is_scalar( $slot ) ) {
				continue;
			}
			$clean = trim( sanitize_text_field( (string) $slot ) );
			if ( preg_match( '/^([01]\d|2[0-3]):[0-5]\d-([01]\d|2[0-3]):[0-5]\d$/', $clean ) ) {
				$valid[] = $clean;
			}
		}

		$unique = array_values( array_unique( $valid ) );

		return ! empty( $unique ) ? $unique : self::DEFAULT_TIME_SLOTS;
	}
}
