<?php
/**
 * Showroom Multi-Attribute Filter Rail (Desktop Sticky Sidebar & Mobile Drawer).
 *
 * Expects to render inside <form id="apex-filter-form"> with optional $args:
 * - initial_category (string)
 * - initial_brand    (string)
 * - initial_fuel     (string)
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$initial_category = isset( $args['initial_category'] ) ? sanitize_title( (string) $args['initial_category'] ) : '';
$initial_brand    = isset( $args['initial_brand'] ) ? sanitize_title( (string) $args['initial_brand'] ) : '';
$initial_fuel     = isset( $args['initial_fuel'] ) ? sanitize_title( (string) $args['initial_fuel'] ) : '';

$categories = taxonomy_exists( 'vehicle_category' ) ? get_terms(
	array(
		'taxonomy'   => 'vehicle_category',
		'hide_empty' => false,
		'orderby'    => 'name',
	)
) : array();
if ( is_wp_error( $categories ) || ! is_array( $categories ) ) {
	$categories = array();
}

$brands = taxonomy_exists( 'vehicle_brand' ) ? get_terms(
	array(
		'taxonomy'   => 'vehicle_brand',
		'hide_empty' => true,
		'orderby'    => 'name',
	)
) : array();
if ( is_wp_error( $brands ) || ! is_array( $brands ) ) {
	$brands = array();
}

$fuels = taxonomy_exists( 'vehicle_fuel' ) ? get_terms(
	array(
		'taxonomy'   => 'vehicle_fuel',
		'hide_empty' => false,
		'orderby'    => 'name',
	)
) : array();
if ( is_wp_error( $fuels ) || ! is_array( $fuels ) ) {
	$fuels = array();
}
?>

<aside id="apex-filter-sidebar" class="apex-filter-sidebar apex-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Showroom Filters', 'apex-motors' ); ?>">
	<div class="apex-filter-sidebar__head">
		<span class="apex-eyebrow"><?php esc_html_e( 'Filter Showroom', 'apex-motors' ); ?></span>
		<button type="button" class="apex-drawer__close" data-apex-modal-close aria-label="<?php esc_attr_e( 'Close Filters', 'apex-motors' ); ?>">
			<?php echo apex_motors_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</button>
	</div>
	<div class="apex-filter-rail">
		<div class="apex-filter-group">
			<label class="apex-filter-group__title" for="apex-filter-search" style="display:block;">
				<?php esc_html_e( 'Search Model', 'apex-motors' ); ?>
			</label>
			<input
				type="search"
				id="apex-filter-search"
				name="search"
				data-apex-filter="search"
				placeholder="<?php esc_attr_e( 'e.g. Ferrari 296, GT3 RS, V12...', 'apex-motors' ); ?>"
				autocomplete="off"
			>
		</div>

		<div class="apex-filter-group">
			<fieldset style="border:0; padding:0; margin:0;">
				<legend class="apex-filter-group__title"><?php esc_html_e( 'Vehicle Discipline', 'apex-motors' ); ?></legend>
				<div class="apex-pill-group">
					<label class="apex-filter-pill<?php echo '' === $initial_category ? ' is-active' : ''; ?>">
						<input
							type="radio"
							name="category"
							value=""
							data-apex-filter="category"
							class="apex-sr-only"
							<?php checked( '', $initial_category ); ?>
						>
						<span><?php esc_html_e( 'All', 'apex-motors' ); ?></span>
					</label>
					<?php foreach ( $categories as $cat_term ) : ?>
						<label class="apex-filter-pill<?php echo $initial_category === $cat_term->slug ? ' is-active' : ''; ?>">
							<input
								type="radio"
								name="category"
								value="<?php echo esc_attr( $cat_term->slug ); ?>"
								data-apex-filter="category"
								class="apex-sr-only"
								<?php checked( $initial_category, $cat_term->slug ); ?>
							>
							<span><?php echo esc_html( $cat_term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<?php if ( ! empty( $brands ) ) : ?>
			<div class="apex-filter-group">
				<fieldset style="border:0; padding:0; margin:0;">
					<legend class="apex-filter-group__title"><?php esc_html_e( 'Marque / Brand', 'apex-motors' ); ?></legend>
					<div class="apex-checklist">
						<?php foreach ( $brands as $brand_term ) : ?>
							<label class="apex-checklist__item">
								<span class="apex-checklist__left">
									<input
										type="checkbox"
										name="brand"
										value="<?php echo esc_attr( $brand_term->slug ); ?>"
										data-apex-filter="brand"
										<?php checked( $initial_brand, $brand_term->slug ); ?>
									>
									<span><?php echo esc_html( $brand_term->name ); ?></span>
								</span>
								<span class="apex-checklist__count apex-num" data-apex-facet-brand="<?php echo esc_attr( $brand_term->slug ); ?>">
									<?php echo esc_html( (string) absint( $brand_term->count ) ); ?>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $fuels ) ) : ?>
			<div class="apex-filter-group">
				<fieldset style="border:0; padding:0; margin:0;">
					<legend class="apex-filter-group__title"><?php esc_html_e( 'Powertrain / Fuel', 'apex-motors' ); ?></legend>
					<div class="apex-checklist">
						<?php foreach ( $fuels as $fuel_term ) : ?>
							<label class="apex-checklist__item">
								<span class="apex-checklist__left">
									<input
										type="checkbox"
										name="fuel"
										value="<?php echo esc_attr( $fuel_term->slug ); ?>"
										data-apex-filter="fuel"
										<?php checked( $initial_fuel, $fuel_term->slug ); ?>
									>
									<span><?php echo esc_html( $fuel_term->name ); ?></span>
								</span>
								<span class="apex-checklist__count apex-num" data-apex-facet-fuel="<?php echo esc_attr( $fuel_term->slug ); ?>">
									<?php echo esc_html( (string) absint( $fuel_term->count ) ); ?>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			</div>
		<?php endif; ?>

		<div class="apex-filter-group">
			<span class="apex-filter-group__title" style="display:block;"><?php esc_html_e( 'MSRP Range (USD)', 'apex-motors' ); ?></span>
			<div class="apex-range-pair">
				<div class="apex-form-group">
					<label class="apex-sr-only" for="apex-filter-min-price"><?php esc_html_e( 'Minimum Price (USD)', 'apex-motors' ); ?></label>
					<input
						type="number"
						id="apex-filter-min-price"
						name="min_price"
						data-apex-filter="min_price"
						min="0"
						step="5000"
						placeholder="<?php esc_attr_e( 'Min $', 'apex-motors' ); ?>"
					>
				</div>
				<div class="apex-form-group">
					<label class="apex-sr-only" for="apex-filter-max-price"><?php esc_html_e( 'Maximum Price (USD)', 'apex-motors' ); ?></label>
					<input
						type="number"
						id="apex-filter-max-price"
						name="max_price"
						data-apex-filter="max_price"
						min="0"
						step="5000"
						placeholder="<?php esc_attr_e( 'Max $', 'apex-motors' ); ?>"
					>
				</div>
			</div>
		</div>

		<div class="apex-filter-group">
			<span class="apex-filter-group__title" style="display:block;"><?php esc_html_e( 'Horsepower (HP)', 'apex-motors' ); ?></span>
			<div class="apex-range-pair">
				<div class="apex-form-group">
					<label class="apex-sr-only" for="apex-filter-min-hp"><?php esc_html_e( 'Minimum Horsepower', 'apex-motors' ); ?></label>
					<input
						type="number"
						id="apex-filter-min-hp"
						name="min_hp"
						data-apex-filter="min_hp"
						min="0"
						max="3000"
						step="50"
						placeholder="<?php esc_attr_e( 'Min HP', 'apex-motors' ); ?>"
					>
				</div>
				<div class="apex-form-group">
					<label class="apex-sr-only" for="apex-filter-max-hp"><?php esc_html_e( 'Maximum Horsepower', 'apex-motors' ); ?></label>
					<input
						type="number"
						id="apex-filter-max-hp"
						name="max_hp"
						data-apex-filter="max_hp"
						min="0"
						max="3000"
						step="50"
						placeholder="<?php esc_attr_e( 'Max HP', 'apex-motors' ); ?>"
					>
				</div>
			</div>
		</div>

		<div>
			<button type="button" class="apex-btn apex-btn--ghost apex-btn--sm apex-btn--full" data-apex-filter-reset>
				<?php esc_html_e( 'Reset All Filters', 'apex-motors' ); ?>
			</button>
		</div>
	</div>
</aside>
