<?php
/**
 * Dark Luxury Reservation Order Details template override.
 *
 * Displays HPOS-safe financial breakdown (Vehicle MSRP, Deposit Paid,
 * Estimated Remaining Balance), line-item specifications, and simulated
 * wire/showroom hold details while preserving standard WooCommerce hooks.
 *
 * @package ApexMotorsTheme
 * @version 9.4.0
 * @var int            $order_id Order ID.
 * @var \WC_Order|null $order    Optional pre-loaded order object.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$resolved_order = ( isset( $order ) && $order instanceof \WC_Order )
	? $order
	: ( isset( $order_id ) ? wc_get_order( absint( $order_id ) ) : false );

if ( ! $resolved_order instanceof \WC_Order ) {
	return;
}

if ( class_exists( '\ApexMotors\Account\My_Account_Endpoints' ) ) {
	$totals       = \ApexMotors\Account\My_Account_Endpoints::get_order_deposit_totals( $resolved_order );
	$status_label = \ApexMotors\Account\My_Account_Endpoints::get_reservation_status_label( $resolved_order->get_status() );
} else {
	$msrp_meta    = $resolved_order->get_meta( '_apex_total_msrp', true );
	$deposit_meta = $resolved_order->get_meta( '_apex_total_deposit', true );
	$balance_meta = $resolved_order->get_meta( '_apex_total_remaining_balance', true );
	$msrp_val     = is_numeric( $msrp_meta ) ? round( (float) $msrp_meta, 2 ) : 0.0;
	$deposit_val  = is_numeric( $deposit_meta ) ? round( (float) $deposit_meta, 2 ) : round( (float) $resolved_order->get_total(), 2 );
	$balance_val  = is_numeric( $balance_meta ) ? round( (float) $balance_meta, 2 ) : max( 0.0, round( $msrp_val - $deposit_val, 2 ) );
	$totals       = array(
		'msrp'    => $msrp_val,
		'deposit' => $deposit_val,
		'balance' => $balance_val,
	);
	$status_label = wc_get_order_status_name( $resolved_order->get_status() );
}

$currency    = $resolved_order->get_currency();
$order_items = $resolved_order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
?>
<section class="woocommerce-order-details" aria-labelledby="apex-order-details-heading">
	<?php do_action( 'woocommerce_order_details_before_order_table', $resolved_order ); ?>

	<header style="margin-bottom: var(--apex-space-6);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Allocation Receipt', 'apex-motors' ); ?></span>
		<h2 id="apex-order-details-heading" class="woocommerce-order-details__title" style="margin: var(--apex-space-2) 0;">
			<?php
			printf(
				/* translators: %s: reservation order number */
				esc_html__( 'Reservation #%s', 'apex-motors' ),
				esc_html( $resolved_order->get_order_number() )
			);
			?>
		</h2>
		<span class="apex-badge apex-badge--gold"><?php echo esc_html( $status_label ); ?></span>
	</header>

	<?php if ( $totals['msrp'] > 0.0 ) : ?>
		<div class="apex-account-kpis">
			<div class="apex-account-kpi">
				<span class="apex-card__price-label"><?php esc_html_e( 'Total Vehicle MSRP', 'apex-motors' ); ?></span>
				<strong class="apex-num"><?php echo wp_kses_post( wc_price( $totals['msrp'], array( 'currency' => $currency ) ) ); ?></strong>
			</div>
			<div class="apex-account-kpi" style="border-color: var(--apex-border-gold);">
				<span class="apex-card__price-label"><?php esc_html_e( 'Reservation Deposit Paid', 'apex-motors' ); ?></span>
				<strong class="apex-num" style="color: var(--apex-accent-gold);"><?php echo wp_kses_post( wc_price( $totals['deposit'], array( 'currency' => $currency ) ) ); ?></strong>
			</div>
			<div class="apex-account-kpi">
				<span class="apex-card__price-label"><?php esc_html_e( 'Est. Remaining Balance', 'apex-motors' ); ?></span>
				<strong class="apex-num"><?php echo wp_kses_post( wc_price( $totals['balance'], array( 'currency' => $currency ) ) ); ?></strong>
			</div>
		</div>
	<?php endif; ?>

	<div class="apex-table-wrap">
		<table class="woocommerce-table woocommerce-table--order-details shop_table order_details apex-table">
			<thead>
				<tr>
					<th scope="col" class="woocommerce-table__product-name product-name"><?php esc_html_e( 'Reserved Vehicle & Configuration', 'apex-motors' ); ?></th>
					<th scope="col" class="woocommerce-table__product-table product-total"><?php esc_html_e( 'Deposit Amount', 'apex-motors' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php do_action( 'woocommerce_order_details_before_order_table_items', $resolved_order ); ?>

				<?php foreach ( $order_items as $item_id => $item ) : ?>
					<?php
					if ( ! $item instanceof \WC_Order_Item_Product ) {
						continue;
					}
					$product      = $item->get_product();
					$is_visible   = $product instanceof \WC_Product && $product->is_visible();
					$product_link = apply_filters( 'woocommerce_order_item_permalink', $is_visible ? $product->get_permalink( $item ) : '', $item, $resolved_order );
					?>
					<tr class="<?php echo esc_attr( apply_filters( 'woocommerce_order_item_class', 'woocommerce-table__line-item order_item', $item, $resolved_order ) ); ?>">
						<td class="woocommerce-table__product-name product-name">
							<?php if ( is_string( $product_link ) && '' !== $product_link ) : ?>
								<a href="<?php echo esc_url( $product_link ); ?>" style="font-weight: 600;">
									<?php echo esc_html( $item->get_name() ); ?>
								</a>
							<?php else : ?>
								<strong><?php echo esc_html( $item->get_name() ); ?></strong>
							<?php endif; ?>
							<?php
							do_action( 'woocommerce_order_item_meta_start', $item_id, $item, $resolved_order, false );
							wc_display_item_meta( $item );
							do_action( 'woocommerce_order_item_meta_end', $item_id, $item, $resolved_order, false );
							?>
						</td>
						<td class="woocommerce-table__product-total product-total apex-num" style="color: var(--apex-accent-gold); font-weight: 700;">
							<?php echo wp_kses_post( $resolved_order->get_formatted_line_subtotal( $item ) ); ?>
						</td>
					</tr>
				<?php endforeach; ?>

				<?php do_action( 'woocommerce_order_details_after_order_table_items', $resolved_order ); ?>
			</tbody>
			<tfoot>
				<?php foreach ( $resolved_order->get_order_item_totals() as $key => $total ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( (string) ( $total['label'] ?? '' ) ); ?></th>
						<td class="apex-num"><?php echo wp_kses_post( (string) ( $total['value'] ?? '' ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				<?php if ( '' !== $resolved_order->get_customer_note() ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Concierge Note:', 'apex-motors' ); ?></th>
						<td><?php echo wp_kses_post( nl2br( wptexturize( $resolved_order->get_customer_note() ) ) ); ?></td>
					</tr>
				<?php endif; ?>
			</tfoot>
		</table>
	</div>

	<?php do_action( 'woocommerce_order_details_after_order_table', $resolved_order ); ?>

	<div class="apex-checkout-panel" style="margin-top: var(--apex-space-6);">
		<h3 style="margin-bottom: var(--apex-space-3);"><?php esc_html_e( 'Client Billing Details', 'apex-motors' ); ?></h3>
		<address style="font-style: normal; color: var(--apex-text-secondary); font-size: var(--apex-text-sm);">
			<?php echo wp_kses_post( $resolved_order->get_formatted_billing_address( esc_html__( 'N/A', 'apex-motors' ) ) ); ?>
			<?php if ( $resolved_order->get_billing_phone() ) : ?>
				<p style="margin-top: var(--apex-space-2);"><?php echo esc_html( $resolved_order->get_billing_phone() ); ?></p>
			<?php endif; ?>
			<?php if ( $resolved_order->get_billing_email() ) : ?>
				<p><?php echo esc_html( $resolved_order->get_billing_email() ); ?></p>
			<?php endif; ?>
		</address>
	</div>
</section>
