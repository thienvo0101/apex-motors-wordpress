<?php
/**
 * USD On-Road Price & Financing Calculator Template Part.
 *
 * Synced dynamically via window.ApexFinancingConfig and apex:variation-changed events.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$settings    = apex_motors_get_core_settings();
$msrp        = isset( $args['msrp'] ) ? max( 0.0, (float) $args['msrp'] ) : 0.0;
$deposit     = isset( $args['deposit'] ) ? max( 0.0, (float) $args['deposit'] ) : 5000.0;
$default_tax = round( (float) ( $settings['default_tax_rate'] ?? 8.25 ), 3 );
$default_reg = round( (float) ( $settings['default_reg_fee'] ?? 1250.00 ), 2 );
$default_doc = round( (float) ( $settings['default_doc_fee'] ?? 995.00 ), 2 );
$default_apr = round( (float) ( $settings['default_apr'] ?? 6.49 ), 2 );
?>

<div id="apex-financing-calculator" class="apex-calculator" data-initial-msrp="<?php echo esc_attr( (string) $msrp ); ?>" data-initial-deposit="<?php echo esc_attr( (string) $deposit ); ?>">
	<div class="apex-calculator__controls">
		<div>
			<span class="apex-eyebrow"><?php esc_html_e( 'Bespoke Financial Modeling', 'apex-motors' ); ?></span>
			<h2 class="apex-section__title"><?php esc_html_e( 'On-Road Price & Financing Calculator', 'apex-motors' ); ?></h2>
			<p style="margin-top: var(--apex-space-2); font-size: var(--apex-text-sm);">
				<?php esc_html_e( 'Estimates update automatically whenever you switch factory trim or exterior livery above.', 'apex-motors' ); ?>
			</p>
		</div>

		<div class="apex-form-grid apex-form-grid--2">
			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-region"><?php esc_html_e( 'Region / Tax Preset', 'apex-motors' ); ?></label>
				<select id="apex-calc-region" data-calc="region">
					<option value="us_california"><?php esc_html_e( 'California (Est. 8.25%)', 'apex-motors' ); ?></option>
					<option value="us_florida"><?php esc_html_e( 'Florida (Est. 6.00%)', 'apex-motors' ); ?></option>
					<option value="us_texas"><?php esc_html_e( 'Texas (Est. 6.25%)', 'apex-motors' ); ?></option>
					<option value="us_new_york"><?php esc_html_e( 'New York (Est. 8.875%)', 'apex-motors' ); ?></option>
					<option value="export_exempt"><?php esc_html_e( "Tax-Exempt / Int'l Export (0.00%)", 'apex-motors' ); ?></option>
					<option value="custom"><?php esc_html_e( 'Custom Tax Rate', 'apex-motors' ); ?></option>
				</select>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-tax"><?php esc_html_e( 'Sales / Luxury Tax (%)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-tax"
					data-calc="tax_rate"
					min="0"
					max="30"
					step="0.05"
					value="<?php echo esc_attr( (string) $default_tax ); ?>"
				>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-reg"><?php esc_html_e( 'Registration Fee (USD)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-reg"
					data-calc="reg_fee"
					min="0"
					max="50000"
					step="50"
					value="<?php echo esc_attr( (string) $default_reg ); ?>"
				>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-doc"><?php esc_html_e( 'Documentation / PDI Fee (USD)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-doc"
					data-calc="doc_fee"
					min="0"
					max="50000"
					step="50"
					value="<?php echo esc_attr( (string) $default_doc ); ?>"
				>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-down-pct"><?php esc_html_e( 'Down Payment (%)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-down-pct"
					data-calc="down_pct"
					min="0"
					max="100"
					step="1"
					value="20"
				>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-down-amt"><?php esc_html_e( 'Down Payment (USD)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-down-amt"
					data-calc="down_amount"
					min="0"
					step="500"
					value="0"
				>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-term"><?php esc_html_e( 'Loan Term (Months)', 'apex-motors' ); ?></label>
				<select id="apex-calc-term" data-calc="term">
					<option value="24"><?php esc_html_e( '24 Months', 'apex-motors' ); ?></option>
					<option value="36"><?php esc_html_e( '36 Months', 'apex-motors' ); ?></option>
					<option value="48"><?php esc_html_e( '48 Months', 'apex-motors' ); ?></option>
					<option value="60" selected><?php esc_html_e( '60 Months', 'apex-motors' ); ?></option>
					<option value="72"><?php esc_html_e( '72 Months', 'apex-motors' ); ?></option>
				</select>
			</div>

			<div class="apex-form-group">
				<label class="apex-form-label" for="apex-calc-apr"><?php esc_html_e( 'Annual Interest Rate (APR %)', 'apex-motors' ); ?></label>
				<input
					type="number"
					id="apex-calc-apr"
					data-calc="apr"
					min="0"
					max="25"
					step="0.01"
					value="<?php echo esc_attr( (string) $default_apr ); ?>"
				>
			</div>
		</div>

		<label style="display:inline-flex; align-items:center; gap: var(--apex-space-3); font-size: var(--apex-text-sm); cursor:pointer;">
			<input type="checkbox" id="apex-calc-apply-deposit" data-calc="apply_deposit" checked>
			<span>
				<?php
				printf(
					/* translators: %s: formatted deposit USD */
					esc_html__( 'Credit Online Reservation Deposit (%s) toward Down Payment', 'apex-motors' ),
					esc_html( apex_motors_format_usd( $deposit, 2 ) )
				);
				?>
			</span>
		</label>
	</div>

	<div class="apex-calculator__summary" aria-live="polite" aria-atomic="true">
		<div>
			<span class="apex-eyebrow"><?php esc_html_e( 'Estimated Monthly Payment', 'apex-motors' ); ?></span>
			<div class="apex-calculator__monthly apex-num" data-calc-out="monthly">$0.00</div>
			<span class="apex-text-muted" style="font-size: var(--apex-text-xs);">
				<?php esc_html_e( 'USD / month · Supports 0.00% promotional APR & 100% cash', 'apex-motors' ); ?>
			</span>
		</div>

		<div class="apex-calculator__breakdown">
			<div class="apex-calculator__line">
				<span><?php esc_html_e( 'Base Vehicle MSRP', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="msrp"><?php echo esc_html( apex_motors_format_usd( $msrp, 2 ) ); ?></strong>
			</div>
			<div class="apex-calculator__line">
				<span><?php esc_html_e( 'Estimated Sales / Luxury Tax', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="tax">$0.00</strong>
			</div>
			<div class="apex-calculator__line">
				<span><?php esc_html_e( 'Registration & Documentation Fees', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="fees">$0.00</strong>
			</div>
			<div class="apex-calculator__line apex-calculator__line--total">
				<span><?php esc_html_e( 'Estimated Total On-Road Price', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="on_road">$0.00</strong>
			</div>
			<div class="apex-calculator__line">
				<span><?php esc_html_e( 'Financed Loan Principal', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="principal">$0.00</strong>
			</div>
			<div class="apex-calculator__line">
				<span><?php esc_html_e( 'Estimated Total Interest', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="total_interest">$0.00</strong>
			</div>
			<div class="apex-calculator__line apex-calculator__line--total">
				<span><?php esc_html_e( 'Total Estimated Acquisition Cost', 'apex-motors' ); ?></span>
				<strong class="apex-num" data-calc-out="total_cost">$0.00</strong>
			</div>
		</div>

		<p class="apex-text-muted" style="font-size: var(--apex-text-xs);">
			<?php esc_html_e( 'Illustrative estimate only. Final tax, title, and financing terms are confirmed during private showroom handover.', 'apex-motors' ); ?>
		</p>
	</div>
</div>
