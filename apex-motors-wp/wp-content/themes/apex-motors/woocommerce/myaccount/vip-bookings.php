<?php
/**
 * Dark Luxury My Account VIP Bookings theme override.
 *
 * Strictly enforces per-user ownership isolation (_apex_booking_user_id === get_current_user_id())
 * to prevent IDOR leaks while rendering Dark Luxury status badges and concierge booking triggers.
 *
 * @package ApexMotorsTheme
 * @var array<int, array<string, mixed>> $vip_bookings Authenticated user's VIP bookings.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

if ( ! isset( $vip_bookings ) || ! is_array( $vip_bookings ) ) {
	if ( class_exists( '\ApexMotors\Account\My_Account_Endpoints' ) ) {
		$vip_bookings = \ApexMotors\Account\My_Account_Endpoints::get_current_user_vip_bookings();
	} else {
		$vip_bookings = array();
		$user_id      = get_current_user_id();
		if ( is_user_logged_in() && $user_id > 0 && post_type_exists( 'apex_vip_booking' ) ) {
			$fallback_query = new \WP_Query(
				array(
					'post_type'      => 'apex_vip_booking',
					'post_status'    => 'publish',
					'posts_per_page' => 50,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'meta_query'     => array(
						array(
							'key'     => '_apex_booking_user_id',
							'value'   => $user_id,
							'compare' => '=',
							'type'    => 'NUMERIC',
						),
					),
				)
			);
			foreach ( $fallback_query->posts as $booking_post ) {
				if ( ! $booking_post instanceof \WP_Post ) {
					continue;
				}
				$bid = (int) $booking_post->ID;
				if ( absint( get_post_meta( $bid, '_apex_booking_user_id', true ) ) !== $user_id ) {
					continue;
				}
				$pid            = absint( get_post_meta( $bid, '_apex_booking_product_id', true ) );
				$status_raw     = sanitize_key( (string) get_post_meta( $bid, '_apex_booking_status', true ) );
				$type_raw       = sanitize_key( (string) get_post_meta( $bid, '_apex_booking_type', true ) );
				$type_map       = array(
					'private_viewing'   => __( 'Private Viewing', 'apex-motors' ),
					'test_drive'        => __( 'Test Drive', 'apex-motors' ),
					'concierge_consult' => __( 'Concierge Consultation', 'apex-motors' ),
				);
				$vip_bookings[] = array(
					'id'              => $bid,
					'reference'       => sprintf( 'APX-VIP-%05d', $bid ),
					'status'          => '' !== $status_raw ? $status_raw : 'pending',
					'type_label'      => $type_map[ $type_raw ] ?? __( 'Private Viewing', 'apex-motors' ),
					'date'            => (string) get_post_meta( $bid, '_apex_booking_date', true ),
					'time_slot'       => (string) get_post_meta( $bid, '_apex_booking_time_slot', true ),
					'product_title'   => $pid > 0 ? get_the_title( $pid ) : __( 'General Concierge Inquiry', 'apex-motors' ),
					'product_url'     => $pid > 0 && 'publish' === get_post_status( $pid ) ? (string) get_permalink( $pid ) : '',
					'variation_label' => '',
				);
			}
		}
	}
}

$concierge_url = function_exists( 'apex_motors_get_vip_url' ) ? apex_motors_get_vip_url() : home_url( '/vip-concierge/' );
?>
<section aria-labelledby="apex-vip-bookings-heading">
	<header style="display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: var(--apex-space-4); margin-bottom: var(--apex-space-6);">
		<div>
			<span class="apex-eyebrow"><?php esc_html_e( 'Showroom Appointments', 'apex-motors' ); ?></span>
			<h2 id="apex-vip-bookings-heading" style="margin: var(--apex-space-2) 0 var(--apex-space-2);">
				<?php esc_html_e( 'VIP Bookings', 'apex-motors' ); ?>
			</h2>
			<p>
				<?php esc_html_e( 'Manage your Private Viewings, Track/Showroom Test Drives, and Bespoke Concierge Consultations.', 'apex-motors' ); ?>
			</p>
		</div>
		<a class="apex-btn apex-btn--gold apex-btn--sm" href="<?php echo esc_url( $concierge_url ); ?>">
			<?php esc_html_e( 'Request New VIP Appointment', 'apex-motors' ); ?>
		</a>
	</header>

	<?php if ( empty( $vip_bookings ) ) : ?>
		<div class="apex-empty-state">
			<p style="margin-bottom: var(--apex-space-5);">
				<?php esc_html_e( 'You have no VIP appointments scheduled under your account yet.', 'apex-motors' ); ?>
			</p>
			<a class="apex-btn apex-btn--gold" href="<?php echo esc_url( $concierge_url ); ?>">
				<?php esc_html_e( 'Book Private Viewing', 'apex-motors' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="apex-table-wrap">
			<table class="apex-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Reference', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Vehicle & Trim', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Experience', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Preferred Date & Slot', 'apex-motors' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Status', 'apex-motors' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $vip_bookings as $booking ) : ?>
						<?php
						$reference       = (string) ( $booking['reference'] ?? '' );
						$status_slug     = sanitize_key( (string) ( $booking['status'] ?? 'pending' ) );
						$badge           = function_exists( 'apex_motors_get_booking_status_badge' )
							? apex_motors_get_booking_status_badge( $status_slug )
							: array(
								'label'    => (string) ( $booking['status_label'] ?? ucfirst( $status_slug ) ),
								'modifier' => 'apex-badge--gold',
							);
						$type_label      = (string) ( $booking['type_label'] ?? '' );
						$product_title   = (string) ( $booking['product_title'] ?? '' );
						$product_url     = (string) ( $booking['product_url'] ?? '' );
						$variation_label = (string) ( $booking['variation_label'] ?? '' );
						$date            = (string) ( $booking['date'] ?? '' );
						$time_slot       = (string) ( $booking['time_slot'] ?? '' );
						?>
						<tr>
							<td class="apex-num" style="color: var(--apex-accent-gold); font-weight: 700;">
								<?php echo esc_html( $reference ); ?>
							</td>
							<td>
								<?php if ( '' !== $product_url ) : ?>
									<a href="<?php echo esc_url( $product_url ); ?>" style="font-weight: 600;">
										<?php echo esc_html( $product_title ); ?>
									</a>
								<?php else : ?>
									<strong><?php echo esc_html( $product_title ); ?></strong>
								<?php endif; ?>
								<?php if ( '' !== $variation_label ) : ?>
									<div class="apex-text-muted" style="font-size: var(--apex-text-xs); margin-top: 2px;">
										<?php echo esc_html( $variation_label ); ?>
									</div>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $type_label ); ?></td>
							<td class="apex-num">
								<?php echo esc_html( trim( $date . ( '' !== $time_slot ? ' · ' . $time_slot : '' ) ) ); ?>
							</td>
							<td>
								<span class="apex-badge <?php echo esc_attr( (string) $badge['modifier'] ); ?>">
									<?php echo esc_html( (string) $badge['label'] ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>
