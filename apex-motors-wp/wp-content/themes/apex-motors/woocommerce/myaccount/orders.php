<?php
/**
 * Dark Luxury Deposit Reservations (My Account Orders) template override.
 *
 * Uses HPOS-safe WC_Order CRUD methods exclusively to display Reservation #,
 * Date, Reserved Vehicle, Vehicle MSRP, Deposit Paid, Est. Remaining Balance,
 * and luxury status badges.
 *
 * @package ApexMotorsTheme
 * @version 9.5.0
 * @var bool   $has_orders      Whether the customer has orders.
 * @var object $customer_orders Paginated customer orders object.
 * @var int    $current_page    Current pagination page number.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$showroom_url = function_exists( 'apex_motors_get_showroom_url' ) ? apex_motors_get_showroom_url() : home_url( '/showroom/' );

do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<section aria-labelledby="apex-orders-heading">
	<header style="margin-bottom: var(--apex-space-6);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Allocations & Deposits', 'apex-motors' ); ?></span>
		<h2 id="apex-orders-heading" style="margin: var(--apex-space-2) 0 var(--apex-space-2);">
			<?php esc_html_e( 'Deposit Reservations', 'apex-motors' ); ?>
		</h2>
		<p>
			<?php esc_html_e( 'Review your online vehicle allocation deposits, factory MSRP totals, and estimated delivery balances.', 'apex-motors' ); ?>
		</p>
	</header>

	<?php if ( $has_orders && isset( $customer_orders->orders ) && is_array( $customer_orders->orders ) ) : ?>
		<div class="apex-table-wrap">
			<table class="woocommerce-orders-table woocommerce-MyAccount-orders shop_table shop_table_responsive my_account_orders account-orders-table apex-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Reservation', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Date', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Vehicle', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Vehicle MSRP', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Deposit Paid', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Remaining Balance', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Action', 'apex-motors' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $customer_orders->orders as $customer_order ) : ?>
						<?php
						$order = wc_get_order( $customer_order );
						if ( ! $order instanceof \WC_Order ) {
							continue;
						}

						if ( class_exists( '\ApexMotors\Account\My_Account_Endpoints' ) ) {
							$totals       = \ApexMotors\Account\My_Account_Endpoints::get_order_deposit_totals( $order );
							$status_label = \ApexMotors\Account\My_Account_Endpoints::get_reservation_status_label( $order->get_status() );
						} else {
							$msrp_meta    = $order->get_meta( '_apex_total_msrp', true );
							$deposit_meta = $order->get_meta( '_apex_total_deposit', true );
							$balance_meta = $order->get_meta( '_apex_total_remaining_balance', true );
							$msrp_val     = is_numeric( $msrp_meta ) ? round( (float) $msrp_meta, 2 ) : 0.0;
							$deposit_val  = is_numeric( $deposit_meta ) ? round( (float) $deposit_meta, 2 ) : round( (float) $order->get_total(), 2 );
							$balance_val  = is_numeric( $balance_meta ) ? round( (float) $balance_meta, 2 ) : max( 0.0, round( $msrp_val - $deposit_val, 2 ) );
							$totals       = array(
								'msrp'    => $msrp_val,
								'deposit' => $deposit_val,
								'balance' => $balance_val,
							);
							$status_label = wc_get_order_status_name( $order->get_status() );
						}

						$vehicle_names = array();
						foreach ( $order->get_items( 'line_item' ) as $item ) {
							if ( $item instanceof \WC_Order_Item_Product ) {
								$vehicle_names[] = $item->get_name();
							}
						}
						$vehicle_summary = ! empty( $vehicle_names )
							? implode( ', ', $vehicle_names )
							: __( 'Showroom Reservation', 'apex-motors' );

						$status_slug    = $order->get_status();
						$badge_modifier = match ( $status_slug ) {
							'completed'           => 'apex-badge--success',
							'processing'          => 'apex-badge--info',
							'on-hold', 'pending'  => 'apex-badge--warning',
							'cancelled', 'failed' => 'apex-badge--danger',
							default               => 'apex-badge--gold',
						};

						$currency = $order->get_currency();
						$actions  = wc_get_account_orders_actions( $order );
						?>
						<tr class="woocommerce-orders-table__row woocommerce-orders-table__row--status-<?php echo esc_attr( $status_slug ); ?> order">
							<td class="apex-num" data-title="<?php esc_attr_e( 'Reservation', 'apex-motors' ); ?>">
								<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>" style="color: var(--apex-accent-gold); font-weight: 700;">
									#<?php echo esc_html( $order->get_order_number() ); ?>
								</a>
							</td>
							<td class="apex-num" data-title="<?php esc_attr_e( 'Date', 'apex-motors' ); ?>">
								<?php $created = $order->get_date_created(); ?>
								<?php if ( $created ) : ?>
									<time datetime="<?php echo esc_attr( $created->date( 'c' ) ); ?>">
										<?php echo esc_html( wc_format_datetime( $created ) ); ?>
									</time>
								<?php endif; ?>
							</td>
							<td data-title="<?php esc_attr_e( 'Vehicle', 'apex-motors' ); ?>">
								<?php echo esc_html( $vehicle_summary ); ?>
							</td>
							<td class="apex-num" data-title="<?php esc_attr_e( 'Vehicle MSRP', 'apex-motors' ); ?>">
								<?php
								echo $totals['msrp'] > 0.0
									? wp_kses_post( wc_price( $totals['msrp'], array( 'currency' => $currency ) ) )
									: '&mdash;';
								?>
							</td>
							<td class="apex-num" style="color: var(--apex-accent-gold); font-weight: 700;" data-title="<?php esc_attr_e( 'Deposit Paid', 'apex-motors' ); ?>">
								<?php echo wp_kses_post( wc_price( $totals['deposit'], array( 'currency' => $currency ) ) ); ?>
							</td>
							<td class="apex-num" data-title="<?php esc_attr_e( 'Remaining Balance', 'apex-motors' ); ?>">
								<?php
								echo $totals['msrp'] > 0.0
									? wp_kses_post( wc_price( $totals['balance'], array( 'currency' => $currency ) ) )
									: '&mdash;';
								?>
							</td>
							<td data-title="<?php esc_attr_e( 'Status', 'apex-motors' ); ?>">
								<span class="apex-badge <?php echo esc_attr( $badge_modifier ); ?>">
									<?php echo esc_html( $status_label ); ?>
								</span>
							</td>
							<td data-title="<?php esc_attr_e( 'Action', 'apex-motors' ); ?>">
								<?php if ( is_array( $actions ) && ! empty( $actions ) ) : ?>
									<div style="display: flex; flex-wrap: wrap; gap: var(--apex-space-2);">
										<?php foreach ( $actions as $key => $action ) : ?>
											<a
												href="<?php echo esc_url( (string) ( $action['url'] ?? '' ) ); ?>"
												class="apex-btn apex-btn--ghost apex-btn--sm <?php echo esc_attr( sanitize_html_class( (string) $key ) ); ?>"
											>
												<?php echo esc_html( (string) ( $action['name'] ?? '' ) ); ?>
											</a>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>

		<?php if ( isset( $customer_orders->max_num_pages ) && (int) $customer_orders->max_num_pages > 1 ) : ?>
			<div class="woocommerce-pagination apex-pagination">
				<?php if ( 1 !== (int) $current_page ) : ?>
					<a class="apex-btn apex-btn--outline apex-btn--sm" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', (int) $current_page - 1 ) ); ?>">
						<?php esc_html_e( 'Previous', 'apex-motors' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( (int) $customer_orders->max_num_pages !== (int) $current_page ) : ?>
					<a class="apex-btn apex-btn--outline apex-btn--sm" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', (int) $current_page + 1 ) ); ?>">
						<?php esc_html_e( 'Next', 'apex-motors' ); ?>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php else : ?>
		<div class="apex-empty-state">
			<p style="margin-bottom: var(--apex-space-5);">
				<?php esc_html_e( 'You have not placed any showroom allocation reservations yet.', 'apex-motors' ); ?>
			</p>
			<a class="apex-btn apex-btn--gold" href="<?php echo esc_url( $showroom_url ); ?>">
				<?php esc_html_e( 'Explore Brand-New Showroom', 'apex-motors' ); ?>
			</a>
		</div>
	<?php endif; ?>
</section>
<?php
do_action( 'woocommerce_after_account_orders', $has_orders );
