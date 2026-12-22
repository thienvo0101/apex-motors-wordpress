<?php
/**
 * WooCommerce presentation integration and dark luxury wrapper overrides.
 *
 * Strips bright-white default WooCommerce styles while preserving all native
 * WooCommerce variation, cart, checkout, and account JavaScript hooks.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Dequeue WooCommerce's light-mode default general stylesheet cleanly.
 *
 * @param mixed $enqueue_styles Default WooCommerce stylesheet handles.
 * @return array<string, mixed>
 */
function apex_motors_filter_woocommerce_styles( mixed $enqueue_styles ): array {
	if ( ! is_array( $enqueue_styles ) ) {
		return array();
	}

	unset( $enqueue_styles['woocommerce-general'] );
	unset( $enqueue_styles['woocommerce-layout'] );
	unset( $enqueue_styles['woocommerce-smallscreen'] );

	return $enqueue_styles;
}
add_filter( 'woocommerce_enqueue_styles', 'apex_motors_filter_woocommerce_styles' );

/**
 * Configure showroom archive loop defaults (12 vehicles per page, 3 columns desktop).
 */
function apex_motors_woocommerce_loop_hooks(): void {
	if ( ! apex_motors_is_woocommerce_active() ) {
		return;
	}

	// Replace default WooCommerce content wrappers with semantic Dark Luxury main landmark.
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

	add_action( 'woocommerce_before_main_content', 'apex_motors_wc_wrapper_start', 10 );
	add_action( 'woocommerce_after_main_content', 'apex_motors_wc_wrapper_end', 10 );
}
add_action( 'after_setup_theme', 'apex_motors_woocommerce_loop_hooks', 20 );

/**
 * Open the primary semantic main landmark for WooCommerce templates.
 */
function apex_motors_wc_wrapper_start(): void {
	echo '<main id="main-content" class="apex-main" tabindex="-1">';
}

/**
 * Close the primary semantic main landmark for WooCommerce templates.
 */
function apex_motors_wc_wrapper_end(): void {
	echo '</main>';
}

/**
 * Set default Showroom catalog page size to 12 vehicles (aligned with GET /vehicles default).
 *
 * @return int
 */
function apex_motors_products_per_page(): int {
	return 12;
}
add_filter( 'loop_shop_per_page', 'apex_motors_products_per_page', 20 );

/**
 * Set desktop archive grid columns to 3.
 *
 * @return int
 */
function apex_motors_loop_columns(): int {
	return 3;
}
add_filter( 'loop_shop_columns', 'apex_motors_loop_columns', 20 );

/**
 * Remove unrelated retail product tabs (reviews/additional information) because
 * Apex Motors renders a dedicated editorial specification matrix on Single Vehicle pages.
 *
 * @param mixed $tabs Default WooCommerce single product tabs.
 * @return array<string, mixed>
 */
function apex_motors_filter_product_tabs( mixed $tabs ): array {
	if ( ! is_array( $tabs ) ) {
		return array();
	}

	unset( $tabs['additional_information'] );
	unset( $tabs['reviews'] );

	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'apex_motors_filter_product_tabs', 98 );

/**
 * Keep header reservation bag counter synchronized via WooCommerce AJAX cart fragments.
 *
 * @param mixed $fragments Cart HTML fragments.
 * @return array<string, string>
 */
function apex_motors_cart_count_fragment( mixed $fragments ): array {
	if ( ! is_array( $fragments ) ) {
		$fragments = array();
	}

	$count = apex_motors_get_cart_count();
	$badge = sprintf(
		'<span class="apex-header__badge apex-num" data-apex-cart-count="%1$d"%2$s>%1$d</span>',
		$count,
		$count <= 0 ? ' hidden' : ''
	);

	$fragments['span[data-apex-cart-count]'] = $badge;

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'apex_motors_cart_count_fragment' );
