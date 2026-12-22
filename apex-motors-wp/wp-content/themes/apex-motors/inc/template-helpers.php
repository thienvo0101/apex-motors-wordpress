<?php
/**
 * Presentation helpers for USD formatting, vehicle telemetry, dynamic URLs,
 * SVG icons, and safe fallbacks when apex-motors-core is inactive.
 *
 * All URLs are generated dynamically via WordPress/WooCommerce helpers for full portability.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Render an SVG icon referencing the inlined sprite.svg symbol table.
 *
 * @param string $name        Symbol name without the `icon-` prefix (e.g. `heart`, `compare`).
 * @param string $class       Optional extra CSS classes.
 * @param bool   $aria_hidden Whether to hide the icon from assistive tech.
 * @return string Safe SVG markup.
 */
function apex_motors_icon( string $name, string $class = '', bool $aria_hidden = true ): string {
	$clean_name = sanitize_key( $name );
	if ( '' === $clean_name ) {
		return '';
	}

	$classes = trim( 'apex-icon ' . $class );
	$aria    = $aria_hidden ? ' aria-hidden="true" focusable="false"' : '';

	return sprintf(
		'<svg class="%1$s" width="20" height="20"%2$s><use href="#icon-%3$s"></use></svg>',
		esc_attr( $classes ),
		$aria,
		esc_attr( $clean_name )
	);
}

/**
 * Format a numeric USD value cleanly with tabular-ready grouping.
 *
 * @param float $amount   USD amount.
 * @param int   $decimals Number of decimal places (0 for showroom display, 2 for exact deposits).
 * @return string Formatted currency string (e.g. `$342,205` or `$5,000.00`).
 */
function apex_motors_format_usd( float $amount, int $decimals = 0 ): string {
	$safe_amount   = max( 0.0, $amount );
	$safe_decimals = max( 0, min( 2, $decimals ) );

	return '$' . number_format( $safe_amount, $safe_decimals, '.', ',' );
}

/**
 * Return merged plugin settings with canonical V1 defaults even if core plugin is inactive.
 *
 * @return array<string, mixed>
 */
function apex_motors_get_core_settings(): array {
	$defaults = array(
		'default_deposit_supercar'  => 5000.00,
		'default_deposit_superbike' => 1500.00,
		'concierge_email'           => '',
		'default_tax_rate'          => 8.25,
		'default_reg_fee'           => 1250.00,
		'default_doc_fee'           => 995.00,
		'default_apr'               => 6.49,
		'booking_time_slots'        => array(
			'09:00-10:30',
			'11:00-12:30',
			'14:00-15:30',
			'16:00-17:30',
		),
	);

	if ( class_exists( '\ApexMotors\Settings\Settings_Page' ) ) {
		return \ApexMotors\Settings\Settings_Page::get_settings();
	}

	$saved = get_option( 'apex_motors_core_settings', array() );

	return is_array( $saved ) ? wp_parse_args( $saved, $defaults ) : $defaults;
}

/**
 * Retrieve all 11 canonical _apex_* technical specs for a vehicle product.
 *
 * @param int $product_id Product post ID.
 * @return array<string, mixed>
 */
function apex_motors_get_vehicle_specs( int $product_id ): array {
	$product_id = absint( $product_id );

	$raw_deposit = get_post_meta( $product_id, '_apex_deposit_amount', true );

	return array(
		'deposit_amount'  => is_numeric( $raw_deposit ) ? round( (float) $raw_deposit, 2 ) : 0.0,
		'engine'          => (string) get_post_meta( $product_id, '_apex_engine', true ),
		'horsepower'      => absint( get_post_meta( $product_id, '_apex_horsepower', true ) ),
		'torque'          => absint( get_post_meta( $product_id, '_apex_torque', true ) ),
		'zero_to_hundred' => round( (float) get_post_meta( $product_id, '_apex_zero_to_hundred', true ), 2 ),
		'top_speed'       => absint( get_post_meta( $product_id, '_apex_top_speed', true ) ),
		'transmission'    => (string) get_post_meta( $product_id, '_apex_transmission', true ),
		'drivetrain'      => (string) get_post_meta( $product_id, '_apex_drivetrain', true ),
		'curb_weight'     => absint( get_post_meta( $product_id, '_apex_curb_weight', true ) ),
		'model_year'      => absint( get_post_meta( $product_id, '_apex_model_year', true ) ),
		'hero_video_url'  => esc_url_raw( (string) get_post_meta( $product_id, '_apex_hero_video_url', true ) ),
	);
}

/**
 * Retrieve authoritative min/max MSRP range for a vehicle model.
 *
 * @param int $product_id Parent vehicle product ID.
 * @return array{min: float, max: float, formatted: string}
 */
