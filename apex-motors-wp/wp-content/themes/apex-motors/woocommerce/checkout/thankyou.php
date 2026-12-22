<?php
/**
 * Dark Luxury Reservation Confirmation (Thank You) template override.
 *
 * Reads HPOS-safe deposit order metadata (_apex_total_msrp, _apex_total_deposit,
 * _apex_total_remaining_balance) while preserving standard WooCommerce thankyou hooks
 * for simulated BACS wire instructions and In-Showroom Hold notices.
 *
 * @package ApexMotorsTheme
 * @version 8.1.0
 * @var \WC_Order|false $order WooCommerce order instance or false.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$showroom_url  = function_exists( 'apex_motors_get_showroom_url' ) ? apex_motors_get_showroom_url() : home_url( '/showroom/' );
$orders_url    = function_exists( 'apex_motors_get_account_url' ) ? apex_motors_get_account_url( 'orders' ) : home_url( '/my-account/orders/' );
$concierge_url = function_exists( 'apex_motors_get_vip_url' ) ? apex_motors_get_vip_url() : home_url( '/vip-concierge/' );
?>
<div class="apex-container" style="padding-block: var(--apex-space-10) var(--apex-space-16);">
	<div class="woocommerce-order apex-thankyou-card">
		<?php if ( $order instanceof \WC_Order ) : ?>
			<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

			<?php if ( $order->has_status( 'failed' ) ) : ?>
				<div class="apex-alert apex-alert--danger" style="margin-bottom: var(--apex-space-6);">
					<h1 style="font-size: 1.5rem; margin-bottom: var(--apex-space-2);">
						<?php esc_html_e( 'Reservation Could Not Be Completed', 'apex-motors' ); ?>
					</h1>
					<p>
						<?php esc_html_e( 'Your reservation deposit could not be recorded. Please try again or contact our concierge desk for immediate assistance.', 'apex-motors' ); ?>
					</p>
				</div>
				<div style="display: flex; flex-wrap: wrap; gap: var(--apex-space-3);">
					<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="apex-btn apex-btn--primary">
						<?php esc_html_e( 'Retry Deposit', 'apex-motors' ); ?>
					</a>
					<a href="<?php echo esc_url( $showroom_url ); ?>" class="apex-btn apex-btn--outline">
						<?php esc_html_e( 'Return to Showroom', 'apex-motors' ); ?>
					</a>
				</div>
			<?php else : ?>
				<?php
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
				$currency = $order->get_currency();
				?>
				<header style="margin-bottom: var(--apex-space-6); padding-bottom: var(--apex-space-6); border-bottom: 1px solid var(--apex-border-subtle);">
					<span class="apex-badge apex-badge--success" style="margin-bottom: var(--apex-space-3);">
						<?php echo esc_html( $status_label ); ?>
					</span>
					<h1 style="margin-bottom: var(--apex-space-2);">
						<?php esc_html_e( 'Allocation Reservation Received', 'apex-motors' ); ?>
					</h1>
					<p>
						<?php esc_html_e( 'Thank you for reserving with Apex Motors. Your build slot has been placed on hold and assigned to our private concierge desk.', 'apex-motors' ); ?>
					</p>
				</header>

				<div class="apex-account-kpis">
					<div class="apex-account-kpi">
						<span class="apex-card__price-label"><?php esc_html_e( 'Reservation Number', 'apex-motors' ); ?></span>
						<strong class="apex-num">#<?php echo esc_html( $order->get_order_number() ); ?></strong>
					</div>
					<div class="apex-account-kpi">
						<span class="apex-card__price-label"><?php esc_html_e( 'Date', 'apex-motors' ); ?></span>
						<strong class="apex-num"><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></strong>
					</div>
					<div class="apex-account-kpi">
						<span class="apex-card__price-label"><?php esc_html_e( 'Payment Method', 'apex-motors' ); ?></span>
						<strong><?php echo esc_html( $order->get_payment_method_title() ); ?></strong>
					</div>
				</div>

				<?php if ( $totals['msrp'] > 0.0 ) : ?>
					<div class="apex-account-kpis" aria-label="<?php esc_attr_e( 'Reservation Financial Breakdown', 'apex-motors' ); ?>">
						<div class="apex-account-kpi">
							<span class="apex-card__price-label"><?php esc_html_e( 'Total Vehicle MSRP', 'apex-motors' ); ?></span>
							<strong class="apex-num"><?php echo wp_kses_post( wc_price( $totals['msrp'], array( 'currency' => $currency ) ) ); ?></strong>
						</div>
						<div class="apex-account-kpi" style="border-color: var(--apex-border-gold);">
							<span class="apex-card__price-label"><?php esc_html_e( 'Reservation Deposit Recorded', 'apex-motors' ); ?></span>
							<strong class="apex-num" style="color: var(--apex-accent-gold);"><?php echo wp_kses_post( wc_price( $totals['deposit'], array( 'currency' => $currency ) ) ); ?></strong>
						</div>
						<div class="apex-account-kpi">
							<span class="apex-card__price-label"><?php esc_html_e( 'Est. Remaining Balance at Delivery', 'apex-motors' ); ?></span>
							<strong class="apex-num"><?php echo wp_kses_post( wc_price( $totals['balance'], array( 'currency' => $currency ) ) ); ?></strong>
						</div>
					</div>
				<?php endif; ?>

				<div class="apex-thankyou-hooks" style="margin-block: var(--apex-space-6);">
					<?php do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() ); ?>
					<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
				</div>

				<div style="display: flex; flex-wrap: wrap; gap: var(--apex-space-3); margin-top: var(--apex-space-6); padding-top: var(--apex-space-6); border-top: 1px solid var(--apex-border-subtle);">
					<?php if ( is_user_logged_in() ) : ?>
						<a href="<?php echo esc_url( $orders_url ); ?>" class="apex-btn apex-btn--gold">
							<?php esc_html_e( 'View Deposit Reservations', 'apex-motors' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $concierge_url ); ?>" class="apex-btn apex-btn--outline">
						<?php esc_html_e( 'Schedule Private Viewing', 'apex-motors' ); ?>
					</a>
					<a href="<?php echo esc_url( $showroom_url ); ?>" class="apex-btn apex-btn--ghost">
						<?php esc_html_e( 'Return to Showroom', 'apex-motors' ); ?>
					</a>
				</div>
			<?php endif; ?>
		<?php else : ?>
			<div class="apex-empty-state">
				<h1 style="margin-bottom: var(--apex-space-3);"><?php esc_html_e( 'Reservation Received', 'apex-motors' ); ?></h1>
				<p style="margin-bottom: var(--apex-space-6);">
					<?php esc_html_e( 'Thank you. Your showroom allocation request has been received.', 'apex-motors' ); ?>
				</p>
				<a href="<?php echo esc_url( $showroom_url ); ?>" class="apex-btn apex-btn--gold">
					<?php esc_html_e( 'Explore Showroom', 'apex-motors' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</div>
