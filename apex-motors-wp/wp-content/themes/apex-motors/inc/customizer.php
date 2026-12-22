<?php
/**
 * WordPress Core Customizer settings for the Apex Motors Dark Luxury Showroom.
 *
 * Allows non-technical admins to customize brand accents, homepage hero,
 * 3-step acquisition protocol, and showroom contact/footer details with live
 * preview in Appearance -> Customize -> Apex Motors Showroom.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Return canonical default values for all Apex Motors Customizer settings.
 *
 * @return array<string, string>
 */
function apex_motors_customizer_defaults(): array {
	return array(
		// Section 1: Brand & Accent Colors.
		'apex_accent_gold'                => '#C8A45D',
		'apex_accent_crimson'             => '#D9232E',
		'apex_brand_tagline'              => 'Bespoke Supercar & Superbike Atelier',

		// Section 2: Homepage Hero.
		'apex_hero_image'                 => '',
		'apex_hero_eyebrow'               => 'Factory-New Allocations · 2026 Collection',
		'apex_hero_title'                 => 'Bespoke Speed. Obsidian Precision.',
		'apex_hero_subtitle'              => 'Discover 100% brand-new flagship Supercars and Superbikes. Configure authentic factory trims, evaluate transparent USD financing, and lock your allocation online.',
		'apex_hero_cta_primary_label'     => 'Explore Showroom',
		'apex_hero_cta_secondary_label'   => 'Book Private Viewing',

		// Section 3: Acquisition Protocol (3 Steps).
		'apex_protocol_step_1_title'      => 'Configure & Compare',
		'apex_protocol_step_1_desc'       => 'Inspect full technical telemetry, compare up to three flagship models side-by-side, choose factory trims and exterior liveries, and model on-road USD financing.',
		'apex_protocol_step_2_title'      => 'Reserve Allocation Online',
		'apex_protocol_step_2_desc'       => 'Secure your build slot immediately with a transparent reservation deposit applied directly toward final purchase MSRP, with zero physical shipping clutter.',
		'apex_protocol_step_3_title'      => 'Private Showroom Handover',
		'apex_protocol_step_3_desc'       => 'Schedule an invitation-only atelier viewing, curated test drive, or final handover session coordinated directly by your dedicated Apex Motors concierge.',

		// Section 4: Showroom Contact & Footer.
		'apex_contact_address'            => '450 Rodeo Atelier Drive, Beverly Hills, CA 90210',
		'apex_contact_phone'              => '+1 (310) 555-0188',
		'apex_contact_email'              => 'concierge@apexmotors.example',
		'apex_contact_hours'              => 'Showroom Hours: Mon – Sat, 09:00 – 18:00 · By Private Appointment',
		'apex_footer_about'               => 'Curated flagship atelier dedicated exclusively to factory-new Supercars and Superbikes. Transparent USD allocations, bespoke specifications, and private showroom concierge service.',
		'apex_footer_copyright'           => 'Apex Motors Showroom. All rights reserved.',
	);
}

/**
 * Retrieve a Customizer setting with fallback to canonical defaults.
 *
 * @param string $key     Theme mod setting ID.
 * @param string $default Optional override fallback if key is empty.
 * @return string
 */
function apex_motors_get_mod( string $key, string $default = '' ): string {
	$defaults     = apex_motors_customizer_defaults();
	$base_default = '' !== $default ? $default : ( $defaults[ $key ] ?? '' );
	$value        = get_theme_mod( $key, $base_default );

	if ( ! is_string( $value ) ) {
		return $base_default;
	}

	// Allow empty hero image so front-page falls back cleanly to assets/images/hero-showroom.webp.
	if ( 'apex_hero_image' === $key ) {
		return trim( $value );
	}

	return '' !== trim( $value ) ? $value : $base_default;
}

/**
 * Pure-PHP 6-digit hex color validator safe outside WP Customizer context.
 *
 * @param mixed  $value    Candidate hex color.
 * @param string $fallback Fallback #RRGGBB color.
 * @return string Uppercase #RRGGBB hex string.
 */
