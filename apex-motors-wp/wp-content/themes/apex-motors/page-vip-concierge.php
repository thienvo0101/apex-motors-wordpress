<?php
/**
 * Template Name: VIP Concierge
 *
 * Dedicated Private Viewing, Curated Test Drive & Bespoke Consultation Booking Page.
 * Uses unique vip-page-* input IDs so no IDs collide with the global footer modal.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$min_date   = wp_date( 'Y-m-d', strtotime( '+1 day' ) );
$max_date   = wp_date( 'Y-m-d', strtotime( '+90 days' ) );
$time_slots = apex_motors_get_booking_time_slots();
$vehicles   = get_posts(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);

$prefill_name  = '';
$prefill_email = '';
if ( is_user_logged_in() ) {
	$current_user  = wp_get_current_user();
	$prefill_name  = trim( (string) $current_user->display_name );
	$prefill_email = (string) $current_user->user_email;
}
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<header class="apex-page-header">
		<div class="apex-container">
			<nav class="apex-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'apex-motors' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'apex-motors' ); ?></a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php esc_html_e( 'VIP Concierge', 'apex-motors' ); ?></span>
			</nav>
			<span class="apex-eyebrow"><?php esc_html_e( 'By Private Invitation · Atelier Services', 'apex-motors' ); ?></span>
			<h1 class="apex-section__title"><?php esc_html_e( 'VIP Showroom Concierge', 'apex-motors' ); ?></h1>
			<p style="margin-top: var(--apex-space-2); max-width: 62ch;">
				<?php esc_html_e( 'Reserve a dedicated appointment with our brand specialists for closed-door vehicle inspections, curated test drives, or bespoke factory trim consultations.', 'apex-motors' ); ?>
			</p>
		</div>
	</header>

	<section class="apex-container apex-vip-layout">
		<aside class="apex-checkout-panel" aria-label="<?php esc_attr_e( 'Showroom Concierge Details', 'apex-motors' ); ?>">
			<span class="apex-eyebrow"><?php esc_html_e( 'Private Atelier Standards', 'apex-motors' ); ?></span>
			<h2 style="margin-top: var(--apex-space-2);"><?php esc_html_e( 'Tailored Around Your Schedule', 'apex-motors' ); ?></h2>
			<p style="font-size: var(--apex-text-sm);">
				<?php esc_html_e( 'Every appointment guarantees one-on-one access to our obsidian showroom lounge, full factory specification dossiers, and transparent USD reservation guidance.', 'apex-motors' ); ?>
			</p>

			<div class="apex-spec-grid" style="grid-template-columns: 1fr; margin-top: var(--apex-space-5);">
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val"><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_address' ) : '450 Rodeo Atelier Drive, Beverly Hills, CA 90210' ); ?></span>
				</div>
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Direct Line', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val apex-num"><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_phone' ) : '+1 (310) 555-0188' ); ?></span>
				</div>
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Concierge Email', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val"><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_email' ) : 'concierge@apexmotors.example' ); ?></span>
				</div>
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Hours', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val"><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_contact_hours' ) : 'Mon – Sat · 09:00 – 18:00' ); ?></span>
				</div>
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Booking Window', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val"><?php esc_html_e( '24 Hours to 90 Days Ahead', 'apex-motors' ); ?></span>
				</div>
				<div class="apex-spec-row">
					<span class="apex-spec-row__key"><?php esc_html_e( 'Inventory', 'apex-motors' ); ?></span>
					<span class="apex-spec-row__val"><?php esc_html_e( '100% Brand-New Allocations', 'apex-motors' ); ?></span>
				</div>
			</div>
		</aside>

		<div class="apex-checkout-panel">
			<form data-apex-vip-form novalidate>
				<input type="hidden" name="variation_id" value="0">

				<!-- Off-screen honeypot (must stay empty) -->
				<div class="apex-hp-field" aria-hidden="true">
					<label for="vip-page-website-url"><?php esc_html_e( 'Leave this field blank', 'apex-motors' ); ?></label>
					<input type="text" id="vip-page-website-url" name="website_url" value="" tabindex="-1" autocomplete="off">
				</div>

				<div class="apex-alert apex-alert--danger" data-apex-vip-error role="alert" hidden style="margin-bottom: var(--apex-space-4);"></div>

				<div class="apex-form-grid" data-apex-vip-fields>
					<fieldset style="border:0; padding:0; margin:0;">
						<legend class="apex-form-label" style="margin-bottom: var(--apex-space-2);"><?php esc_html_e( 'Select Experience *', 'apex-motors' ); ?></legend>
						<div class="apex-vip-types">
							<label class="apex-vip-type-card">
								<input type="radio" name="booking_type" value="private_viewing" checked>
								<strong><?php esc_html_e( 'Private Viewing', 'apex-motors' ); ?></strong>
								<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Private showroom walkthrough', 'apex-motors' ); ?></span>
							</label>
							<label class="apex-vip-type-card">
								<input type="radio" name="booking_type" value="test_drive">
								<strong><?php esc_html_e( 'Curated Test Drive', 'apex-motors' ); ?></strong>
								<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Performance evaluation session', 'apex-motors' ); ?></span>
							</label>
							<label class="apex-vip-type-card">
								<input type="radio" name="booking_type" value="concierge_consult">
								<strong><?php esc_html_e( 'Concierge Consult', 'apex-motors' ); ?></strong>
								<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Allocation & spec advisory', 'apex-motors' ); ?></span>
							</label>
						</div>
					</fieldset>

					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-page-product"><?php esc_html_e( 'Vehicle of Interest', 'apex-motors' ); ?></label>
						<select id="vip-page-product" name="product_id">
							<option value="0"><?php esc_html_e( 'General Showroom Consultation (No specific vehicle)', 'apex-motors' ); ?></option>
							<?php foreach ( $vehicles as $veh ) : ?>
								<option value="<?php echo esc_attr( (string) $veh->ID ); ?>">
									<?php echo esc_html( get_the_title( $veh->ID ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="apex-form-grid apex-form-grid--2">
						<div class="apex-form-group">
							<label class="apex-form-label" for="vip-page-date"><?php esc_html_e( 'Preferred Date *', 'apex-motors' ); ?></label>
							<input
								type="date"
								id="vip-page-date"
								name="preferred_date"
								min="<?php echo esc_attr( $min_date ); ?>"
								max="<?php echo esc_attr( $max_date ); ?>"
								value="<?php echo esc_attr( $min_date ); ?>"
								required
							>
						</div>

						<div class="apex-form-group">
							<label class="apex-form-label" for="vip-page-slot"><?php esc_html_e( 'Preferred Time Slot *', 'apex-motors' ); ?></label>
							<select id="vip-page-slot" name="time_slot" required>
								<?php foreach ( $time_slots as $slot ) : ?>
									<option value="<?php echo esc_attr( $slot ); ?>"><?php echo esc_html( $slot ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="apex-form-grid apex-form-grid--2">
						<div class="apex-form-group">
							<label class="apex-form-label" for="vip-page-name"><?php esc_html_e( 'Full Name *', 'apex-motors' ); ?></label>
							<input
								type="text"
								id="vip-page-name"
								name="client_name"
								value="<?php echo esc_attr( $prefill_name ); ?>"
								placeholder="<?php esc_attr_e( 'Alexander Vance', 'apex-motors' ); ?>"
								required
							>
						</div>

						<div class="apex-form-group">
							<label class="apex-form-label" for="vip-page-phone"><?php esc_html_e( 'Direct Phone *', 'apex-motors' ); ?></label>
							<input
								type="tel"
								id="vip-page-phone"
								name="client_phone"
								placeholder="<?php esc_attr_e( '+1 (310) 555-0194', 'apex-motors' ); ?>"
								required
							>
						</div>
					</div>

					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-page-email"><?php esc_html_e( 'Email Address *', 'apex-motors' ); ?></label>
						<input
							type="email"
							id="vip-page-email"
							name="client_email"
							value="<?php echo esc_attr( $prefill_email ); ?>"
							placeholder="<?php esc_attr_e( 'client@domain.com', 'apex-motors' ); ?>"
							required
						>
					</div>

					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-page-notes"><?php esc_html_e( 'Bespoke Requests / Notes', 'apex-motors' ); ?></label>
						<textarea
							id="vip-page-notes"
							name="notes"
							maxlength="1000"
							placeholder="<?php esc_attr_e( 'Share preferred paint liveries, financing questions, or accompanying guests...', 'apex-motors' ); ?>"
						></textarea>
					</div>

					<button type="submit" class="apex-btn apex-btn--primary apex-btn--full">
						<?php esc_html_e( 'Confirm VIP Appointment Request', 'apex-motors' ); ?>
					</button>
				</div>

				<div class="apex-vip-success" data-apex-vip-success role="status" aria-live="polite" hidden>
					<span class="apex-badge apex-badge--success"><?php esc_html_e( 'Appointment Requested', 'apex-motors' ); ?></span>
					<h3 style="margin-top: var(--apex-space-3);"><?php esc_html_e( 'Thank You — Your Concierge Request is Confirmed', 'apex-motors' ); ?></h3>
					<p>
						<?php esc_html_e( 'Booking Reference:', 'apex-motors' ); ?>
						<strong class="apex-num" data-apex-vip-ref></strong>
					</p>
					<p data-apex-vip-summary style="font-size: var(--apex-text-sm);"></p>
					<p style="font-size: var(--apex-text-sm);">
						<?php esc_html_e( 'Our showroom team will reach out directly to finalize your private session.', 'apex-motors' ); ?>
					</p>
					<div style="display:flex; flex-wrap:wrap; gap: var(--apex-space-3); margin-top: var(--apex-space-4);">
						<?php if ( is_user_logged_in() ) : ?>
							<a class="apex-btn apex-btn--gold apex-btn--sm" href="<?php echo esc_url( apex_motors_get_account_url( 'vip-bookings' ) ); ?>">
								<?php esc_html_e( 'Track in My Account', 'apex-motors' ); ?>
							</a>
						<?php endif; ?>
						<a class="apex-btn apex-btn--outline apex-btn--sm" href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>">
							<?php esc_html_e( 'Return to Showroom', 'apex-motors' ); ?>
						</a>
					</div>
				</div>
			</form>
		</div>
	</section>
</main>

<?php
get_footer();
