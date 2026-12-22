<?php
/**
 * Dark Luxury Reservation Cart template override.
 *
 * Displays brand-new vehicle reservation items with Vehicle MSRP,
 * Reservation Deposit (Due Today), and Estimated Remaining Balance,
 * quantity locked to 1, and zero coupon or physical shipping clutter.
 *
 * @package ApexMotorsTheme
 * @version 9.0.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$showroom_url = function_exists( 'apex_motors_get_showroom_url' ) ? apex_motors_get_showroom_url() : home_url( '/showroom/' );
?>
<div class="apex-container">
	<header class="apex-section__header" style="padding-top: var(--apex-space-8); margin-bottom: var(--apex-space-4);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Showroom Allocation', 'apex-motors' ); ?></span>
		<h1 class="apex-section__title"><?php esc_html_e( 'Reservation Summary', 'apex-motors' ); ?></h1>
	</header>

	<?php do_action( 'woocommerce_before_cart' ); ?>

	<?php if ( WC()->cart->is_empty() ) : ?>
		<div class="apex-empty-state" style="margin-bottom: var(--apex-space-16);">
			<p class="apex-eyebrow" style="margin-bottom: var(--apex-space-3);"><?php esc_html_e( 'No Active Reservations', 'apex-motors' ); ?></p>
			<h2 style="margin-bottom: var(--apex-space-3);"><?php esc_html_e( 'Your Reservation Garage Is Empty', 'apex-motors' ); ?></h2>
			<p style="max-width: 520px; margin-inline: auto; margin-bottom: var(--apex-space-6);">
				<?php esc_html_e( 'Explore our 100% brand-new Supercars and Superbikes to configure your trim, exterior paint, and online reservation deposit.', 'apex-motors' ); ?>
			</p>
			<a class="apex-btn apex-btn--gold" href="<?php echo esc_url( $showroom_url ); ?>">
				<?php esc_html_e( 'Browse Showroom', 'apex-motors' ); ?>
			</a>
		</div>
	<?php else : ?>
		<?php
		$total_msrp    = 0.0;
		$total_deposit = 0.0;
		$total_balance = 0.0;
		?>
		<form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<?php do_action( 'woocommerce_before_cart_table' ); ?>

			<div class="apex-cart-layout">
				<div class="apex-cart-list">
					<?php do_action( 'woocommerce_before_cart_contents' ); ?>

					<?php
					foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) :
						$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
						$product_id = (int) apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

						if ( ! $_product instanceof \WC_Product || ! $_product->exists() || (int) $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
							continue;
						}

						$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
						$parent_id         = $_product->is_type( 'variation' ) ? (int) $_product->get_parent_id() : $product_id;
						$variation_id      = $_product->is_type( 'variation' ) ? (int) $_product->get_id() : 0;
						$reservation       = isset( $cart_item['apex_reservation'] ) && is_array( $cart_item['apex_reservation'] ) ? $cart_item['apex_reservation'] : array();

						$item_msrp    = isset( $reservation['msrp'] ) && is_numeric( $reservation['msrp'] ) ? (float) $reservation['msrp'] : (float) $_product->get_regular_price();
						$item_deposit = isset( $reservation['deposit_amount'] ) && is_numeric( $reservation['deposit_amount'] ) ? (float) $reservation['deposit_amount'] : (float) $_product->get_price();
						$item_balance = isset( $reservation['remaining_balance'] ) && is_numeric( $reservation['remaining_balance'] ) ? (float) $reservation['remaining_balance'] : max( 0.0, round( $item_msrp - $item_deposit, 2 ) );

						$total_msrp    += $item_msrp;
						$total_deposit += $item_deposit;
						$total_balance += $item_balance;

						$brand_term = function_exists( 'apex_motors_get_primary_term' ) ? apex_motors_get_primary_term( $parent_id, 'vehicle_brand' ) : null;
						$thumb_url  = get_the_post_thumbnail_url( $variation_id > 0 && has_post_thumbnail( $variation_id ) ? $variation_id : $parent_id, 'apex-vehicle-card' );
						if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
							$thumb_url = function_exists( 'apex_motors_get_placeholder_image_url' ) ? apex_motors_get_placeholder_image_url() : wc_placeholder_img_src();
						}

						$remove_url = wc_get_cart_remove_url( $cart_item_key );
						?>
						<article class="apex-cart-item woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
							<div>
								<?php if ( is_string( $product_permalink ) && '' !== $product_permalink ) : ?>
									<a href="<?php echo esc_url( $product_permalink ); ?>">
										<img class="apex-cart-item__thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $_product->get_name() ); ?>" loading="lazy" />
									</a>
								<?php else : ?>
									<img class="apex-cart-item__thumb" src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $_product->get_name() ); ?>" loading="lazy" />
								<?php endif; ?>
							</div>

							<div class="apex-cart-item__meta">
								<div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: var(--apex-space-2);">
									<div>
										<?php if ( $brand_term instanceof \WP_Term ) : ?>
											<span class="apex-eyebrow"><?php echo esc_html( $brand_term->name ); ?></span>
										<?php endif; ?>
										<h2 style="font-size: 1.25rem; margin: var(--apex-space-1) 0 0;">
											<?php if ( is_string( $product_permalink ) && '' !== $product_permalink ) : ?>
												<a href="<?php echo esc_url( $product_permalink ); ?>"><?php echo esc_html( $_product->get_name() ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $_product->get_name() ); ?>
											<?php endif; ?>
										</h2>
									</div>

									<div style="display: flex; align-items: center; gap: var(--apex-space-2);">
										<span class="apex-badge apex-badge--gold"><?php esc_html_e( 'Allocation Qty: 1', 'apex-motors' ); ?></span>
										<input type="hidden" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="1" />
										<a
											href="<?php echo esc_url( $remove_url ); ?>"
											class="apex-btn apex-btn--ghost apex-btn--sm remove"
											aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle name */ __( 'Remove %s from reservation cart', 'apex-motors' ), $_product->get_name() ) ); ?>"
											data-product_id="<?php echo esc_attr( (string) $product_id ); ?>"
											data-product_sku="<?php echo esc_attr( $_product->get_sku() ); ?>"
										>
											<?php
											if ( function_exists( 'apex_motors_icon' ) ) {
												echo wp_kses(
													apex_motors_icon( 'trash' ),
													array(
														'svg' => array( 'class' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true ),
														'use' => array( 'href' => true ),
													)
												);
											}
											?>
											<span><?php esc_html_e( 'Remove', 'apex-motors' ); ?></span>
										</a>
									</div>
								</div>

								<?php
								// Display selected pa_trim / pa_exterior_color and reservation metadata.
								$formatted_meta = wc_get_formatted_cart_item_data( $cart_item );
								if ( '' !== $formatted_meta ) {
									echo '<div class="apex-text-muted" style="font-size: var(--apex-text-xs);">' . wp_kses_post( $formatted_meta ) . '</div>';
								}
								?>

								<div class="apex-cart-item__breakdown">
									<div>
										<span class="apex-card__price-label"><?php esc_html_e( 'Vehicle MSRP', 'apex-motors' ); ?></span>
										<strong class="apex-num"><?php echo wp_kses_post( wc_price( $item_msrp ) ); ?></strong>
									</div>
									<div>
										<span class="apex-card__price-label"><?php esc_html_e( 'Reservation Deposit (Due Today)', 'apex-motors' ); ?></span>
										<strong class="apex-num" style="color: var(--apex-accent-gold);"><?php echo wp_kses_post( wc_price( $item_deposit ) ); ?></strong>
									</div>
									<div>
										<span class="apex-card__price-label"><?php esc_html_e( 'Est. Remaining Balance', 'apex-motors' ); ?></span>
										<strong class="apex-num"><?php echo wp_kses_post( wc_price( $item_balance ) ); ?></strong>
									</div>
								</div>
							</div>
						</article>
					<?php endforeach; ?>

					<?php do_action( 'woocommerce_cart_contents' ); ?>
					<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
					<?php do_action( 'woocommerce_after_cart_contents' ); ?>
				</div>

				<aside class="apex-summary-card" aria-label="<?php esc_attr_e( 'Reservation Financial Summary', 'apex-motors' ); ?>">
					<div>
						<span class="apex-eyebrow"><?php esc_html_e( 'Allocation Terms', 'apex-motors' ); ?></span>
						<h2 style="font-size: 1.35rem; margin: var(--apex-space-2) 0 0;"><?php esc_html_e( 'Deposit Summary', 'apex-motors' ); ?></h2>
					</div>

					<div class="apex-summary-row">
						<span><?php esc_html_e( 'Total Vehicle MSRP', 'apex-motors' ); ?></span>
						<strong class="apex-num"><?php echo wp_kses_post( wc_price( $total_msrp ) ); ?></strong>
					</div>

					<div class="apex-summary-row">
						<span><?php esc_html_e( 'Est. Remaining Balance at Delivery', 'apex-motors' ); ?></span>
						<strong class="apex-num"><?php echo wp_kses_post( wc_price( $total_balance ) ); ?></strong>
					</div>

					<div class="apex-summary-row apex-summary-row--due">
						<span><?php esc_html_e( 'Reservation Deposit Due Today', 'apex-motors' ); ?></span>
						<span class="apex-num"><?php echo wp_kses_post( WC()->cart->get_total() ); ?></span>
					</div>

					<div class="apex-alert apex-alert--gold">
						<?php esc_html_e( 'Only the reservation deposit is required today to lock your factory allocation. No physical shipping charges or coupons apply. Remaining MSRP balance and regional taxes settle at showroom delivery.', 'apex-motors' ); ?>
					</div>

					<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="apex-btn apex-btn--primary apex-btn--full checkout-button">
						<?php esc_html_e( 'Proceed to Deposit Checkout', 'apex-motors' ); ?>
					</a>

					<a href="<?php echo esc_url( $showroom_url ); ?>" class="apex-btn apex-btn--outline apex-btn--full">
						<?php esc_html_e( 'Continue Exploring Showroom', 'apex-motors' ); ?>
					</a>
				</aside>
			</div>

			<?php do_action( 'woocommerce_after_cart_table' ); ?>
		</form>

		<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_cart' ); ?>
</div>
