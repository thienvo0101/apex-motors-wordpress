<?php
/**
 * Dark Luxury My Account Saved Wishlist theme override.
 *
 * Supersedes plugin fallback templates/myaccount/wishlist.php while wiring
 * exact Shared DOM Contract attributes for wishlist.js, compare.js, and vip-booking.js.
 *
 * @package ApexMotorsTheme
 * @var \WC_Product[] $wishlist_products Saved published vehicle products.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

if ( ! isset( $wishlist_products ) || ! is_array( $wishlist_products ) ) {
	$wishlist_products = class_exists( '\ApexMotors\Account\My_Account_Endpoints' )
		? \ApexMotors\Account\My_Account_Endpoints::get_current_user_wishlist_products()
		: array();
}

$showroom_url = function_exists( 'apex_motors_get_showroom_url' ) ? apex_motors_get_showroom_url() : home_url( '/showroom/' );
$is_empty     = empty( $wishlist_products );
?>
<section aria-labelledby="apex-wishlist-heading">
	<header style="margin-bottom: var(--apex-space-6);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Personal Collection', 'apex-motors' ); ?></span>
		<h2 id="apex-wishlist-heading" style="margin: var(--apex-space-2) 0 var(--apex-space-2);">
			<?php esc_html_e( 'Saved Wishlist', 'apex-motors' ); ?>
		</h2>
		<p>
			<?php esc_html_e( 'Compare saved brand-new flagships, schedule a private showroom viewing, or proceed directly to build allocation.', 'apex-motors' ); ?>
		</p>
	</header>

	<div class="apex-empty-state" data-apex-wishlist-empty <?php echo $is_empty ? '' : 'hidden'; ?>>
		<p style="margin-bottom: var(--apex-space-5);">
			<?php esc_html_e( 'Your personal wishlist is currently empty. Save vehicles while exploring the showroom to curate your collection.', 'apex-motors' ); ?>
		</p>
		<a class="apex-btn apex-btn--gold" href="<?php echo esc_url( $showroom_url ); ?>">
			<?php esc_html_e( 'Explore Showroom', 'apex-motors' ); ?>
		</a>
	</div>

	<?php if ( ! $is_empty ) : ?>
		<div
			class="apex-showroom-grid"
			data-apex-wishlist-grid
			style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: var(--apex-space-5);"
		>
			<?php foreach ( $wishlist_products as $product ) : ?>
				<?php
				if ( ! $product instanceof \WC_Product ) {
					continue;
				}
				$product_id    = (int) $product->get_id();
				$title         = $product->get_name();
				$permalink     = (string) get_permalink( $product_id );
				$brand_term    = function_exists( 'apex_motors_get_primary_term' ) ? apex_motors_get_primary_term( $product_id, 'vehicle_brand' ) : null;
				$category_term = function_exists( 'apex_motors_get_primary_term' ) ? apex_motors_get_primary_term( $product_id, 'vehicle_category' ) : null;
				$specs         = function_exists( 'apex_motors_get_vehicle_specs' ) ? apex_motors_get_vehicle_specs( $product_id ) : array();
				$msrp_range    = function_exists( 'apex_motors_get_vehicle_msrp_range' ) ? apex_motors_get_vehicle_msrp_range( $product_id ) : array( 'formatted' => '' );
				$deposit_usd   = function_exists( 'apex_motors_get_vehicle_deposit' ) ? apex_motors_get_vehicle_deposit( $product_id ) : 5000.0;
				$deposit_fmt   = function_exists( 'apex_motors_format_usd' ) ? apex_motors_format_usd( $deposit_usd, 0 ) : '$' . number_format( $deposit_usd, 0 );

				$thumb_url = get_the_post_thumbnail_url( $product_id, 'apex-vehicle-card' );
				if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
					$thumb_url = function_exists( 'apex_motors_get_placeholder_image_url' ) ? apex_motors_get_placeholder_image_url() : wc_placeholder_img_src();
				}

				$svg_allow = array(
					'svg' => array( 'class' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true ),
					'use' => array( 'href' => true ),
				);
				?>
				<article class="apex-card" data-apex-wishlist-card="<?php echo esc_attr( (string) $product_id ); ?>">
					<div class="apex-card__media">
						<a href="<?php echo esc_url( $permalink ); ?>">
							<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" />
						</a>
						<?php if ( $category_term instanceof \WP_Term ) : ?>
							<div class="apex-card__top-left">
								<span class="apex-badge apex-badge--gold"><?php echo esc_html( $category_term->name ); ?></span>
							</div>
						<?php endif; ?>
						<div class="apex-card__actions">
							<button
								type="button"
								class="apex-card__icon-btn"
								data-apex-compare-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-product-title="<?php echo esc_attr( $title ); ?>"
								data-product-thumb="<?php echo esc_url( $thumb_url ); ?>"
								data-product-msrp="<?php echo esc_attr( (string) ( $msrp_range['formatted'] ?? '' ) ); ?>"
								aria-pressed="false"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle name */ __( 'Compare %s', 'apex-motors' ), $title ) ); ?>"
							>
								<?php echo function_exists( 'apex_motors_icon' ) ? wp_kses( apex_motors_icon( 'compare' ), $svg_allow ) : ''; ?>
							</button>
							<button
								type="button"
								class="apex-card__icon-btn apex-card__icon-btn--wishlist"
								data-apex-wishlist-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-wishlist-remove-card="1"
								aria-pressed="true"
								aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle name */ __( 'Remove %s from wishlist', 'apex-motors' ), $title ) ); ?>"
							>
								<?php echo function_exists( 'apex_motors_icon' ) ? wp_kses( apex_motors_icon( 'trash' ), $svg_allow ) : ''; ?>
							</button>
						</div>
					</div>

					<div class="apex-card__body">
						<div class="apex-card__meta">
							<?php if ( $brand_term instanceof \WP_Term ) : ?>
								<span class="apex-eyebrow"><?php echo esc_html( $brand_term->name ); ?></span>
							<?php endif; ?>
							<?php if ( ! empty( $specs['model_year'] ) ) : ?>
								<span class="apex-text-muted apex-num" style="font-size: var(--apex-text-xs);"><?php echo esc_html( (string) $specs['model_year'] ); ?></span>
							<?php endif; ?>
						</div>

						<h3 class="apex-card__title">
							<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
						</h3>

						<div class="apex-card__specs">
							<div class="apex-card__spec-item">
								<span class="apex-card__spec-label"><?php esc_html_e( 'Power', 'apex-motors' ); ?></span>
								<span class="apex-card__spec-val apex-num">
									<?php echo ! empty( $specs['horsepower'] ) ? esc_html( (string) $specs['horsepower'] . ' HP' ) : '&mdash;'; ?>
								</span>
							</div>
							<div class="apex-card__spec-item">
								<span class="apex-card__spec-label"><?php esc_html_e( '0–100', 'apex-motors' ); ?></span>
								<span class="apex-card__spec-val apex-num">
									<?php echo ! empty( $specs['zero_to_hundred'] ) ? esc_html( number_format( (float) $specs['zero_to_hundred'], 1 ) . ' s' ) : '&mdash;'; ?>
								</span>
							</div>
							<div class="apex-card__spec-item">
								<span class="apex-card__spec-label"><?php esc_html_e( 'Top Speed', 'apex-motors' ); ?></span>
								<span class="apex-card__spec-val apex-num">
									<?php echo ! empty( $specs['top_speed'] ) ? esc_html( (string) $specs['top_speed'] . ' km/h' ) : '&mdash;'; ?>
								</span>
							</div>
						</div>

						<div class="apex-card__footer" style="margin-bottom: var(--apex-space-4);">
							<div>
								<span class="apex-card__price-label"><?php esc_html_e( 'MSRP (USD)', 'apex-motors' ); ?></span>
								<span class="apex-card__price-val apex-num"><?php echo esc_html( (string) ( $msrp_range['formatted'] ?? '' ) ); ?></span>
							</div>
							<div class="apex-card__deposit apex-num">
								<?php
								printf(
									/* translators: %s: formatted deposit USD */
									esc_html__( '%s Deposit', 'apex-motors' ),
									esc_html( $deposit_fmt )
								);
								?>
							</div>
						</div>

						<div style="display: flex; flex-wrap: wrap; gap: var(--apex-space-2);">
							<a class="apex-btn apex-btn--primary apex-btn--sm" style="flex: 1 1 auto;" href="<?php echo esc_url( $permalink ); ?>">
								<?php esc_html_e( 'Configure & Reserve', 'apex-motors' ); ?>
							</a>
							<button
								type="button"
								class="apex-btn apex-btn--outline apex-btn--sm"
								data-apex-vip-trigger
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-product-title="<?php echo esc_attr( $title ); ?>"
								data-variation-id="0"
							>
								<?php esc_html_e( 'VIP Viewing', 'apex-motors' ); ?>
							</button>
							<button
								type="button"
								class="apex-btn apex-btn--ghost apex-btn--sm"
								data-apex-wishlist-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-wishlist-remove-card="1"
								aria-pressed="true"
							>
								<?php esc_html_e( 'Remove', 'apex-motors' ); ?>
							</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
