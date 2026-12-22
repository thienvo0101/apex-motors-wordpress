<?php
/**
 * Showroom Catalog & Vehicle Taxonomy Archive Template.
 *
 * Overrides WooCommerce archive-product.php cleanly with server-rendered initial
 * allocations (for fast LCP & SEO) progressively enhanced by showroom-filter.js.
 *
 * @package ApexMotorsTheme
 * @version 8.6.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$initial_category = '';
$initial_brand    = '';
$initial_fuel     = '';
$page_title       = __( 'The Showroom', 'apex-motors' );
$page_subtitle    = __( 'Factory-new Supercars and Superbikes available for immediate online allocation deposit.', 'apex-motors' );

$queried = get_queried_object();
if ( $queried instanceof \WP_Term ) {
	$page_title = $queried->name;
	if ( '' !== $queried->description ) {
		$page_subtitle = $queried->description;
	}
	if ( 'vehicle_category' === $queried->taxonomy ) {
		$initial_category = $queried->slug;
	} elseif ( 'vehicle_brand' === $queried->taxonomy ) {
		$initial_brand = $queried->slug;
	} elseif ( 'vehicle_fuel' === $queried->taxonomy ) {
		$initial_fuel = $queried->slug;
	}
}

global $wp_query;
$found_posts = isset( $wp_query->found_posts ) ? absint( $wp_query->found_posts ) : 0;
$shown_posts = isset( $wp_query->post_count ) ? absint( $wp_query->post_count ) : 0;
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<div
		id="apex-showroom-app"
		data-initial-category="<?php echo esc_attr( $initial_category ); ?>"
		data-initial-brand="<?php echo esc_attr( $initial_brand ); ?>"
		data-initial-fuel="<?php echo esc_attr( $initial_fuel ); ?>"
	>
		<form id="apex-filter-form" method="get" action="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>">
			<header class="apex-showroom-header">
				<div class="apex-container">
					<nav class="apex-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'apex-motors' ); ?>">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'apex-motors' ); ?></a>
						<span aria-hidden="true">/</span>
						<?php if ( $queried instanceof \WP_Term ) : ?>
							<a href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></a>
							<span aria-hidden="true">/</span>
							<span aria-current="page"><?php echo esc_html( $page_title ); ?></span>
						<?php else : ?>
							<span aria-current="page"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></span>
						<?php endif; ?>
					</nav>

					<div class="apex-showroom-header__row">
						<div>
							<span class="apex-eyebrow"><?php esc_html_e( '100% Brand-New Inventory · USD', 'apex-motors' ); ?></span>
							<h1 class="apex-section__title"><?php echo esc_html( $page_title ); ?></h1>
							<p style="margin-top: var(--apex-space-2); max-width: 60ch;"><?php echo esc_html( $page_subtitle ); ?></p>
						</div>

						<div class="apex-showroom-header__controls">
							<p id="apex-result-count" class="apex-showroom-count apex-num" aria-live="polite" aria-atomic="true">
								<?php
								printf(
									/* translators: 1: shown items, 2: total items */
									esc_html__( 'Showing %1$d of %2$d vehicles', 'apex-motors' ),
									$shown_posts,
									$found_posts
								);
								?>
							</p>

							<div class="apex-showroom-sort">
								<label class="apex-form-label" for="apex-filter-sort"><?php esc_html_e( 'Sort', 'apex-motors' ); ?></label>
								<select id="apex-filter-sort" name="sort" data-apex-filter="sort">
									<option value="featured"><?php esc_html_e( 'Featured Allocations', 'apex-motors' ); ?></option>
									<option value="price_asc"><?php esc_html_e( 'MSRP: Low to High', 'apex-motors' ); ?></option>
									<option value="price_desc"><?php esc_html_e( 'MSRP: High to Low', 'apex-motors' ); ?></option>
									<option value="hp_desc"><?php esc_html_e( 'Horsepower: High to Low', 'apex-motors' ); ?></option>
									<option value="newest"><?php esc_html_e( 'Newest Model Year', 'apex-motors' ); ?></option>
								</select>
							</div>
						</div>
					</div>

					<div id="apex-active-filters" class="apex-filter-chips" aria-label="<?php esc_attr_e( 'Active Filters', 'apex-motors' ); ?>"></div>
				</div>
			</header>

			<div class="apex-container">
				<div class="apex-mobile-filter-bar">
					<button
						type="button"
						class="apex-btn apex-btn--outline apex-btn--sm"
						data-apex-drawer-open="apex-filter-sidebar"
						aria-controls="apex-filter-sidebar"
						aria-expanded="false"
					>
						<?php echo apex_motors_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php esc_html_e( 'Filter Vehicles', 'apex-motors' ); ?></span>
					</button>
					<button type="button" class="apex-btn apex-btn--ghost apex-btn--sm" data-apex-filter-reset>
						<?php esc_html_e( 'Reset', 'apex-motors' ); ?>
					</button>
				</div>

				<div class="apex-showroom-layout">
					<?php
					get_template_part(
						'template-parts/showroom-filters',
						null,
						array(
							'initial_category' => $initial_category,
							'initial_brand'    => $initial_brand,
							'initial_fuel'     => $initial_fuel,
						)
					);
					?>

					<div>
						<div id="apex-vehicle-grid" class="apex-vehicle-grid apex-showroom-grid" aria-busy="false">
							<?php
							if ( have_posts() ) :
								while ( have_posts() ) :
									the_post();
									get_template_part(
										'template-parts/vehicle-card',
										null,
										array( 'product_id' => absint( get_the_ID() ) )
									);
								endwhile;
							else :
								?>
								<div class="apex-empty-state" style="grid-column: 1 / -1;">
									<span class="apex-eyebrow"><?php esc_html_e( 'No Allocations Found', 'apex-motors' ); ?></span>
									<h2><?php esc_html_e( 'No Vehicles Match Your Selection', 'apex-motors' ); ?></h2>
									<p><?php esc_html_e( 'Adjust your specification filters or reset to browse all available brand-new allocations.', 'apex-motors' ); ?></p>
									<button type="button" class="apex-btn apex-btn--outline" data-apex-filter-reset>
										<?php esc_html_e( 'Reset All Filters', 'apex-motors' ); ?>
									</button>
								</div>
								<?php
							endif;
							?>
						</div>

						<nav id="apex-showroom-pagination" class="apex-pagination" aria-label="<?php esc_attr_e( 'Showroom Pagination', 'apex-motors' ); ?>">
							<?php
							$total_pages = isset( $wp_query->max_num_pages ) ? absint( $wp_query->max_num_pages ) : 1;
							$paged       = max( 1, absint( get_query_var( 'paged' ) ) );
							if ( $total_pages > 1 ) :
								for ( $i = 1; $i <= $total_pages; $i++ ) :
									?>
									<a
										class="apex-pagination__btn apex-num<?php echo $i === $paged ? ' is-active' : ''; ?>"
										href="<?php echo esc_url( get_pagenum_link( $i ) ); ?>"
										data-page="<?php echo esc_attr( (string) $i ); ?>"
										<?php echo $i === $paged ? 'aria-current="page"' : ''; ?>
									>
										<?php echo esc_html( (string) $i ); ?>
									</a>
									<?php
								endfor;
							endif;
							?>
						</nav>
					</div>
				</div>
			</div>
		</form>
	</div>
</main>

<?php
get_footer();