function apex_motors_get_vehicle_msrp_range( int $product_id ): array {
	$product_id = absint( $product_id );
	$min        = 0.0;
	$max        = 0.0;

	if ( class_exists( '\ApexMotors\Commerce\Deposit_Resolver' ) ) {
		$range = \ApexMotors\Commerce\Deposit_Resolver::get_msrp_range( $product_id );
		$min   = (float) ( $range['min'] ?? 0.0 );
		$max   = (float) ( $range['max'] ?? 0.0 );
	} else {
		$all_prices = get_post_meta( $product_id, '_price', false );
		$numeric    = array();
		if ( is_array( $all_prices ) ) {
			foreach ( $all_prices as $price_val ) {
				if ( is_numeric( $price_val ) && (float) $price_val > 0.0 ) {
					$numeric[] = round( (float) $price_val, 2 );
				}
			}
		}
		if ( ! empty( $numeric ) ) {
			$min = (float) min( $numeric );
			$max = (float) max( $numeric );
		}
	}

	if ( $min <= 0.0 ) {
		$formatted = __( 'Upon Request', 'apex-motors' );
	} elseif ( abs( $max - $min ) < 1.0 ) {
		$formatted = apex_motors_format_usd( $min, 0 );
	} else {
		$formatted = sprintf(
			'%1$s – %2$s',
			apex_motors_format_usd( $min, 0 ),
			apex_motors_format_usd( $max, 0 )
		);
	}

	return array(
		'min'       => $min,
		'max'       => $max,
		'formatted' => $formatted,
	);
}

/**
 * Resolve the reservation deposit amount for a vehicle or variation safely.
 *
 * @param int $product_id   Parent product ID.
 * @param int $variation_id Optional variation ID.
 * @return float Deposit amount in USD.
 */
function apex_motors_get_vehicle_deposit( int $product_id, int $variation_id = 0 ): float {
	$product_id   = absint( $product_id );
	$variation_id = absint( $variation_id );

	if ( class_exists( '\ApexMotors\Commerce\Deposit_Resolver' ) ) {
		return \ApexMotors\Commerce\Deposit_Resolver::resolve( $product_id, $variation_id );
	}

	if ( $variation_id > 0 ) {
		$var_dep = get_post_meta( $variation_id, '_apex_deposit_amount', true );
		if ( is_numeric( $var_dep ) && (float) $var_dep > 0.0 ) {
			return round( (float) $var_dep, 2 );
		}
	}

	$parent_dep = get_post_meta( $product_id, '_apex_deposit_amount', true );
	if ( is_numeric( $parent_dep ) && (float) $parent_dep > 0.0 ) {
		return round( (float) $parent_dep, 2 );
	}

	$settings = apex_motors_get_core_settings();
	if ( taxonomy_exists( 'vehicle_category' ) && has_term( 'superbike', 'vehicle_category', $product_id ) ) {
		return round( (float) ( $settings['default_deposit_superbike'] ?? 1500.0 ), 2 );
	}

	return round( (float) ( $settings['default_deposit_supercar'] ?? 5000.0 ), 2 );
}

/**
 * Fetch the first assigned term for a given vehicle taxonomy safely.
 *
 * @param int    $product_id Product post ID.
 * @param string $taxonomy   Taxonomy slug (`vehicle_category`, `vehicle_brand`, `vehicle_fuel`).
 * @return \WP_Term|null
 */
function apex_motors_get_primary_term( int $product_id, string $taxonomy ): ?\WP_Term {
	if ( ! taxonomy_exists( $taxonomy ) ) {
		return null;
	}

	$terms = get_the_terms( absint( $product_id ), $taxonomy );
	if ( ! is_array( $terms ) || empty( $terms ) || ! ( $terms[0] instanceof \WP_Term ) ) {
		return null;
	}

	return $terms[0];
}

/**
 * Resolve a published WordPress page permalink by its assigned page template filename.
 *
 * @param string $template_file Template filename (e.g. `page-compare.php`).
 * @param string $fallback_slug Fallback slug relative to `home_url()`.
 * @return string Escaped raw URL.
 */
function apex_motors_get_page_url_by_template( string $template_file, string $fallback_slug = '' ): string {
	static $cache = array();

	if ( isset( $cache[ $template_file ] ) ) {
		return $cache[ $template_file ];
	}

	$pages = get_pages(
		array(
			'meta_key'    => '_wp_page_template',
			'meta_value'  => $template_file,
			'number'      => 1,
			'post_status' => 'publish',
		)
	);

	if ( is_array( $pages ) && ! empty( $pages ) && isset( $pages[0]->ID ) ) {
		$url = get_permalink( (int) $pages[0]->ID );
		if ( is_string( $url ) && '' !== $url ) {
			$cache[ $template_file ] = $url;
			return $url;
		}
	}

	$fallback                = '' !== $fallback_slug ? home_url( '/' . trim( $fallback_slug, '/' ) . '/' ) : home_url( '/' );
	$cache[ $template_file ] = $fallback;

	return $fallback;
}

