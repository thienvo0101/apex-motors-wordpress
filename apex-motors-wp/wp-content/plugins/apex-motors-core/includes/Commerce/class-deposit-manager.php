<?php
/**
 * Free WooCommerce reservation deposit cart and checkout pricing engine.
 *
 * Keeps real factory MSRP on products/variations while charging only the
 * reservation deposit in Cart and Checkout with full idempotency.
 *
 * @package ApexMotors\Commerce
 */

declare(strict_types=1);

namespace ApexMotors\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Manages cart item deposit metadata, quantity clamping, and idempotent totals.
 */
final class Deposit_Manager {

	/**
	 * Register WooCommerce cart, variation, and calculation hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_available_variation', array( $this, 'enrich_variation_data' ), 10, 3 );
		add_filter( 'woocommerce_is_sold_individually', array( $this, 'enforce_sold_individually' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 5 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validate_update_cart' ), 10, 4 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'attach_reservation_cart_data' ), 10, 4 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'restore_reservation_from_session' ), 20, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_deposit_totals' ), 20, 1 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_breakdown' ), 10, 2 );
	}

	/**
	 * Append live deposit and balance data to variation JSON for PDP & Financing Calculator sync.
	 *
	 * @param array<string, mixed>  $variation_data Variation JSON payload.
	 * @param \WC_Product           $product        Parent product object.
	 * @param \WC_Product_Variation $variation      Variation object.
	 * @return array<string, mixed>
	 */
	public function enrich_variation_data( array $variation_data, \WC_Product $product, \WC_Product_Variation $variation ): array {
		$product_id   = $product->get_id();
		$variation_id = $variation->get_id();
		$live_msrp    = Deposit_Resolver::get_live_msrp( $product_id, $variation_id );
		$deposit      = Deposit_Resolver::resolve( $product_id, $variation_id, $live_msrp );
		$remaining    = max( 0.0, round( $live_msrp - $deposit, 2 ) );

		$variation_data['apex_msrp_amount']         = $live_msrp;
		$variation_data['apex_deposit_amount']      = $deposit;
		$variation_data['apex_deposit_formatted']   = Deposit_Resolver::format_usd( $deposit );
		$variation_data['apex_remaining_balance']   = $remaining;
		$variation_data['apex_remaining_formatted'] = Deposit_Resolver::format_usd( $remaining );

		return $variation_data;
	}

	/**
	 * Enforce max 1 reservation allocation per identical vehicle configuration.
	 *
	 * @param mixed       $sold_individually Current sold-individually state.
	 * @param \WC_Product $product           Product or variation instance.
	 * @return bool
	 */
	public function enforce_sold_individually( mixed $sold_individually, \WC_Product $product ): bool {
		unset( $sold_individually, $product );
		return true;
	}

	/**
	 * Validate add-to-cart requests: qty === 1, allocation stock, positive MSRP, and duplicate check.
	 *
	 * @param mixed            $passed       Existing validation result.
	 * @param int|string       $product_id   Product ID.
	 * @param int|float|string $quantity     Requested quantity.
	 * @param int|string       $variation_id Optional variation ID (WC passes '' when unset).
	 * @param mixed            $variations   Variation attribute map.
	 * @return bool
	 */
	public function validate_add_to_cart( mixed $passed, int|string $product_id, int|float|string $quantity, int|string $variation_id = 0, mixed $variations = array() ): bool {
		unset( $variations );

		if ( ! (bool) $passed ) {
			return false;
		}

		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );
		$qty          = (float) $quantity;
		$target_id    = $variation_id > 0 ? $variation_id : $product_id;

		if ( $qty > 1.0 ) {
			wc_add_notice(
				esc_html__( 'Only 1 reservation allocation may be held per vehicle configuration.', 'apex-motors-core' ),
				'error'
			);
			return false;
		}

		$target_product = wc_get_product( $target_id );
		if ( ! $target_product instanceof \WC_Product || 'publish' !== get_post_status( $product_id ) ) {
			wc_add_notice(
				esc_html__( 'This vehicle configuration is currently unavailable for online reservation.', 'apex-motors-core' ),
				'error'
			);
			return false;
		}

		if ( ! $target_product->is_in_stock() || ( $target_product->managing_stock() && (int) $target_product->get_stock_quantity() < 1 ) ) {
			wc_add_notice(
				esc_html__( "This configuration's allocation is currently full. Please request a VIP Concierge Consultation.", 'apex-motors-core' ),
				'error'
			);
			return false;
		}

