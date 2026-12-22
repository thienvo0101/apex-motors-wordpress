<?php
/**
 * Template Name: Compare Vehicles
 *
 * Side-by-Side 2–3 Vehicle Specification Comparison Page (/compare/).
 * Hydrated cleanly by compare.js calling GET /wp-json/apex-motors/v1/compare?ids=...
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$all_vehicles = get_posts(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<header class="apex-page-header">
		<div class="apex-container">
			<nav class="apex-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'apex-motors' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'apex-motors' ); ?></a>
				<span aria-hidden="true">/</span>
				<span aria-current="page"><?php esc_html_e( 'Compare Vehicles', 'apex-motors' ); ?></span>
			</nav>
			<span class="apex-eyebrow"><?php esc_html_e( 'Telemetry Benchmark · Up to 3 Allocations', 'apex-motors' ); ?></span>
			<h1 class="apex-section__title"><?php esc_html_e( 'Side-by-Side Comparison', 'apex-motors' ); ?></h1>
			<p style="margin-top: var(--apex-space-2); max-width: 60ch;">
				<?php esc_html_e( 'Evaluate factory-new Supercars and Superbikes head-to-head across horsepower, acceleration, top speed, curb weight, and USD pricing. Best-in-group metrics highlight automatically.', 'apex-motors' ); ?>
			</p>
		</div>
	</header>

	<section id="apex-compare-page" class="apex-section">
		<div class="apex-container">
			<div class="apex-compare-toolbar">
				<div class="apex-compare-picker">
					<label class="apex-form-label" for="apex-compare-select"><?php esc_html_e( 'Add Vehicle', 'apex-motors' ); ?></label>
					<select id="apex-compare-select" data-apex-compare-picker>
						<option value=""><?php esc_html_e( 'Select a flagship model...', 'apex-motors' ); ?></option>
						<?php foreach ( $all_vehicles as $veh ) : ?>
							<option value="<?php echo esc_attr( (string) $veh->ID ); ?>">
								<?php echo esc_html( get_the_title( $veh->ID ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<button type="button" class="apex-btn apex-btn--outline apex-btn--sm" data-apex-compare-picker-add>
						<?php esc_html_e( 'Add to Matrix', 'apex-motors' ); ?>
					</button>
				</div>

				<button type="button" class="apex-btn apex-btn--ghost apex-btn--sm" data-apex-compare-clear>
					<?php esc_html_e( 'Clear Comparison', 'apex-motors' ); ?>
				</button>
			</div>

			<div data-apex-compare-root aria-live="polite">
				<div class="apex-empty-state">
					<span class="apex-eyebrow"><?php esc_html_e( 'Comparison Matrix', 'apex-motors' ); ?></span>
					<h2><?php esc_html_e( 'Select 2 to 3 Vehicles to Compare', 'apex-motors' ); ?></h2>
					<p><?php esc_html_e( 'Choose models from the picker above or click the Compare icon on any vehicle card in the Showroom.', 'apex-motors' ); ?></p>
					<a class="apex-btn apex-btn--primary" href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>">
						<?php esc_html_e( 'Browse Showroom', 'apex-motors' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
