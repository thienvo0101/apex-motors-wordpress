<?php
/**
 * Accessible Global VIP Private Viewing / Test Drive / Consultation Booking Modal.
 *
 * Triggered from Header, Vehicle Cards, Homepage, or Single Vehicle pages via
 * [data-apex-vip-trigger] and handled by assets/js/vip-booking.js.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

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

<div
	id="apex-vip-modal"
	class="apex-modal"
	role="dialog"
	aria-modal="true"
	aria-labelledby="apex-vip-modal-title"
	hidden
>
	<div class="apex-modal__backdrop" data-apex-modal-close></div>
	<div class="apex-modal__dialog">
		<div class="apex-modal__header">
			<div>
				<span class="apex-eyebrow"><?php esc_html_e( 'Private Atelier Appointment', 'apex-motors' ); ?></span>
				<h2 id="apex-vip-modal-title" class="apex-section__title"><?php esc_html_e( 'Book VIP Concierge', 'apex-motors' ); ?></h2>
				<p class="apex-text-muted" style="font-size: var(--apex-text-xs); margin-top: 4px;" data-apex-vip-vehicle-label hidden></p>
			</div>
			<button type="button" class="apex-modal__close" data-apex-modal-close aria-label="<?php esc_attr_e( 'Close VIP Booking Dialog', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>

		<form data-apex-vip-form novalidate>
			<input type="hidden" name="variation_id" value="0">

			<!-- Off-screen honeypot (must stay empty) -->
			<div class="apex-hp-field" aria-hidden="true">
				<label for="vip-modal-website-url"><?php esc_html_e( 'Leave this field blank', 'apex-motors' ); ?></label>
				<input type="text" id="vip-modal-website-url" name="website_url" value="" tabindex="-1" autocomplete="off">
			</div>

			<div class="apex-alert apex-alert--danger" data-apex-vip-error role="alert" hidden style="margin-bottom: var(--apex-space-4);"></div>

			<div class="apex-form-grid" data-apex-vip-fields>
				<fieldset style="border:0; padding:0; margin:0;">
					<legend class="apex-form-label" style="margin-bottom: var(--apex-space-2);"><?php esc_html_e( 'Appointment Experience', 'apex-motors' ); ?></legend>
					<div class="apex-vip-types">
						<label class="apex-vip-type-card">
							<input type="radio" name="booking_type" value="private_viewing" checked>
							<strong><?php esc_html_e( 'Private Viewing', 'apex-motors' ); ?></strong>
							<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Closed-door atelier inspection', 'apex-motors' ); ?></span>
						</label>
						<label class="apex-vip-type-card">
							<input type="radio" name="booking_type" value="test_drive">
							<strong><?php esc_html_e( 'Curated Test Drive', 'apex-motors' ); ?></strong>
							<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Chauffeured route briefing', 'apex-motors' ); ?></span>
						</label>
						<label class="apex-vip-type-card">
							<input type="radio" name="booking_type" value="concierge_consult">
							<strong><?php esc_html_e( 'Concierge Consult', 'apex-motors' ); ?></strong>
							<span class="apex-text-muted" style="font-size: var(--apex-text-xs);"><?php esc_html_e( 'Bespoke trim & allocation advice', 'apex-motors' ); ?></span>
						</label>
					</div>
				</fieldset>

				<div class="apex-form-group">
					<label class="apex-form-label" for="vip-modal-product"><?php esc_html_e( 'Vehicle of Interest', 'apex-motors' ); ?></label>
					<select id="vip-modal-product" name="product_id" data-apex-autofocus>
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
						<label class="apex-form-label" for="vip-modal-date"><?php esc_html_e( 'Preferred Date *', 'apex-motors' ); ?></label>
						<input
							type="date"
							id="vip-modal-date"
							name="preferred_date"
							min="<?php echo esc_attr( $min_date ); ?>"
							max="<?php echo esc_attr( $max_date ); ?>"
							value="<?php echo esc_attr( $min_date ); ?>"
							required
						>
					</div>

					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-modal-slot"><?php esc_html_e( 'Preferred Time Slot *', 'apex-motors' ); ?></label>
						<select id="vip-modal-slot" name="time_slot" required>
							<?php foreach ( $time_slots as $slot ) : ?>
								<option value="<?php echo esc_attr( $slot ); ?>"><?php echo esc_html( $slot ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>

				<div class="apex-form-grid apex-form-grid--2">
					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-modal-name"><?php esc_html_e( 'Full Name *', 'apex-motors' ); ?></label>
						<input
							type="text"
							id="vip-modal-name"
							name="client_name"
							value="<?php echo esc_attr( $prefill_name ); ?>"
							placeholder="<?php esc_attr_e( 'Alexander Vance', 'apex-motors' ); ?>"
							required
						>
					</div>

					<div class="apex-form-group">
						<label class="apex-form-label" for="vip-modal-phone"><?php esc_html_e( 'Direct Phone *', 'apex-motors' ); ?></label>
						<input
							type="tel"
							id="vip-modal-phone"
							name="client_phone"
							placeholder="<?php esc_attr_e( '+1 (310) 555-0194', 'apex-motors' ); ?>"
							required
						>
					</div>
				</div>

				<div class="apex-form-group">
					<label class="apex-form-label" for="vip-modal-email"><?php esc_html_e( 'Email Address *', 'apex-motors' ); ?></label>
					<input
						type="email"
						id="vip-modal-email"
						name="client_email"
						value="<?php echo esc_attr( $prefill_email ); ?>"
						placeholder="<?php esc_attr_e( 'client@domain.com', 'apex-motors' ); ?>"
						required
					>
				</div>

				<div class="apex-form-group">
					<label class="apex-form-label" for="vip-modal-notes"><?php esc_html_e( 'Bespoke Requests / Notes', 'apex-motors' ); ?></label>
					<textarea
						id="vip-modal-notes"
						name="notes"
						maxlength="1000"
						placeholder="<?php esc_attr_e( 'Preferred exterior finish, carbon packages, or hospitality requests...', 'apex-motors' ); ?>"
					></textarea>
				</div>

				<button type="submit" class="apex-btn apex-btn--primary apex-btn--full">
					<?php esc_html_e( 'Request VIP Appointment', 'apex-motors' ); ?>
				</button>
			</div>

			<div class="apex-vip-success" data-apex-vip-success role="status" aria-live="polite" hidden>
				<span class="apex-badge apex-badge--success"><?php esc_html_e( 'Request Received', 'apex-motors' ); ?></span>
				<h3 style="margin-top: var(--apex-space-3);"><?php esc_html_e( 'Your Concierge Appointment is Registered', 'apex-motors' ); ?></h3>
				<p>
					<?php esc_html_e( 'Booking Reference:', 'apex-motors' ); ?>
					<strong class="apex-num" data-apex-vip-ref></strong>
				</p>
				<p data-apex-vip-summary style="font-size: var(--apex-text-sm);"></p>
				<p style="font-size: var(--apex-text-sm);">
					<?php esc_html_e( 'Our private showroom director will confirm your slot shortly. Logged-in clients can track live confirmation status inside My Account → VIP Bookings.', 'apex-motors' ); ?>
				</p>
				<div style="display:flex; flex-wrap:wrap; gap: var(--apex-space-3); margin-top: var(--apex-space-4);">
					<?php if ( is_user_logged_in() ) : ?>
						<a class="apex-btn apex-btn--gold apex-btn--sm" href="<?php echo esc_url( apex_motors_get_account_url( 'vip-bookings' ) ); ?>">
							<?php esc_html_e( 'View My VIP Bookings', 'apex-motors' ); ?>
						</a>
					<?php endif; ?>
					<button type="button" class="apex-btn apex-btn--outline apex-btn--sm" data-apex-modal-close>
						<?php esc_html_e( 'Close', 'apex-motors' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
</div>