		$live_msrp = Deposit_Resolver::get_live_msrp( $product_id, $variation_id );
		if ( $live_msrp <= 0.0 ) {
			wc_add_notice(
				esc_html__( 'This vehicle does not have a published MSRP and cannot be reserved online.', 'apex-motors-core' ),
				'error'
			);
			return false;
		}

		// Defense-in-depth scan against duplicate vehicle variation in cart.
		if ( function_exists( 'WC' ) && WC()->cart instanceof \WC_Cart ) {
			foreach ( WC()->cart->get_cart() as $existing_item ) {
				$existing_product_id   = absint( $existing_item['product_id'] ?? 0 );
				$existing_variation_id = absint( $existing_item['variation_id'] ?? 0 );

				if ( $existing_product_id === $product_id && $existing_variation_id === $variation_id ) {
					wc_add_notice(
						esc_html__( 'This vehicle configuration is already in your reservation cart.', 'apex-motors-core' ),
						'notice'
					);
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Prevent cart quantity updates above 1 for vehicle deposit reservations.
	 *
	 * @param mixed                $passed        Existing validation status.
	 * @param string               $cart_item_key Cart item hash key.
	 * @param array<string, mixed> $values        Cart item array.
	 * @param int|float|string     $quantity      Requested new quantity.
	 * @return bool
	 */
	public function validate_update_cart( mixed $passed, string $cart_item_key, array $values, int|float|string $quantity ): bool {
		unset( $cart_item_key, $values );

		if ( ! (bool) $passed ) {
			return false;
		}

		if ( (float) $quantity > 1.0 ) {
			wc_add_notice(
				esc_html__( 'Each vehicle configuration is limited to 1 reservation allocation.', 'apex-motors-core' ),
				'error'
			);
			return false;
		}

		return true;
	}

	/**
	 * Attach deterministic reservation deposit snapshot to cart item data.
	 * Intentionally omits volatile timestamps so WC_Cart::generate_cart_id() remains deterministic.
	 *
	 * @param array<string, mixed> $cart_item_data Existing cart item metadata.
	 * @param int|string           $product_id     Product ID.
	 * @param int|string           $variation_id   Variation ID (WC may pass '' when unset).
	 * @param int|float|string     $quantity       Quantity.
	 * @return array<string, mixed>
	 */
	public function attach_reservation_cart_data( array $cart_item_data, int|string $product_id, int|string $variation_id = 0, int|float|string $quantity = 1 ): array {
		unset( $quantity );

		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );
		$msrp         = Deposit_Resolver::get_live_msrp( $product_id, $variation_id );
		$deposit      = Deposit_Resolver::resolve( $product_id, $variation_id, $msrp );
		$remaining    = max( 0.0, round( $msrp - $deposit, 2 ) );

		$cart_item_data['apex_reservation'] = array(
			'is_deposit'        => true,
			'msrp'              => $msrp,
			'deposit_amount'    => $deposit,
			'remaining_balance' => $remaining,
			'currency'          => get_woocommerce_currency(),
		);

		return $cart_item_data;
	}

	/**
	 * Restore reservation metadata reliably when WooCommerce hydrates cart items from session.
	 *
	 * @param array<string, mixed> $cart_item Restored cart item.
	 * @param array<string, mixed> $values    Session stored values.
	 * @return array<string, mixed>
	 */
	public function restore_reservation_from_session( array $cart_item, array $values ): array {
		if ( isset( $values['apex_reservation'] ) && is_array( $values['apex_reservation'] ) ) {
			$cart_item['apex_reservation'] = array(
				'is_deposit'        => ! empty( $values['apex_reservation']['is_deposit'] ),
				'msrp'              => isset( $values['apex_reservation']['msrp'] ) ? round( (float) $values['apex_reservation']['msrp'], 2 ) : 0.0,
				'deposit_amount'    => isset( $values['apex_reservation']['deposit_amount'] ) ? round( (float) $values['apex_reservation']['deposit_amount'], 2 ) : 0.0,
				'remaining_balance' => isset( $values['apex_reservation']['remaining_balance'] ) ? round( (float) $values['apex_reservation']['remaining_balance'], 2 ) : 0.0,
				'currency'          => isset( $values['apex_reservation']['currency'] ) ? sanitize_text_field( (string) $values['apex_reservation']['currency'] ) : get_woocommerce_currency(),
			);
		}

		return $cart_item;
	}

	/**
	 * Idempotently override cart item price to the authoritative reservation deposit.
	 * Reads MSRP strictly from post meta (unmutated DB source), never from $cart_item['data']->get_price().
	 *
	 * @param \WC_Cart $cart WooCommerce cart instance.
	 */
	public function apply_deposit_totals( \WC_Cart $cart ): void {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}

		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			if ( empty( $cart_item['apex_reservation']['is_deposit'] ) ) {
				continue;
			}

			if ( ! isset( $cart_item['data'] ) || ! $cart_item['data'] instanceof \WC_Product ) {
				continue;
			}

			$product_id   = absint( $cart_item['product_id'] ?? 0 );
			$variation_id = absint( $cart_item['variation_id'] ?? 0 );

			// Defensive clamp enforcing max 1 reservation per configuration.
			if ( isset( $cart_item['quantity'] ) && (int) $cart_item['quantity'] > 1 ) {
				$cart->set_quantity( $cart_item_key, 1, false );
			}

			$live_msrp    = Deposit_Resolver::get_live_msrp( $product_id, $variation_id );
			$live_deposit = Deposit_Resolver::resolve( $product_id, $variation_id, $live_msrp );
			$remaining    = max( 0.0, round( $live_msrp - $live_deposit, 2 ) );

			$prev_msrp    = (float) ( $cart_item['apex_reservation']['msrp'] ?? 0.0 );
			$prev_deposit = (float) ( $cart_item['apex_reservation']['deposit_amount'] ?? 0.0 );

			if ( abs( $prev_msrp - $live_msrp ) > 0.009 || abs( $prev_deposit - $live_deposit ) > 0.009 ) {
				$cart->cart_contents[ $cart_item_key ]['apex_reservation']['msrp']              = $live_msrp;
				$cart->cart_contents[ $cart_item_key ]['apex_reservation']['deposit_amount']    = $live_deposit;
				$cart->cart_contents[ $cart_item_key ]['apex_reservation']['remaining_balance'] = $remaining;

				$notice_text = __( 'Reservation pricing has been updated to reflect current showroom terms.', 'apex-motors-core' );
				if ( ! wc_has_notice( $notice_text, 'notice' ) ) {
					wc_add_notice( esc_html( $notice_text ), 'notice' );
				}
			}

			// Idempotent assignment: repeated calculation passes always produce the exact deposit amount.
			$cart_item['data']->set_price( $live_deposit );
			$cart_item['data']->set_virtual( true );
		}
	}

