<?php
/**
 * Plugin fallback template for WooCommerce My Account "Saved Wishlist" endpoint.
 *
 * Overridable by active theme at:
 * wp-content/themes/apex-motors/woocommerce/myaccount/wishlist.php
 *
 * @package ApexMotors\Templates
 * @var \WC_Product[] $wishlist_products Saved published vehicle products.
 */

declare(strict_types=1);

use ApexMotors\Account\My_Account_Endpoints;
use ApexMotors\Catalog\Taxonomies;

defined( 'ABSPATH' ) || exit;

$wishlist_products = isset( $wishlist_products ) && is_array( $wishlist_products )
	? $wishlist_products
	: My_Account_Endpoints::get_current_user_wishlist_products();

$showroom_url = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>
<section class="apex-account-section apex-account-wishlist" aria-labelledby="apex-wishlist-heading">
	<header class="apex-account-section__header">
		<h2 id="apex-wishlist-heading"><?php esc_html_e( 'Saved Wishlist', 'apex-motors-core' ); ?></h2>
		<p class="apex-account-section__subtitle">
			<?php esc_html_e( 'Your curated collection of brand-new Supercars and Superbikes saved for configuration or private viewing.', 'apex-motors-core' ); ?>
		</p>
	</header>

	<?php if ( empty( $wishlist_products ) ) : ?>
		<div class="apex-empty-state">
			<p><?php esc_html_e( 'Your showroom wishlist is currently empty.', 'apex-motors-core' ); ?></p>
			<a class="button apex-btn apex-btn--primary" href="<?php echo esc_url( $showroom_url ); ?>">
				<?php esc_html_e( 'Explore Showroom', 'apex-motors-core' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="apex-wishlist-grid" data-apex-wishlist-grid>
			<?php foreach ( $wishlist_products as $product ) : ?>
				<?php
				if ( ! $product instanceof \WC_Product ) {
					continue;
				}
				$product_id  = (int) $product->get_id();
				$permalink   = (string) get_permalink( $product_id );
				$pricing     = My_Account_Endpoints::get_wishlist_product_pricing( $product );
				$brand_terms = wp_get_post_terms( $product_id, Taxonomies::TAX_BRAND, array( 'fields' => 'names' ) );
				$brand_name  = ( is_array( $brand_terms ) && ! empty( $brand_terms ) ) ? (string) $brand_terms[0] : '';
				$image_html  = $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) );
				?>
				<article class="apex-wishlist-card" data-product-id="<?php echo esc_attr( (string) $product_id ); ?>">
					<a class="apex-wishlist-card__media" href="<?php echo esc_url( $permalink ); ?>">
						<?php echo wp_kses_post( $image_html ); ?>
					</a>
					<div class="apex-wishlist-card__body">
						<?php if ( '' !== $brand_name ) : ?>
							<span class="apex-wishlist-card__brand"><?php echo esc_html( $brand_name ); ?></span>
						<?php endif; ?>
						<h3 class="apex-wishlist-card__title">
							<a href="<?php echo esc_url( $permalink ); ?>">
								<?php echo esc_html( $product->get_name() ); ?>
							</a>
						</h3>
						<dl class="apex-wishlist-card__pricing">
							<div>
								<dt><?php esc_html_e( 'MSRP', 'apex-motors-core' ); ?></dt>
								<dd><?php echo esc_html( $pricing['msrp_formatted'] ); ?></dd>
							</div>
							<?php if ( '' !== $pricing['deposit_formatted'] ) : ?>
								<div>
									<dt><?php esc_html_e( 'Reservation Deposit', 'apex-motors-core' ); ?></dt>
									<dd><?php echo esc_html( $pricing['deposit_formatted'] ); ?></dd>
								</div>
							<?php endif; ?>
						</dl>
						<div class="apex-wishlist-card__actions">
							<a class="button apex-btn apex-btn--primary" href="<?php echo esc_url( $permalink ); ?>">
								<?php esc_html_e( 'Configure & Reserve', 'apex-motors-core' ); ?>
							</a>
							<button
								type="button"
								class="button apex-btn apex-btn--ghost"
								data-apex-compare-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								aria-pressed="false"
							>
								<?php esc_html_e( 'Add to Compare', 'apex-motors-core' ); ?>
							</button>
							<button
								type="button"
								class="button apex-btn apex-btn--danger"
								data-apex-wishlist-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								aria-pressed="true"
							>
								<?php esc_html_e( 'Remove', 'apex-motors-core' ); ?>
							</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
