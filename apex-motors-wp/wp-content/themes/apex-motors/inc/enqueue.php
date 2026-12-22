<?php
/**
 * Layered vanilla CSS and conditional deferred ES6 JS asset enqueueing,
 * plus structured JSON runtime config localization (window.apexMotorsConfig
 * and window.ApexFinancingConfig).
 *
 * Zero Node.js/Webpack/Vite build step and zero external CDN font requests.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Compute cache-busting asset version via filemtime() with theme version fallback.
 *
 * @param string $relative_path Path relative to theme root (e.g. `assets/css/tokens.css`).
 * @return string
 */
function apex_motors_asset_version( string $relative_path ): string {
	$full_path = APEX_MOTORS_DIR . '/' . ltrim( $relative_path, '/' );
	if ( file_exists( $full_path ) ) {
		$mtime = filemtime( $full_path );
		if ( false !== $mtime ) {
			return (string) $mtime;
		}
	}

	return APEX_MOTORS_VERSION;
}

/**
 * Enqueue a theme stylesheet only if the file exists on disk.
 *
 * @param string   $handle        Style handle.
 * @param string   $relative_path Path relative to theme directory.
 * @param string[] $deps          Dependency handles.
 */
function apex_motors_enqueue_style_file( string $handle, string $relative_path, array $deps = array() ): void {
	$full_path = APEX_MOTORS_DIR . '/' . ltrim( $relative_path, '/' );
	if ( ! file_exists( $full_path ) ) {
		return;
	}

	wp_enqueue_style(
		$handle,
		APEX_MOTORS_URI . '/' . ltrim( $relative_path, '/' ),
		$deps,
		apex_motors_asset_version( $relative_path )
	);
}

/**
 * Enqueue a deferred vanilla ES6 script only if the file exists on disk.
 *
 * @param string   $handle        Script handle.
 * @param string   $relative_path Path relative to theme directory.
 * @param string[] $deps          Dependency handles.
 */
function apex_motors_enqueue_script_file( string $handle, string $relative_path, array $deps = array() ): void {
	$full_path = APEX_MOTORS_DIR . '/' . ltrim( $relative_path, '/' );
	if ( ! file_exists( $full_path ) ) {
		return;
	}

	wp_enqueue_script(
		$handle,
		APEX_MOTORS_URI . '/' . ltrim( $relative_path, '/' ),
		$deps,
		apex_motors_asset_version( $relative_path ),
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
}

/**
 * Determine whether the current view is the Showroom catalog or a vehicle taxonomy archive.
 *
 * @return bool
 */
function apex_motors_is_showroom_view(): bool {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return true;
	}

	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		return true;
	}

	return is_tax( array( 'vehicle_category', 'vehicle_brand', 'vehicle_fuel' ) );
}

/**
 * Determine whether the current view is a single vehicle detail page.
 *
 * @return bool
 */
function apex_motors_is_single_vehicle_view(): bool {
	return function_exists( 'is_product' ) && is_product();
}

/**
 * Determine whether the current view needs commerce/account/concierge form styles.
 *
 * @return bool
 */