	/**
	 * Display Vehicle MSRP, Reservation Deposit, and Estimated Remaining Balance in Cart & Checkout.
	 *
	 * @param array<int, array<string, mixed>> $item_data Existing display metadata rows.
	 * @param array<string, mixed>             $cart_item Cart item array.
	 * @return array<int, array<string, mixed>>
	 */
	public function display_cart_item_breakdown( array $item_data, array $cart_item ): array {
		if ( empty( $cart_item['apex_reservation']['is_deposit'] ) ) {
			return $item_data;
		}

		$reservation = $cart_item['apex_reservation'];
		$msrp        = (float) ( $reservation['msrp'] ?? 0.0 );
		$deposit     = (float) ( $reservation['deposit_amount'] ?? 0.0 );
		$remaining   = (float) ( $reservation['remaining_balance'] ?? max( 0.0, round( $msrp - $deposit, 2 ) ) );

		$item_data[] = array(
			'key'     => esc_html__( 'Vehicle MSRP', 'apex-motors-core' ),
			'value'   => Deposit_Resolver::format_usd( $msrp ),
			'display' => wp_kses_post( wc_price( $msrp ) ),
		);

		$item_data[] = array(
			'key'     => esc_html__( 'Reservation Deposit (Due Today)', 'apex-motors-core' ),
			'value'   => Deposit_Resolver::format_usd( $deposit ),
			'display' => wp_kses_post( wc_price( $deposit ) ),
		);

		$item_data[] = array(
			'key'     => esc_html__( 'Estimated Remaining Balance', 'apex-motors-core' ),
			'value'   => Deposit_Resolver::format_usd( $remaining ),
			'display' => wp_kses_post( wc_price( $remaining ) ),
		);

		return $item_data;
	}
}
