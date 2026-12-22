<?php
/**
 * Global 4-Column Dark Luxury Concierge Footer, Compare Dock, VIP Modal & Toast Region.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$apex_showroom_url = apex_motors_get_showroom_url();
$apex_compare_url  = apex_motors_get_compare_url();
$apex_vip_url      = apex_motors_get_vip_url();
$apex_account_url  = apex_motors_get_account_url();
$apex_wishlist_url = apex_motors_get_account_url( 'wishlist' );
$apex_bookings_url = apex_motors_get_account_url( 'vip-bookings' );

$apex_supercar_url = taxonomy_exists( 'vehicle_category' ) ? get_term_link( 'supercar', 'vehicle_category' ) : '';
if ( is_wp_error( $apex_supercar_url ) || '' === $apex_supercar_url ) {
	$apex_supercar_url = add_query_arg( 'category', 'supercar', $apex_showroom_url );
}

$apex_superbike_url = taxonomy_exists( 'vehicle_category' ) ? get_term_link( 'superbike', 'vehicle_category' ) : '';
if ( is_wp_error( $apex_superbike_url ) || '' === $apex_superbike_url ) {
	$apex_superbike_url = add_query_arg( 'category', 'superbike', $apex_showroom_url );
}
$apex_brand_tagline    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_brand_tagline' ) : __( 'Bespoke Supercar & Superbike Atelier', 'apex-motors' );
$apex_footer_about     = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_footer_about' ) : __( 'Curated flagship atelier dedicated exclusively to factory-new Supercars and Superbikes. Transparent USD allocations, bespoke specifications, and private showroom concierge service.', 'apex-motors' );
$apex_contact_hours    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_hours' ) : __( 'Showroom Hours: Mon – Sat, 09:00 – 18:00 · By Private Appointment', 'apex-motors' );
$apex_contact_address  = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_address' ) : '';
$apex_contact_phone    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_phone' ) : '';
$apex_contact_email    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_email' ) : '';
$apex_footer_copyright = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_footer_copyright' ) : __( 'Apex Motors Showroom. All rights reserved.', 'apex-motors' );
?>

<footer class="apex-footer" role="contentinfo">
	<div class="apex-container">
		<div class="apex-footer__grid">
			<div>
				<a class="apex-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php echo apex_motors_icon( 'crest' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Apex Motors', 'apex-motors' ); ?></span>
				</a>
				<p style="margin-top: var(--apex-space-4); font-size: var(--apex-text-sm);">
					<?php echo esc_html( $apex_footer_about ); ?>
				</p>
				<p class="apex-text-muted" style="font-size: var(--apex-text-xs);">
					<?php echo esc_html( $apex_contact_hours ); ?>
				</p>
				<?php if ( '' !== $apex_contact_address || '' !== $apex_contact_phone || '' !== $apex_contact_email ) : ?>
					<p class="apex-text-muted" style="font-size: var(--apex-text-xs); margin-top: var(--apex-space-2);">
						<?php if ( '' !== $apex_contact_address ) : ?>
							<span><?php echo esc_html( $apex_contact_address ); ?></span>
						<?php endif; ?>
						<?php if ( '' !== $apex_contact_phone ) : ?>
							<span> · <a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9\+]/', '', $apex_contact_phone ) ); ?>"><?php echo esc_html( $apex_contact_phone ); ?></a></span>
						<?php endif; ?>
						<?php if ( '' !== $apex_contact_email && is_email( $apex_contact_email ) ) : ?>
							<span> · <a href="<?php echo esc_url( 'mailto:' . sanitize_email( $apex_contact_email ) ); ?>"><?php echo esc_html( sanitize_email( $apex_contact_email ) ); ?></a></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>
			</div>

			<div>
				<h2 class="apex-footer__heading"><?php esc_html_e( 'Explore Showroom', 'apex-motors' ); ?></h2>
				<ul class="apex-footer__links">
					<li><a href="<?php echo esc_url( $apex_showroom_url ); ?>"><?php esc_html_e( 'All Allocations', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_supercar_url ); ?>"><?php esc_html_e( 'Supercars', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_superbike_url ); ?>"><?php esc_html_e( 'Superbikes', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_compare_url ); ?>"><?php esc_html_e( 'Compare Vehicles', 'apex-motors' ); ?></a></li>
				</ul>
			</div>

			<div>
				<h2 class="apex-footer__heading"><?php esc_html_e( 'Client Concierge', 'apex-motors' ); ?></h2>
				<ul class="apex-footer__links">
					<li><a href="<?php echo esc_url( $apex_vip_url ); ?>"><?php esc_html_e( 'Book VIP Viewing', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_account_url ); ?>"><?php esc_html_e( 'Client Portal', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_wishlist_url ); ?>"><?php esc_html_e( 'Saved Wishlist', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_bookings_url ); ?>"><?php esc_html_e( 'My VIP Appointments', 'apex-motors' ); ?></a></li>
				</ul>
			</div>

			<div>
				<h2 class="apex-footer__heading"><?php esc_html_e( 'Reservation Policy', 'apex-motors' ); ?></h2>
				<p style="font-size: var(--apex-text-xs); color: var(--apex-text-muted);">
					<?php esc_html_e( 'Online reservation deposits secure factory-new vehicle allocations in USD ($). All checkout flows on this showroom operate in simulated demonstration mode (Bank Wire Simulation & In-Showroom Hold) with zero live fund transfers.', 'apex-motors' ); ?>
				</p>
			</div>
		</div>

		<div class="apex-footer__bottom">
			<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php echo esc_html( $apex_footer_copyright ); ?></span>
			<span><?php echo esc_html( $apex_brand_tagline ); ?> · <?php esc_html_e( '100% Brand-New Supercars & Superbikes · Prices in USD ($)', 'apex-motors' ); ?></span>
		</div>
	</div>
</footer>

<?php
get_template_part( 'template-parts/compare-dock' );
get_template_part( 'template-parts/vip-booking-modal' );
?>

<div id="apex-toast-region" class="apex-toast-stack" aria-live="polite" aria-atomic="false"></div>

<?php wp_footer(); ?>
</body>
</html>
