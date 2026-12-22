<?php
/**
 * Plugin fallback template for WooCommerce My Account "VIP Bookings" endpoint.
 *
 * Strictly displays appointments owned by get_current_user_id() to prevent IDOR leaks.
 * Overridable by active theme at:
 * wp-content/themes/apex-motors/woocommerce/myaccount/vip-bookings.php
 *
 * @package ApexMotors\Templates
 * @var array<int, array<string, mixed>> $vip_bookings Authenticated user's VIP bookings.
 */

declare(strict_types=1);

use ApexMotors\Account\My_Account_Endpoints;

defined( 'ABSPATH' ) || exit;

$vip_bookings  = isset( $vip_bookings ) && is_array( $vip_bookings )
	? $vip_bookings
	: My_Account_Endpoints::get_current_user_vip_bookings();

$concierge_url = home_url( '/vip-concierge/' );
?>
<section class="apex-account-section apex-account-vip-bookings" aria-labelledby="apex-vip-bookings-heading">
	<header class="apex-account-section__header">
		<h2 id="apex-vip-bookings-heading"><?php esc_html_e( 'VIP Bookings', 'apex-motors-core' ); ?></h2>
		<p class="apex-account-section__subtitle">
			<?php esc_html_e( 'Track your scheduled Private Viewings, Test Drives, and Concierge Consultations.', 'apex-motors-core' ); ?>
		</p>
		<a class="button apex-btn apex-btn--primary" href="<?php echo esc_url( $concierge_url ); ?>">
			<?php esc_html_e( 'Request New VIP Appointment', 'apex-motors-core' ); ?>
		</a>
	</header>

	<?php if ( empty( $vip_bookings ) ) : ?>
		<div class="apex-empty-state">
			<p><?php esc_html_e( 'You have no VIP showroom appointments scheduled yet.', 'apex-motors-core' ); ?></p>
		</div>
	<?php else : ?>
		<div class="apex-table-scroll">
			<table class="woocommerce-orders-table shop_table shop_table_responsive apex-vip-bookings-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Reference', 'apex-motors-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Vehicle & Trim', 'apex-motors-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Experience', 'apex-motors-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Preferred Date & Slot', 'apex-motors-core' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'apex-motors-core' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $vip_bookings as $booking ) : ?>
						<?php
						$reference       = (string) ( $booking['reference'] ?? '' );
						$status          = sanitize_html_class( (string) ( $booking['status'] ?? 'pending' ) );
						$status_label    = (string) ( $booking['status_label'] ?? '' );
						$type_label      = (string) ( $booking['type_label'] ?? '' );
						$product_title   = (string) ( $booking['product_title'] ?? '' );
						$product_url     = (string) ( $booking['product_url'] ?? '' );
						$variation_label = (string) ( $booking['variation_label'] ?? '' );
						$date            = (string) ( $booking['date'] ?? '' );
						$time_slot       = (string) ( $booking['time_slot'] ?? '' );
						?>
						<tr>
							<td data-title="<?php esc_attr_e( 'Reference', 'apex-motors-core' ); ?>">
								<code><?php echo esc_html( $reference ); ?></code>
							</td>
							<td data-title="<?php esc_attr_e( 'Vehicle & Trim', 'apex-motors-core' ); ?>">
								<?php if ( '' !== $product_url ) : ?>
									<a href="<?php echo esc_url( $product_url ); ?>">
										<?php echo esc_html( $product_title ); ?>
									</a>
								<?php else : ?>
									<?php echo esc_html( $product_title ); ?>
								<?php endif; ?>
								<?php if ( '' !== $variation_label ) : ?>
									<div class="apex-vip-bookings-table__variation">
										<?php echo esc_html( $variation_label ); ?>
									</div>
								<?php endif; ?>
							</td>
							<td data-title="<?php esc_attr_e( 'Experience', 'apex-motors-core' ); ?>">
								<?php echo esc_html( $type_label ); ?>
							</td>
							<td data-title="<?php esc_attr_e( 'Preferred Date & Slot', 'apex-motors-core' ); ?>">
								<?php echo esc_html( trim( $date . ( '' !== $time_slot ? ' · ' . $time_slot : '' ) ) ); ?>
							</td>
							<td data-title="<?php esc_attr_e( 'Status', 'apex-motors-core' ); ?>">
								<span class="apex-status-badge apex-status-badge--<?php echo esc_attr( $status ); ?>">
									<?php echo esc_html( $status_label ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
