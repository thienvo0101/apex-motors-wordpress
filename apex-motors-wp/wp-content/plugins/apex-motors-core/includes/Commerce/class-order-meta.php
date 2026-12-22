<?php
/**
 * HPOS-safe order and line-item reservation deposit metadata persistence and formatting.
 *
 * @package ApexMotors\Commerce
 */

declare(strict_types=1);

namespace ApexMotors\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Persists MSRP, deposit paid, and remaining balance on WooCommerce orders and emails.
 */
final class Order_Meta {

	public const ITEM_META_MSRP          = 'apex_vehicle_msrp';
	public const ITEM_META_DEPOSIT       = 'apex_deposit_paid';
	public const ITEM_META_REMAINING     = 'apex_remaining_balance';
	public const ITEM_META_IS_DEPOSIT    = '_apex_is_deposit';
	public const ORDER_META_TOTAL_MSRP   = '_apex_total_msrp';
	public const ORDER_META_TOTAL_DEP    = '_apex_total_deposit';
	public const ORDER_META_TOTAL_REMAIN = '_apex_total_remaining_balance';

	/**
	 * Register WooCommerce checkout and order-item meta formatting hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'persist_line_item_meta' ), 10, 4 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'persist_order_totals_meta' ), 10, 2 );
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'format_display_meta_key' ), 10, 3 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'format_display_meta_value' ), 10, 3 );
	}

	/**
	 * Save canonical deposit breakdown metadata onto each WC_Order_Item_Product.
	 *
	 * @param \WC_Order_Item_Product $item          Order line item instance.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array<string, mixed>   $values        Cart item array.
	 * @param \WC_Order              $order         Order instance.
	 */
	public function persist_line_item_meta( \WC_Order_Item_Product $item, string $cart_item_key, array $values, \WC_Order $order ): void {
		unset( $cart_item_key, $order );

		$product_id   = absint( $values['product_id'] ?? $item->get_product_id() );
		$variation_id = absint( $values['variation_id'] ?? $item->get_variation_id() );

		if ( ! empty( $values['apex_reservation']['is_deposit'] ) ) {
			$msrp      = round( (float) ( $values['apex_reservation']['msrp'] ?? 0.0 ), 2 );
			$deposit   = round( (float) ( $values['apex_reservation']['deposit_amount'] ?? 0.0 ), 2 );
			$remaining = round( (float) ( $values['apex_reservation']['remaining_balance'] ?? max( 0.0, $msrp - $deposit ) ), 2 );
		} else {
			$msrp      = Deposit_Resolver::get_live_msrp( $product_id, $variation_id );
			$deposit   = Deposit_Resolver::resolve( $product_id, $variation_id, $msrp );
			$remaining = max( 0.0, round( $msrp - $deposit, 2 ) );
		}

		$item->add_meta_data( self::ITEM_META_MSRP, wc_format_decimal( $msrp, 2 ), true );
		$item->add_meta_data( self::ITEM_META_DEPOSIT, wc_format_decimal( $deposit, 2 ), true );
		$item->add_meta_data( self::ITEM_META_REMAINING, wc_format_decimal( $remaining, 2 ), true );
		$item->add_meta_data( self::ITEM_META_IS_DEPOSIT, 'yes', true );
	}

	/**
	 * Aggregate order-level MSRP, Deposit Paid, and Remaining Balance using HPOS-safe CRUD.
	 *
	 * @param \WC_Order            $order Order instance being created.
	 * @param array<string, mixed> $data  Posted checkout data.
	 */
	public function persist_order_totals_meta( \WC_Order $order, array $data ): void {
		unset( $data );

		$total_msrp      = 0.0;
		$total_deposit   = 0.0;
		$total_remaining = 0.0;

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$qty       = max( 1, (int) $item->get_quantity() );
			$msrp      = (float) $item->get_meta( self::ITEM_META_MSRP, true );
			$deposit   = (float) $item->get_meta( self::ITEM_META_DEPOSIT, true );
			$remaining = (float) $item->get_meta( self::ITEM_META_REMAINING, true );

			if ( $msrp <= 0.0 ) {
				$msrp      = Deposit_Resolver::get_live_msrp( $item->get_product_id(), $item->get_variation_id() );
				$deposit   = Deposit_Resolver::resolve( $item->get_product_id(), $item->get_variation_id(), $msrp );
				$remaining = max( 0.0, round( $msrp - $deposit, 2 ) );
			}

			$total_msrp      += $msrp * $qty;
			$total_deposit   += $deposit * $qty;
			$total_remaining += $remaining * $qty;
		}

		$order->update_meta_data( self::ORDER_META_TOTAL_MSRP, wc_format_decimal( $total_msrp, 2 ) );
		$order->update_meta_data( self::ORDER_META_TOTAL_DEP, wc_format_decimal( $total_deposit, 2 ) );
		$order->update_meta_data( self::ORDER_META_TOTAL_REMAIN, wc_format_decimal( $total_remaining, 2 ) );
	}

	/**
	 * Map raw deposit order-item meta keys to human-readable labels across emails, admin, and account views.
	 *
	 * @param mixed          $display_key Default display key.
	 * @param object         $meta        WC_Meta_Data object.
	 * @param \WC_Order_Item $item        Order item object.
	 * @return string
	 */
	public function format_display_meta_key( $display_key, object $meta, \WC_Order_Item $item ): string {
		unset( $item );

		$meta_key = isset( $meta->key ) ? (string) $meta->key : '';

		switch ( $meta_key ) {
			case self::ITEM_META_MSRP:
				return __( 'Vehicle MSRP', 'apex-motors-core' );
			case self::ITEM_META_DEPOSIT:
				return __( 'Reservation Deposit Paid', 'apex-motors-core' );
			case self::ITEM_META_REMAINING:
				return __( 'Estimated Remaining Balance', 'apex-motors-core' );
			default:
				return is_scalar( $display_key ) ? (string) $display_key : '';
		}
	}

	/**
	 * Format numeric USD deposit line-item values consistently via wc_price().
	 *
	 * @param mixed          $display_value Default display value.
	 * @param object         $meta          WC_Meta_Data object.
	 * @param \WC_Order_Item $item          Order item object.
	 * @return string
	 */
	public function format_display_meta_value( $display_value, object $meta, \WC_Order_Item $item ): string {
		$meta_key = isset( $meta->key ) ? (string) $meta->key : '';
		$targets  = array(
			self::ITEM_META_MSRP,
			self::ITEM_META_DEPOSIT,
			self::ITEM_META_REMAINING,
		);

		if ( ! in_array( $meta_key, $targets, true ) ) {
			return is_scalar( $display_value ) ? (string) $display_value : '';
		}

		$raw_value = isset( $meta->value ) && is_numeric( $meta->value ) ? (float) $meta->value : 0.0;
		$order     = method_exists( $item, 'get_order' ) ? $item->get_order() : null;
		$currency  = $order instanceof \WC_Order ? $order->get_currency() : get_woocommerce_currency();

		return wp_kses_post(
			wc_price(
				$raw_value,
				array(
					'currency' => $currency,
				)
			)
		);
	}
}
