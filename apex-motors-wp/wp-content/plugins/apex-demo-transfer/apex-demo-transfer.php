<?php
/**
 * Plugin Name: Apex Demo Transfer
 * Description: Thêm lựa chọn chuyển khoản mô phỏng cho giỏ đặt cọc Apex Motors. Không kết nối ngân hàng.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Requires PHP: 8.2
 * License: GPL-2.0-or-later
 */

namespace ApexMotors\DemoTransfer;

defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

// Apex Motors Core limits its classic checkout to offline methods at priority 20.
add_filter( 'woocommerce_available_payment_gateways', __NAMESPACE__ . '\\add_transfer', 30 );

function add_transfer( $gateways ) {
	if ( ! isset( $gateways['cheque'] ) || ! WC()->cart || WC()->cart->is_empty() || is_checkout_pay_page() ) {
		return $gateways;
	}
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( empty( $item['apex_reservation']['is_deposit'] ) ) {
			return $gateways;
		}
	}

	// Use a separate ID so WooCommerce never sends BACS account details for this method.
	unset( $gateways['bacs'] );
	$gateways['apex_demo_transfer'] = new class extends \WC_Payment_Gateway {
		public function __construct() {
			$this->id          = 'apex_demo_transfer';
			$this->enabled     = 'yes';
			$this->title       = 'Chuyển khoản ngân hàng (mô phỏng)';
			$this->description = 'Đơn thử nghiệm sẽ được ghi nhận ở trạng thái chờ xác nhận. Không chuyển tiền thật.';
			$this->has_fields  = false;
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order || $order->get_payment_method() !== $this->id || ! $order->get_items() ) {
				return [ 'result' => 'failure' ];
			}
			foreach ( $order->get_items() as $item ) {
				if ( 'yes' !== $item->get_meta( '_apex_is_deposit' ) ) {
					wc_add_notice( 'Chỉ áp dụng chuyển khoản mô phỏng cho đơn đặt cọc xe.', 'error' );
					return [ 'result' => 'failure' ];
				}
			}
			if ( $order->has_status( [ 'pending', 'failed' ] ) ) {
				$order->update_status( 'on-hold', 'Đơn đặt cọc mô phỏng. Không chuyển tiền thật.' );
			}
			if ( ! $order->has_status( 'on-hold' ) ) {
				return [ 'result' => 'failure' ];
			}
			if ( WC()->cart && $order->has_cart_hash( WC()->cart->get_cart_hash() ) ) {
				WC()->cart->empty_cart();
			}
			return [
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			];
		}
	};
	return $gateways;
}