/**
 * Dynamic URL helpers (zero hardcoded hosts).
 */
function apex_motors_get_showroom_url(): string {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$shop_url = wc_get_page_permalink( 'shop' );
		if ( is_string( $shop_url ) && '' !== $shop_url ) {
			return $shop_url;
		}
	}

	return home_url( '/showroom/' );
}

function apex_motors_get_compare_url(): string {
	return apex_motors_get_page_url_by_template( 'page-compare.php', 'compare' );
}

function apex_motors_get_vip_url(): string {
	return apex_motors_get_page_url_by_template( 'page-vip-concierge.php', 'vip-concierge' );
}

function apex_motors_get_account_url( string $endpoint = '' ): string {
	if ( '' !== $endpoint && function_exists( 'wc_get_account_endpoint_url' ) ) {
		$endpoint_url = wc_get_account_endpoint_url( $endpoint );
		if ( is_string( $endpoint_url ) && '' !== $endpoint_url ) {
			return $endpoint_url;
		}
	}

	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$account_url = wc_get_page_permalink( 'myaccount' );
		if ( is_string( $account_url ) && '' !== $account_url ) {
			return '' !== $endpoint ? trailingslashit( $account_url ) . rawurlencode( $endpoint ) . '/' : $account_url;
		}
	}

	return '' !== $endpoint ? home_url( '/my-account/' . rawurlencode( $endpoint ) . '/' ) : home_url( '/my-account/' );
}

function apex_motors_get_cart_url(): string {
	if ( function_exists( 'wc_get_cart_url' ) ) {
		return wc_get_cart_url();
	}

	return home_url( '/cart/' );
}

/**
 * Return the local theme placeholder vehicle image URL.
 *
 * @return string
 */
function apex_motors_get_placeholder_image_url(): string {
	return APEX_MOTORS_URI . '/assets/images/placeholder-vehicle.webp';
}

/**
 * Return canonical VIP booking appointment time slots.
 *
 * @return string[]
 */
function apex_motors_get_booking_time_slots(): array {
	$settings = apex_motors_get_core_settings();
	$slots    = $settings['booking_time_slots'] ?? array();

	return is_array( $slots ) && ! empty( $slots )
		? array_values( array_map( 'strval', $slots ) )
		: array( '09:00-10:30', '11:00-12:30', '14:00-15:30', '16:00-17:30' );
}

/**
 * Return status label and BEM modifier class for a VIP booking status.
 *
 * @param string $status One of pending|confirmed|completed|cancelled.
 * @return array{label: string, modifier: string}
 */
function apex_motors_get_booking_status_badge( string $status ): array {
	$map = array(
		'pending'   => array(
			'label'    => __( 'Pending Confirmation', 'apex-motors' ),
			'modifier' => 'apex-badge--warning',
		),
		'confirmed' => array(
			'label'    => __( 'Confirmed', 'apex-motors' ),
			'modifier' => 'apex-badge--success',
		),
		'completed' => array(
			'label'    => __( 'Completed', 'apex-motors' ),
			'modifier' => 'apex-badge--info',
		),
		'cancelled' => array(
			'label'    => __( 'Cancelled', 'apex-motors' ),
			'modifier' => 'apex-badge--danger',
		),
	);

	return $map[ $status ] ?? $map['pending'];
}

/**
 * Safely count items currently in the WooCommerce reservation cart.
 *
 * @return int
 */
function apex_motors_get_cart_count(): int {
	if ( ! apex_motors_is_woocommerce_active() || ! function_exists( 'WC' ) || null === WC()->cart ) {
		return 0;
	}

	return absint( WC()->cart->get_cart_contents_count() );
}

/**
 * Retrieve saved wishlist product IDs for the currently authenticated user.
 *
 * @return int[]
 */
function apex_motors_get_wishlist_ids(): array {
	if ( ! is_user_logged_in() ) {
		return array();
	}

	$user_id = get_current_user_id();
	if ( class_exists( '\ApexMotors\Account\Wishlist_Service' ) ) {
		return \ApexMotors\Account\Wishlist_Service::get_user_wishlist_ids( $user_id );
	}

	$raw = get_user_meta( $user_id, '_apex_wishlist_ids', true );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	return array_values( array_unique( array_filter( array_map( 'absint', $raw ) ) ) );
}