function apex_motors_is_commerce_or_concierge_view(): bool {
	if ( is_page_template( 'page-vip-concierge.php' ) ) {
		return true;
	}

	if ( ! apex_motors_is_woocommerce_active() ) {
		return false;
	}

	return ( function_exists( 'is_cart' ) && is_cart() )
		|| ( function_exists( 'is_checkout' ) && is_checkout() )
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

/**
 * Build the global window.apexMotorsConfig payload using dynamic WordPress URLs.
 *
 * @return array<string, mixed>
 */
function apex_motors_build_runtime_config(): array {
	return array(
		'restUrl'         => esc_url_raw( rest_url( 'apex-motors/v1/' ) ),
		'nonce'           => wp_create_nonce( 'wp_rest' ),
		'vipNonce'        => wp_create_nonce( 'apex_motors_vip_booking' ),
		'isLoggedIn'      => is_user_logged_in(),
		'showroomUrl'     => esc_url_raw( apex_motors_get_showroom_url() ),
		'compareUrl'      => esc_url_raw( apex_motors_get_compare_url() ),
		'vipConciergeUrl' => esc_url_raw( apex_motors_get_vip_url() ),
		'accountUrl'      => esc_url_raw( apex_motors_get_account_url() ),
		'wishlistUrl'     => esc_url_raw( apex_motors_get_account_url( 'wishlist' ) ),
		'vipBookingsUrl'  => esc_url_raw( apex_motors_get_account_url( 'vip-bookings' ) ),
		'placeholderImg'  => esc_url_raw( apex_motors_get_placeholder_image_url() ),
		'wishlistIds'     => apex_motors_get_wishlist_ids(),
		'currency'        => array(
			'code'   => 'USD',
			'symbol' => '$',
			'locale' => 'en-US',
		),
	);
}

/**
 * Build the single-product window.ApexFinancingConfig payload matching Spec 02 §5.1.
 *
 * @param int $product_id Current single vehicle product ID.
 * @return array<string, mixed>
 */
function apex_motors_build_financing_config( int $product_id ): array {
	$settings   = apex_motors_get_core_settings();
	$msrp_range = apex_motors_get_vehicle_msrp_range( $product_id );
	$deposit    = apex_motors_get_vehicle_deposit( $product_id, 0 );

	$default_tax = round( (float) ( $settings['default_tax_rate'] ?? 8.25 ), 3 );
	$default_reg = round( (float) ( $settings['default_reg_fee'] ?? 1250.00 ), 2 );
	$default_doc = round( (float) ( $settings['default_doc_fee'] ?? 995.00 ), 2 );
	$default_apr = round( (float) ( $settings['default_apr'] ?? 6.49 ), 2 );

	return array(
		'currencyCode'              => 'USD',
		'locale'                    => 'en-US',
		'initialMsrp'               => (float) $msrp_range['min'],
		'initialDeposit'            => (float) $deposit,
		'defaultDocFee'             => $default_doc,
		'defaultRegFee'             => $default_reg,
		'defaultDownPaymentMode'    => 'percent',
		'defaultDownPaymentPercent' => 20,
		'defaultTermMonths'         => 60,
		'allowedTerms'              => array( 24, 36, 48, 60, 72 ),
		'defaultApr'                => $default_apr,
		'taxPresets'                => array(
			array(
				'id'      => 'us_california',
				'label'   => __( 'California (Est. 8.25%)', 'apex-motors' ),
				'taxRate' => 8.25,
				'regFee'  => 1250.0,
			),
			array(
				'id'      => 'us_florida',
				'label'   => __( 'Florida (Est. 6.00%)', 'apex-motors' ),
				'taxRate' => 6.0,
				'regFee'  => 850.0,
			),
			array(
				'id'      => 'us_texas',
				'label'   => __( 'Texas (Est. 6.25%)', 'apex-motors' ),
				'taxRate' => 6.25,
				'regFee'  => 750.0,
			),
			array(
				'id'      => 'us_new_york',
				'label'   => __( 'New York (Est. 8.875%)', 'apex-motors' ),
				'taxRate' => 8.875,
				'regFee'  => 1100.0,
			),
			array(
				'id'      => 'export_exempt',
				'label'   => __( "Tax-Exempt / Int'l Export (0.00%)", 'apex-motors' ),
				'taxRate' => 0.0,
				'regFee'  => 1500.0,
			),
			array(
				'id'      => 'custom',
				'label'   => __( 'Custom Tax Rate', 'apex-motors' ),
				'taxRate' => $default_tax,
				'regFee'  => $default_reg,
			),
		),
	);
}

/**
 * Enqueue layered Dark Luxury CSS and conditional deferred ES6 JavaScript.
 */
function apex_motors_enqueue_assets(): void {
	$is_showroom  = apex_motors_is_showroom_view();
	$is_compare   = is_page_template( 'page-compare.php' );
	$is_single    = apex_motors_is_single_vehicle_view();
	$is_commerce  = apex_motors_is_commerce_or_concierge_view();

	// Layers 1-4: Global core Dark Luxury stylesheets.
	apex_motors_enqueue_style_file( 'apex-motors-tokens', 'assets/css/tokens.css' );
	if ( function_exists( 'apex_motors_get_customizer_inline_css' ) ) {
		$customizer_css = apex_motors_get_customizer_inline_css();
		if ( '' !== $customizer_css && wp_style_is( 'apex-motors-tokens', 'enqueued' ) ) {
			wp_add_inline_style( 'apex-motors-tokens', $customizer_css );
		}
	}
	apex_motors_enqueue_style_file( 'apex-motors-base', 'assets/css/base.css', array( 'apex-motors-tokens' ) );
	apex_motors_enqueue_style_file( 'apex-motors-layout', 'assets/css/layout.css', array( 'apex-motors-base' ) );
	apex_motors_enqueue_style_file( 'apex-motors-components', 'assets/css/components.css', array( 'apex-motors-layout' ) );

	// Layer 5: Route-conditional stylesheets to protect LCP.
	if ( $is_showroom || $is_compare ) {
		apex_motors_enqueue_style_file( 'apex-motors-showroom', 'assets/css/showroom.css', array( 'apex-motors-components' ) );
	}

	if ( $is_single ) {
		apex_motors_enqueue_style_file( 'apex-motors-vehicle-detail', 'assets/css/vehicle-detail.css', array( 'apex-motors-components' ) );
	}

	if ( $is_commerce ) {
		apex_motors_enqueue_style_file( 'apex-motors-woocommerce', 'assets/css/woocommerce.css', array( 'apex-motors-components' ) );
	}

	// Global deferred vanilla ES6 modules.
	apex_motors_enqueue_script_file( 'apex-motors-main', 'assets/js/main.js' );
	apex_motors_enqueue_script_file( 'apex-motors-wishlist', 'assets/js/wishlist.js', array( 'apex-motors-main' ) );
	apex_motors_enqueue_script_file( 'apex-motors-compare', 'assets/js/compare.js', array( 'apex-motors-main' ) );
	apex_motors_enqueue_script_file( 'apex-motors-vip-booking', 'assets/js/vip-booking.js', array( 'apex-motors-main' ) );

	// Inject typed JSON window.apexMotorsConfig before main.js (or as fallback inline script if main.js not yet deployed).
	$config_json = wp_json_encode( apex_motors_build_runtime_config(), JSON_HEX_TAG | JSON_HEX_AMP );
	if ( is_string( $config_json ) ) {
		if ( wp_script_is( 'apex-motors-main', 'enqueued' ) ) {
			wp_add_inline_script( 'apex-motors-main', 'window.apexMotorsConfig = ' . $config_json . ';', 'before' );
		} else {
			add_action(
				'wp_head',
				static function () use ( $config_json ): void {
					echo '<script>window.apexMotorsConfig = ' . $config_json . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
				20
			);
		}
	}

	// Conditional Showroom AJAX filter client.
	if ( $is_showroom ) {
		apex_motors_enqueue_script_file( 'apex-motors-showroom-filter', 'assets/js/showroom-filter.js', array( 'apex-motors-main' ) );
	}

	// Conditional Single Vehicle financing calculator + typed window.ApexFinancingConfig.
	if ( $is_single ) {
		$product_id = absint( get_queried_object_id() );
		apex_motors_enqueue_script_file( 'apex-angles', 'assets/js/angles.js', array( 'apex-motors-main' ) );
		apex_motors_enqueue_script_file( 'apex-motors-financing', 'assets/js/financing-calculator.js', array( 'apex-motors-main' ) );

		$financing_json = wp_json_encode( apex_motors_build_financing_config( $product_id ), JSON_HEX_TAG | JSON_HEX_AMP );
		if ( is_string( $financing_json ) ) {
			if ( wp_script_is( 'apex-motors-financing', 'enqueued' ) ) {
				wp_add_inline_script( 'apex-motors-financing', 'window.ApexFinancingConfig = ' . $financing_json . ';', 'before' );
			} else {
				add_action(
					'wp_head',
					static function () use ( $financing_json ): void {
						echo '<script>window.ApexFinancingConfig = ' . $financing_json . ';</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					},
					21
				);
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'apex_motors_enqueue_assets' );

add_action( 'wp_enqueue_scripts', static function (): void {
 apex_motors_enqueue_style_file( 'apex-motion', 'assets/css/motion.css', ['apex-motors-components'] );
 apex_motors_enqueue_script_file( 'apex-motion', 'assets/js/motion.js', ['apex-motors-main'] );
}, 30 );
