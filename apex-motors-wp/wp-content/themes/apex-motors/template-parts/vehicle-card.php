<?php
/**
 * Reusable 16:10 Dark Luxury Vehicle Card Component.
 *
 * Accepts $args['product_id'] (defaults to current loop post ID).
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$product_id = isset( $args['product_id'] ) ? absint( $args['product_id'] ) : absint( get_the_ID() );
if ( $product_id <= 0 ) {
	return;
}

$wc_product   = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
$title        = get_the_title( $product_id );
$permalink    = get_permalink( $product_id );
$specs        = apex_motors_get_vehicle_specs( $product_id );
$msrp_range   = apex_motors_get_vehicle_msrp_range( $product_id );
$deposit      = apex_motors_get_vehicle_deposit( $product_id );
$category     = apex_motors_get_primary_term( $product_id, 'vehicle_category' );
$brand        = apex_motors_get_primary_term( $product_id, 'vehicle_brand' );
$fuel         = apex_motors_get_primary_term( $product_id, 'vehicle_fuel' );
$in_stock     = $wc_product ? $wc_product->is_in_stock() : true;
$wishlist_ids = apex_motors_get_wishlist_ids();
$is_saved     = in_array( $product_id, $wishlist_ids, true );

$thumb_url = get_the_post_thumbnail_url( $product_id, 'apex-vehicle-card' );
if ( ! is_string( $thumb_url ) || '' === $thumb_url ) {
	$thumb_url = apex_motors_get_placeholder_image_url();
}
$thumb_alt = (string) get_post_meta( (int) get_post_thumbnail_id( $product_id ), '_wp_attachment_image_alt', true );
if ( '' === $thumb_alt ) {
	$thumb_alt = $title;
}
?>

<article class="apex-card" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
	<div class="apex-card__media">
		<a href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $title ); ?>">
			<img
				src="<?php echo esc_url( $thumb_url ); ?>"
				alt="<?php echo esc_attr( $thumb_alt ); ?>"
				width="800"
				height="500"
				loading="lazy"
				decoding="async"
			>
		</a>

		<div class="apex-card__top-left">
			<?php if ( $category ) : ?>
				<span class="apex-badge apex-badge--gold"><?php echo esc_html( $category->name ); ?></span>
			<?php endif; ?>
			<?php if ( ! $in_stock ) : ?>
				<span class="apex-badge apex-badge--crimson"><?php esc_html_e( 'Allocation Full', 'apex-motors' ); ?></span>
			<?php endif; ?>
		</div>

		<div class="apex-card__actions">
			<button
				type="button"
				class="apex-card__icon-btn apex-card__icon-btn--wishlist<?php echo $is_saved ? ' is-active' : ''; ?>"
				data-apex-wishlist-toggle
				data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
				aria-pressed="<?php echo $is_saved ? 'true' : 'false'; ?>"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle title */ __( 'Save %s to Wishlist', 'apex-motors' ), $title ) ); ?>"
			>
				<?php echo apex_motors_icon( $is_saved ? 'heart-filled' : 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<button
				type="button"
				class="apex-card__icon-btn"
				data-apex-compare-toggle
				data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-product-title="<?php echo esc_attr( $title ); ?>"
				data-product-thumb="<?php echo esc_url( $thumb_url ); ?>"
				data-product-msrp="<?php echo esc_attr( $msrp_range['formatted'] ); ?>"
				aria-pressed="false"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle title */ __( 'Compare %s', 'apex-motors' ), $title ) ); ?>"
			>
				<?php echo apex_motors_icon( 'compare' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>

			<button
				type="button"
				class="apex-card__icon-btn"
				data-apex-vip-trigger
				data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
				data-product-title="<?php echo esc_attr( $title ); ?>"
				data-variation-id="0"
				aria-label="<?php echo esc_attr( sprintf( /* translators: %s: vehicle title */ __( 'Book VIP Viewing for %s', 'apex-motors' ), $title ) ); ?>"
			>
				<?php echo apex_motors_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>

	<div class="apex-card__body">
		<div class="apex-card__meta">
			<span class="apex-eyebrow">
				<?php
				$eyebrow_parts = array();
				if ( $brand ) {
					$eyebrow_parts[] = $brand->name;
				}
				if ( $specs['model_year'] > 0 ) {
					$eyebrow_parts[] = (string) $specs['model_year'];
				}
				echo esc_html( ! empty( $eyebrow_parts ) ? implode( ' · ', $eyebrow_parts ) : __( 'Factory New', 'apex-motors' ) );
				?>
			</span>
			<?php if ( $fuel ) : ?>
				<span class="apex-badge"><?php echo esc_html( $fuel->name ); ?></span>
			<?php endif; ?>
		</div>

		<h3 class="apex-card__title">
			<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
		</h3>

		<div class="apex-card__specs">
			<div class="apex-card__spec-item">
				<span class="apex-card__spec-label"><?php esc_html_e( 'Power', 'apex-motors' ); ?></span>
				<span class="apex-card__spec-val apex-num">
					<?php echo $specs['horsepower'] > 0 ? esc_html( number_format( (int) $specs['horsepower'] ) . ' HP' ) : '—'; ?>
				</span>
			</div>
			<div class="apex-card__spec-item">
				<span class="apex-card__spec-label"><?php esc_html_e( '0–100 km/h', 'apex-motors' ); ?></span>
				<span class="apex-card__spec-val apex-num">
					<?php echo $specs['zero_to_hundred'] > 0 ? esc_html( number_format( (float) $specs['zero_to_hundred'], 1 ) . ' s' ) : '—'; ?>
				</span>
			</div>
			<div class="apex-card__spec-item">
				<span class="apex-card__spec-label"><?php esc_html_e( 'Top Speed', 'apex-motors' ); ?></span>
				<span class="apex-card__spec-val apex-num">
					<?php echo $specs['top_speed'] > 0 ? esc_html( (string) $specs['top_speed'] . ' km/h' ) : '—'; ?>
				</span>
			</div>
		</div>

		<div class="apex-card__footer">
			<div>
				<span class="apex-card__price-label"><?php esc_html_e( 'MSRP (USD)', 'apex-motors' ); ?></span>
				<span class="apex-card__price-val apex-num"><?php echo esc_html( $msrp_range['formatted'] ); ?></span>
			</div>
			<div class="apex-card__deposit apex-num">
				<?php
				printf(
					/* translators: %s: formatted USD deposit amount */
					esc_html__( '%s Deposit', 'apex-motors' ),
					esc_html( apex_motors_format_usd( $deposit, 0 ) )
				);
				?>
			</div>
		</div>
	</div>
</article>
