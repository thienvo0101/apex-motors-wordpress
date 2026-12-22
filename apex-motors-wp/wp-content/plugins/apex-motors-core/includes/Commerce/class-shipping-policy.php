<?php
/**
 * Virtual no-shipping, tax-exempt deposit hold, no-coupon, and simulated gateway whitelist policy.
 *
 * @package ApexMotors\Commerce
 */

declare(strict_types=1);

namespace ApexMotors\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Enforces luxury vehicle reservation checkout rules without disrupting WP Admin screens.
 */
final class Shipping_Policy {

	/**
	 * V1 permitted free built-in offline/simulated WooCommerce payment gateways.
	 *
	 * @var string[]
	 */
	public const ALLOWED_GATEWAYS = array(
		'bacs',
		'cheque',
	);

	/**
	 * Register WooCommerce shipping, tax, coupon, and payment gateway filters.
	 */
	public function register(): void {
		add_filter( 'woocommerce_cart_needs_shipping', array( $this, 'disable_cart_shipping' ), 20 );
		add_filter( 'woocommerce_cart_needs_shipping_address', array( $this, 'disable_cart_shipping' ), 20 );
		add_filter( 'woocommerce_product_get_tax_status', array( $this, 'enforce_deposit_tax_status' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_tax_status', array( $this, 'enforce_deposit_tax_status' ), 20, 2 );
		add_filter( 'woocommerce_coupons_enabled', array( $this, 'disable_storefront_coupons' ), 20 );
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'whitelist_simulated_gateways' ), 20 );
	}

	/**
	 * Suppress all physical shipping methods and shipping address fields for vehicle reservations.
	 *
	 * @param bool $needs_shipping Current shipping requirement.
	 * @return bool
	 */
	public function disable_cart_shipping( bool $needs_shipping ): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof \WC_Cart ) {
			return false;
		}

		$cart_items = WC()->cart->get_cart();
		if ( empty( $cart_items ) ) {
			return false;
		}

		foreach ( $cart_items as $cart_item ) {
			if ( empty( $cart_item['apex_reservation']['is_deposit'] ) ) {
				return $needs_shipping;
			}
		}

		return false;
	}

	/**
	 * Treat online reservation deposit holds as non-taxable on storefront checkout while
	 * preserving WP Admin Product Editor tax settings.
	 *
	 * @param string      $tax_status Current tax status.
	 * @param \WC_Product $product    Product or variation object.
	 * @return string
	 */
	public function enforce_deposit_tax_status( string $tax_status, \WC_Product $product ): string {
		unset( $product );

		if ( is_admin() && ! wp_doing_ajax() ) {
			return $tax_status;
		}

		return 'none';
	}

	/**
	 * Disable promo coupons on storefront cart/checkout so deposit holds cannot be zeroed out.
	 *
	 * @param bool $enabled Whether coupons are enabled.
	 * @return bool
	 */
	public function disable_storefront_coupons( bool $enabled ): bool {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $enabled;
		}

		return false;
	}

	/**
	 * Whitelist only simulated V1 offline payment gateways (bacs & cheque) on storefront checkout,
	 * leaving WP Admin -> WooCommerce -> Settings -> Payments completely intact.
	 *
	 * @param array<string, mixed> $gateways Available gateways keyed by gateway ID.
	 * @return array<string, mixed>
	 */
	public function whitelist_simulated_gateways( array $gateways ): array {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return $gateways;
		}

		return array_intersect_key( $gateways, array_flip( self::ALLOWED_GATEWAYS ) );
	}
}