function apex_motors_sanitize_hex_color( mixed $value, string $fallback = '#C8A45D' ): string {
	if ( ! is_string( $value ) ) {
		return $fallback;
	}

	$trimmed = trim( $value );
	if ( 1 === preg_match( '/^#[0-9A-Fa-f]{6}$/', $trimmed ) ) {
		return strtoupper( $trimmed );
	}

	return $fallback;
}

/**
 * Sanitize callback for Champagne Gold accent setting.
 *
 * @param mixed $value Raw input.
 * @return string
 */
function apex_motors_sanitize_hex_gold( mixed $value ): string {
	return apex_motors_sanitize_hex_color( $value, '#C8A45D' );
}

/**
 * Sanitize callback for Motorsport Crimson accent setting.
 *
 * @param mixed $value Raw input.
 * @return string
 */
function apex_motors_sanitize_hex_crimson( mixed $value ): string {
	return apex_motors_sanitize_hex_color( $value, '#D9232E' );
}

/**
 * Convert a #RRGGBB color into RGB components and a lightened hover hex.
 *
 * @param string $hex Valid #RRGGBB color.
 * @return array{r: int, g: int, b: int, hover: string}
 */
function apex_motors_hex_to_rgb_and_hover( string $hex ): array {
	$clean = ltrim( $hex, '#' );
	$r     = hexdec( substr( $clean, 0, 2 ) );
	$g     = hexdec( substr( $clean, 2, 2 ) );
	$b     = hexdec( substr( $clean, 4, 2 ) );

	$hr = min( 255, (int) round( $r + ( 255 - $r ) * 0.14 ) );
	$hg = min( 255, (int) round( $g + ( 255 - $g ) * 0.14 ) );
	$hb = min( 255, (int) round( $b + ( 255 - $b ) * 0.14 ) );

	return array(
		'r'     => (int) $r,
		'g'     => (int) $g,
		'b'     => (int) $b,
		'hover' => sprintf( '#%02X%02X%02X', $hr, $hg, $hb ),
	);
}

/**
 * Build inline :root CSS custom property overrides ONLY when brand accents differ from defaults.
 *
 * @return string Inline CSS string or empty string when using default tokens.css values.
 */
function apex_motors_get_customizer_inline_css(): string {
	$defaults = apex_motors_customizer_defaults();
	$gold     = apex_motors_sanitize_hex_color( apex_motors_get_mod( 'apex_accent_gold' ), $defaults['apex_accent_gold'] );
	$crimson  = apex_motors_sanitize_hex_color( apex_motors_get_mod( 'apex_accent_crimson' ), $defaults['apex_accent_crimson'] );

	$rules = array();

	if ( strtoupper( $defaults['apex_accent_gold'] ) !== $gold ) {
		$rgb     = apex_motors_hex_to_rgb_and_hover( $gold );
		$rules[] = sprintf( '--apex-accent-gold:%s', $gold );
		$rules[] = sprintf( '--apex-accent-gold-hover:%s', $rgb['hover'] );
		$rules[] = sprintf( '--apex-accent-gold-subtle:rgba(%d,%d,%d,0.14)', $rgb['r'], $rgb['g'], $rgb['b'] );
		$rules[] = sprintf( '--apex-border-gold:rgba(%d,%d,%d,0.45)', $rgb['r'], $rgb['g'], $rgb['b'] );
	}

	if ( strtoupper( $defaults['apex_accent_crimson'] ) !== $crimson ) {
		$rgb     = apex_motors_hex_to_rgb_and_hover( $crimson );
		$rules[] = sprintf( '--apex-accent-crimson:%s', $crimson );
		$rules[] = sprintf( '--apex-accent-crimson-hover:%s', $rgb['hover'] );
		$rules[] = sprintf( '--apex-accent-crimson-subtle:rgba(%d,%d,%d,0.16)', $rgb['r'], $rgb['g'], $rgb['b'] );
		$rules[] = sprintf( '--apex-border-crimson:rgba(%d,%d,%d,0.55)', $rgb['r'], $rgb['g'], $rgb['b'] );
	}

	if ( empty( $rules ) ) {
		return '';
	}

	return ':root{' . implode( ';', $rules ) . ';}';
}

