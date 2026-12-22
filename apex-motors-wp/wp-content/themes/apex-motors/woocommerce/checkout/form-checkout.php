<?php
/**
 * Dark Luxury Reservation Deposit Checkout template override.
 *
 * Preserves classic WooCommerce shortcode ([woocommerce_checkout]) hooks,
 * nonces, and simulated payment gateways (bacs, cheque) while presenting
 * a streamlined two-column luxury allocation experience with no shipping clutter.
 *
 * @package ApexMotorsTheme
 * @version 9.4.0
 * @var \WC_Checkout $checkout WooCommerce checkout controller.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>
<div class="apex-container">
	<header class="apex-section__header" style="padding-top: var(--apex-space-8); margin-bottom: var(--apex-space-4);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Private Allocation Checkout', 'apex-motors' ); ?></span>
		<h1 class="apex-section__title"><?php esc_html_e( 'Confirm Reservation Deposit', 'apex-motors' ); ?></h1>
	</header>

	<?php
	do_action( 'woocommerce_before_checkout_form', $checkout );

	// If checkout registration is disabled and not logged in, prompt authentication.
	if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
		echo '<div class="apex-alert apex-alert--gold" style="margin-bottom: var(--apex-space-12);">';
		echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be signed in to reserve a showroom allocation.', 'apex-motors' ) ) );
		echo '</div></div>';
		return;
	}
	?>

	<div class="apex-alert apex-alert--gold" style="margin-bottom: var(--apex-space-6);">
		<strong><?php esc_html_e( 'Simulated Reservation Deposit Notice:', 'apex-motors' ); ?></strong>
		<?php esc_html_e( 'You are placing a simulated showroom allocation deposit (Direct Bank Wire Simulation or In-Showroom Deposit Hold). No real-money card charges are processed on this portfolio demonstration.', 'apex-motors' ); ?>
	</div>

	<form
		name="checkout"
		method="post"
		class="checkout woocommerce-checkout"
		action="<?php echo esc_url( wc_get_checkout_url() ); ?>"
		enctype="multipart/form-data"
		aria-label="<?php esc_attr_e( 'Reservation Deposit Checkout', 'apex-motors' ); ?>"
	>
		<div class="apex-checkout-layout">
			<div class="apex-checkout-panel">
				<?php if ( $checkout->get_checkout_fields() ) : ?>
					<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

					<div id="customer_details">
						<div class="apex-checkout-billing">
							<?php do_action( 'woocommerce_checkout_billing' ); ?>
						</div>

						<div class="apex-checkout-notes" style="margin-top: var(--apex-space-6);">
							<?php do_action( 'woocommerce_checkout_shipping' ); ?>
						</div>
					</div>

					<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>
				<?php endif; ?>
			</div>

			<aside class="apex-summary-card" aria-label="<?php esc_attr_e( 'Reservation Order Review & Payment', 'apex-motors' ); ?>">
				<?php do_action( 'woocommerce_checkout_before_order_review_heading' ); ?>

				<div>
					<span class="apex-eyebrow"><?php esc_html_e( 'Deposit & Settlement', 'apex-motors' ); ?></span>
					<h2 id="order_review_heading" style="font-size: 1.35rem; margin: var(--apex-space-2) 0 0;">
						<?php esc_html_e( 'Your Reservation', 'apex-motors' ); ?>
					</h2>
				</div>

				<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

				<div id="order_review" class="woocommerce-checkout-review-order">
					<?php do_action( 'woocommerce_checkout_order_review' ); ?>
				</div>

				<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
			</aside>
		</div>
	</form>

	<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
</div>