/**
 * Register the Apex Motors Showroom panel, sections, settings, and controls.
 *
 * @param \WP_Customize_Manager $wp_customize WordPress Customizer manager instance.
 */
function apex_motors_register_customizer( \WP_Customize_Manager $wp_customize ): void {
	$defaults = apex_motors_customizer_defaults();

	$wp_customize->add_panel(
		'apex_motors_showroom',
		array(
			'title'       => __( 'Apex Motors Showroom', 'apex-motors' ),
			'description' => __( 'Customize brand accents, homepage hero banner, 3-step acquisition copy, and showroom contact details.', 'apex-motors' ),
			'priority'    => 30,
		)
	);

	// -------------------------------------------------------------------------
	// Section 1: Brand & Accent Colors
	// -------------------------------------------------------------------------
	$wp_customize->add_section(
		'apex_motors_brand',
		array(
			'title'    => __( 'Brand & Accent Colors', 'apex-motors' ),
			'panel'    => 'apex_motors_showroom',
			'priority' => 10,
		)
	);

	$wp_customize->add_setting(
		'apex_accent_gold',
		array(
			'default'           => $defaults['apex_accent_gold'],
			'sanitize_callback' => 'apex_motors_sanitize_hex_gold',
		)
	);
	$wp_customize->add_control(
		new \WP_Customize_Color_Control(
			$wp_customize,
			'apex_accent_gold',
			array(
				'label'       => __( 'Primary Luxury Accent (Champagne Gold)', 'apex-motors' ),
				'description' => __( 'Used for borders, eyebrows, active swatches, and secondary outline buttons.', 'apex-motors' ),
				'section'     => 'apex_motors_brand',
			)
		)
	);

	$wp_customize->add_setting(
		'apex_accent_crimson',
		array(
			'default'           => $defaults['apex_accent_crimson'],
			'sanitize_callback' => 'apex_motors_sanitize_hex_crimson',
		)
	);
	$wp_customize->add_control(
		new \WP_Customize_Color_Control(
			$wp_customize,
			'apex_accent_crimson',
			array(
				'label'       => __( 'Performance CTA Accent (Motorsport Crimson)', 'apex-motors' ),
				'description' => __( 'Used for primary conversion buttons, cart/wishlist badges, and allocation tags.', 'apex-motors' ),
				'section'     => 'apex_motors_brand',
			)
		)
	);

	$wp_customize->add_setting(
		'apex_brand_tagline',
		array(
			'default'           => $defaults['apex_brand_tagline'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_brand_tagline',
		array(
			'label'   => __( 'Brand Tagline', 'apex-motors' ),
			'section' => 'apex_motors_brand',
			'type'    => 'text',
		)
	);

	// -------------------------------------------------------------------------
	// Section 2: Homepage Hero
	// -------------------------------------------------------------------------
	$wp_customize->add_section(
		'apex_motors_hero',
		array(
			'title'    => __( 'Homepage Hero', 'apex-motors' ),
			'panel'    => 'apex_motors_showroom',
			'priority' => 20,
		)
	);

	$wp_customize->add_setting(
		'apex_hero_image',
		array(
			'default'           => $defaults['apex_hero_image'],
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new \WP_Customize_Image_Control(
			$wp_customize,
			'apex_hero_image',
			array(
				'label'       => __( 'Hero Background Image (16:9 Recommended)', 'apex-motors' ),
				'description' => __( 'Leave empty to use the bundled dark studio hero image.', 'apex-motors' ),
				'section'     => 'apex_motors_hero',
			)
		)
	);

	$wp_customize->add_setting(
		'apex_hero_eyebrow',
		array(
			'default'           => $defaults['apex_hero_eyebrow'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_hero_eyebrow',
		array(
			'label'   => __( 'Hero Eyebrow Label', 'apex-motors' ),
			'section' => 'apex_motors_hero',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'apex_hero_title',
		array(
			'default'           => $defaults['apex_hero_title'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'apex_hero_title',
		array(
			'label'       => __( 'Hero Display Headline', 'apex-motors' ),
			'description' => __( 'Line breaks are preserved on the homepage hero.', 'apex-motors' ),
			'section'     => 'apex_motors_hero',
			'type'        => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'apex_hero_subtitle',
		array(
			'default'           => $defaults['apex_hero_subtitle'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'apex_hero_subtitle',
		array(
			'label'   => __( 'Hero Subtitle', 'apex-motors' ),
			'section' => 'apex_motors_hero',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'apex_hero_cta_primary_label',
		array(
			'default'           => $defaults['apex_hero_cta_primary_label'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_hero_cta_primary_label',
		array(
			'label'   => __( 'Primary CTA Label', 'apex-motors' ),
			'section' => 'apex_motors_hero',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'apex_hero_cta_secondary_label',
		array(
			'default'           => $defaults['apex_hero_cta_secondary_label'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_hero_cta_secondary_label',
		array(
			'label'   => __( 'Secondary CTA Label', 'apex-motors' ),
			'section' => 'apex_motors_hero',
			'type'    => 'text',
		)
	);

	// -------------------------------------------------------------------------
	// Section 3: Acquisition Protocol (3 Steps)
	// -------------------------------------------------------------------------
	$wp_customize->add_section(
		'apex_motors_protocol',
		array(
			'title'    => __( 'Acquisition Protocol (3 Steps)', 'apex-motors' ),
			'panel'    => 'apex_motors_showroom',
			'priority' => 30,
		)
	);

	for ( $step = 1; $step <= 3; $step++ ) {
		$title_key = "apex_protocol_step_{$step}_title";
		$desc_key  = "apex_protocol_step_{$step}_desc";

		$wp_customize->add_setting(
			$title_key,
			array(
				'default'           => $defaults[ $title_key ],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$title_key,
			array(
				/* translators: %d: step number 1..3 */
				'label'   => sprintf( __( 'Step %d Title', 'apex-motors' ), $step ),
				'section' => 'apex_motors_protocol',
				'type'    => 'text',
			)
		);

		$wp_customize->add_setting(
			$desc_key,
			array(
				'default'           => $defaults[ $desc_key ],
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			$desc_key,
			array(
				/* translators: %d: step number 1..3 */
				'label'   => sprintf( __( 'Step %d Description', 'apex-motors' ), $step ),
				'section' => 'apex_motors_protocol',
				'type'    => 'textarea',
			)
		);
	}

	// -------------------------------------------------------------------------
	// Section 4: Showroom Contact & Footer
	// -------------------------------------------------------------------------
	$wp_customize->add_section(
		'apex_motors_contact',
		array(
			'title'    => __( 'Showroom Contact & Footer', 'apex-motors' ),
			'panel'    => 'apex_motors_showroom',
			'priority' => 40,
		)
	);

	$wp_customize->add_setting(
		'apex_contact_address',
		array(
			'default'           => $defaults['apex_contact_address'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_contact_address',
		array(
			'label'   => __( 'Showroom Address', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'apex_contact_phone',
		array(
			'default'           => $defaults['apex_contact_phone'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_contact_phone',
		array(
			'label'   => __( 'Concierge Phone', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'apex_contact_email',
		array(
			'default'           => $defaults['apex_contact_email'],
			'sanitize_callback' => 'sanitize_email',
		)
	);
	$wp_customize->add_control(
		'apex_contact_email',
		array(
			'label'   => __( 'Concierge Email', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'email',
		)
	);

	$wp_customize->add_setting(
		'apex_contact_hours',
		array(
			'default'           => $defaults['apex_contact_hours'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_contact_hours',
		array(
			'label'   => __( 'Showroom Opening Hours', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'apex_footer_about',
		array(
			'default'           => $defaults['apex_footer_about'],
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'apex_footer_about',
		array(
			'label'   => __( 'Footer Brand Summary', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'textarea',
		)
	);

	$wp_customize->add_setting(
		'apex_footer_copyright',
		array(
			'default'           => $defaults['apex_footer_copyright'],
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'apex_footer_copyright',
		array(
			'label'   => __( 'Footer Copyright Text (after year)', 'apex-motors' ),
			'section' => 'apex_motors_contact',
			'type'    => 'text',
		)
	);
}
add_action( 'customize_register', 'apex_motors_register_customizer' );
