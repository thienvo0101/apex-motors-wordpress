<?php
/**
 * Single Vehicle Detail Template (60/40 Split Configurator, Swatches, Specs,
 * Financing Calculator, Narrative & Related Allocations).
 *
 * @package ApexMotorsTheme
 * @version 1.6.4
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		global $product;

		$product_id = absint( get_the_ID() );
		if ( ! ( $product instanceof \WC_Product ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $product_id );
		}

		$title         = get_the_title( $product_id );
		$specs         = apex_motors_get_vehicle_specs( $product_id );
		$msrp_range    = apex_motors_get_vehicle_msrp_range( $product_id );
		$deposit       = apex_motors_get_vehicle_deposit( $product_id );
		$remaining_est = max( 0.0, $msrp_range['min'] - $deposit );
		$category      = apex_motors_get_primary_term( $product_id, 'vehicle_category' );
		$brand         = apex_motors_get_primary_term( $product_id, 'vehicle_brand' );
		$fuel          = apex_motors_get_primary_term( $product_id, 'vehicle_fuel' );
		$in_stock      = $product instanceof \WC_Product ? $product->is_in_stock() : true;
		$is_saved      = in_array( $product_id, apex_motors_get_wishlist_ids(), true );

		$main_img_url = get_the_post_thumbnail_url( $product_id, 'apex-vehicle-hero' );
		if ( ! is_string( $main_img_url ) || '' === $main_img_url ) {
			$main_img_url = apex_motors_get_placeholder_image_url();
		}

		$gallery_ids = $product instanceof \WC_Product ? array_map( 'absint', $product->get_gallery_image_ids() ) : array();
		$thumb_id    = absint( get_post_thumbnail_id( $product_id ) );
		$all_media   = $thumb_id > 0 ? array_values( array_unique( array_merge( array( $thumb_id ), $gallery_ids ) ) ) : $gallery_ids;

		// Retrieve pa_trim and pa_exterior_color terms assigned to this variable vehicle.
		$trim_terms  = array();
		$color_terms = array();
		if ( $product instanceof \WC_Product && $product->is_type( 'variable' ) ) {
			$trim_terms  = wc_get_product_terms( $product_id, 'pa_trim', array( 'fields' => 'all' ) );
			$color_terms = wc_get_product_terms( $product_id, 'pa_exterior_color', array( 'fields' => 'all' ) );
			if ( ! is_array( $trim_terms ) ) {
				$trim_terms = array();
			}
			if ( ! is_array( $color_terms ) ) {
				$color_terms = array();
			}
		}
		?>

		<article id="product-<?php echo esc_attr( (string) $product_id ); ?>" <?php post_class( 'apex-pdp' ); ?>>
			<div class="apex-container" style="padding-top: var(--apex-space-6);">
				<?php
				if ( function_exists( 'wc_print_notices' ) ) {
					wc_print_notices();
				}
				?>
				<nav class="apex-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'apex-motors' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'apex-motors' ); ?></a>
					<span aria-hidden="true">/</span>
					<a href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></a>
					<?php if ( $category ) : ?>
						<?php $cat_link = get_term_link( $category ); ?>
						<?php if ( ! is_wp_error( $cat_link ) ) : ?>
							<span aria-hidden="true">/</span>
							<a href="<?php echo esc_url( $cat_link ); ?>"><?php echo esc_html( $category->name ); ?></a>
						<?php endif; ?>
					<?php endif; ?>
					<span aria-hidden="true">/</span>
					<span aria-current="page"><?php echo esc_html( $title ); ?></span>
				</nav>
			</div>

			<!-- Above-the-Fold 60/40 Split Configurator -->
			<section class="apex-container apex-pdp-hero">
				<div class="apex-pdp-gallery">
					<div class="apex-pdp-stage">
						<img
							id="apex-pdp-main-img"
							data-apex-stage-img
							src="<?php echo esc_url( $main_img_url ); ?>"
							alt="<?php echo esc_attr( $title ); ?>"
							width="1600"
							height="1000"
							fetchpriority="high"
						>

						<?php if ( '' !== $specs['hero_video_url'] ) : ?>
							<video
								data-apex-stage-video
								src="<?php echo esc_url( $specs['hero_video_url'] ); ?>"
								muted
								loop
								playsinline
								hidden
								style="position:absolute; inset:0; z-index:2;"
							></video>
						<?php endif; ?>

						<div class="apex-pdp-stage__actions">
							<button
								type="button"
								class="apex-card__icon-btn apex-card__icon-btn--wishlist<?php echo $is_saved ? ' is-active' : ''; ?>"
								data-apex-wishlist-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								aria-pressed="<?php echo $is_saved ? 'true' : 'false'; ?>"
								aria-label="<?php esc_attr_e( 'Save to Wishlist', 'apex-motors' ); ?>"
							>
								<?php echo apex_motors_icon( $is_saved ? 'heart-filled' : 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>

							<button
								type="button"
								class="apex-card__icon-btn"
								data-apex-compare-toggle
								data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
								data-product-title="<?php echo esc_attr( $title ); ?>"
								data-product-thumb="<?php echo esc_url( $main_img_url ); ?>"
								data-product-msrp="<?php echo esc_attr( $msrp_range['formatted'] ); ?>"
								aria-pressed="false"
								aria-label="<?php esc_attr_e( 'Add to Comparison', 'apex-motors' ); ?>"
							>
								<?php echo apex_motors_icon( 'compare' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</button>
						</div>

						<?php if ( '' !== $specs['hero_video_url'] ) : ?>
							<button
								type="button"
								class="apex-btn apex-btn--ghost apex-btn--sm apex-pdp-stage__video-btn"
								data-apex-video-toggle
								aria-pressed="false"
							>
								<?php echo apex_motors_icon( 'play' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<span><?php esc_html_e( 'Studio Film', 'apex-motors' ); ?></span>
							</button>
						<?php endif; ?>
					</div>

										<?php
					$vi = apex_vi_active();
					$slug = sanitize_title( (string) get_post_meta( $product_id, '_apex_showcase_slug', true ) );
					$views = [ [ $main_img_url, $vi ? 'Chéo trước' : 'Front angle' ] ];
					foreach ( [ 'side' => $vi ? 'Nhìn ngang' : 'Side profile', 'rear' => $vi ? 'Chéo sau' : 'Rear angle' ] as $key => $label ) {
						$path = "/assets/angles/$slug-$key.webp";
						if ( $slug && is_file( APEX_MOTORS_DIR . $path ) ) {
							$views[] = [ APEX_MOTORS_URI . $path, $label ];
						}
					}
					foreach ( array_diff( $all_media, [ $thumb_id ] ) as $attachment ) {
						$url = wp_get_attachment_image_url( $attachment, 'full' );
						if ( $url ) {
							$views[] = [ $url, ( $vi ? 'Ảnh ' : 'Photo ' ) . ( count($views) + 1 ) ];
						}
					}
					if ( count( $views ) > 1 ) :
						$prev_label = $vi ? 'Ảnh trước' : 'Previous photo';
						$next_label = $vi ? 'Ảnh tiếp theo' : 'Next photo';
					?>
					<div class="angle-strip" role="group" aria-label="<?php echo $vi ? 'Góc nhìn xe' : 'Vehicle views'; ?>">
						<?php foreach ( $views as $i => [$src,$label] ) : ?>
							<button type="button" data-angle="<?php echo esc_url($src); ?>" aria-pressed="<?php echo $i ? 'false' : 'true'; ?>">
								<img src="<?php echo esc_url($src); ?>" alt="" loading="lazy">
								<span><?php echo esc_html($label); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
					<div class="angle-tools">
						<span aria-live="polite" class="angle-count"></span>
						<button type="button" data-expand>⛶ &nbsp;<?php echo $vi ? 'Phóng to' : 'Enlarge'; ?></button>
					</div>
					<dialog class="angle-view" aria-label="<?php echo esc_attr($title); ?>">
						<button type="button" class="angle-close" aria-label="<?php esc_attr_e('Close','apex-motors'); ?>">×</button>
						<img alt="<?php echo esc_attr($title); ?>" draggable="false">
						<div class="angle-bar">
							<button type="button" data-step="-1" aria-label="<?php echo esc_attr($prev_label); ?>">‹</button>
							<span aria-live="polite" class="angle-count"></span>
							<button type="button" data-step="1" aria-label="<?php echo esc_attr($next_label); ?>">›</button>
						</div>
					</dialog>
					<?php endif; ?>

				</div>

				<!-- Sticky Dark Acquisition Panel -->
				<aside class="apex-pdp-panel" aria-label="<?php esc_attr_e( 'Vehicle Configuration and Reservation', 'apex-motors' ); ?>">
					<div class="apex-pdp-panel__header">
						<div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap: var(--apex-space-2);">
							<span class="apex-eyebrow">
								<?php
								$meta_bits = array();
								if ( $brand ) {
									$meta_bits[] = $brand->name;
								}
								if ( $specs['model_year'] > 0 ) {
									$meta_bits[] = (string) $specs['model_year'];
								}
								if ( $category ) {
									$meta_bits[] = $category->name;
								}
								echo esc_html( implode( ' · ', $meta_bits ) );
								?>
							</span>
							<?php if ( $in_stock ) : ?>
								<span class="apex-badge apex-badge--success" data-apex-allocation-badge>
									<?php esc_html_e( 'Available for Allocation', 'apex-motors' ); ?>
								</span>
							<?php else : ?>
								<span class="apex-badge apex-badge--crimson" data-apex-allocation-badge>
									<?php esc_html_e( 'Allocation Full', 'apex-motors' ); ?>
								</span>
							<?php endif; ?>
						</div>
						<h1 class="apex-section__title"><?php echo esc_html( $title ); ?></h1>
					</div>

					<?php $is_demo = 'yes' === get_post_meta( $product_id, '_apex_demo_listing', true ); ?>
                    <?php if ( $is_demo ) : ?>
                        <p class="apex-demo-note"><?php echo esc_html( $product->get_short_description() ); ?></p>
                    <?php endif; ?>
					<!-- Dynamic MSRP & Deposit Pricing Panel -->
					<div class="apex-pdp-pricing">
						<div>
							<span class="apex-pdp-pricing__msrp-label"><?php echo esc_html( $is_demo ? 'Demo price (USD)' : __( 'Factory MSRP (USD)', 'apex-motors' ) ); ?></span>
							<div class="apex-pdp-pricing__msrp-val apex-num" data-apex-live-msrp>
								<?php echo esc_html( $msrp_range['formatted'] ); ?>
							</div>
						</div>

						<div class="apex-pdp-pricing__deposit">
							<span class="apex-form-label"><?php esc_html_e( 'Online Reservation Deposit', 'apex-motors' ); ?></span>
							<span class="apex-pdp-pricing__deposit-val apex-num" data-apex-live-deposit>
								<?php echo esc_html( apex_motors_format_usd( $deposit, 2 ) ); ?>
							</span>
						</div>

						<div style="display:flex; justify-content:space-between; font-size: var(--apex-text-xs); color: var(--apex-text-secondary);">
							<span><?php esc_html_e( 'Est. Remaining Balance at Handover', 'apex-motors' ); ?></span>
							<strong class="apex-num" data-apex-live-remaining>
								<?php echo esc_html( apex_motors_format_usd( $remaining_est, 2 ) ); ?>
							</strong>
						</div>

						<p class="apex-pdp-pricing__note">
							<?php esc_html_e( 'Deposit secures your build slot today and credits 100% toward your final showroom settlement.', 'apex-motors' ); ?>
						</p>
					</div>

					<!-- Custom Accessible Swatches (Synced with Native WooCommerce Variation Form) -->
					<?php if ( ! empty( $trim_terms ) ) : ?>
						<div class="apex-variation-group">
							<div class="apex-variation-group__head">
								<span><?php esc_html_e( 'Trim / Package', 'apex-motors' ); ?></span>
								<span class="apex-variation-group__active" data-apex-active-trim-label>
									<?php esc_html_e( 'Select Trim', 'apex-motors' ); ?>
								</span>
							</div>
							<div class="apex-trim-list" role="radiogroup" aria-label="<?php esc_attr_e( 'Select Trim', 'apex-motors' ); ?>">
								<?php foreach ( $trim_terms as $trim_term ) : ?>
									<button
										type="button"
										role="radio"
										class="apex-trim-btn"
										data-apex-trim-swatch
										data-value="<?php echo esc_attr( $trim_term->slug ); ?>"
										data-label="<?php echo esc_attr( $trim_term->name ); ?>"
										aria-checked="false"
									>
										<?php echo esc_html( $trim_term->name ); ?>
									</button>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $color_terms ) ) : ?>
						<div class="apex-variation-group">
							<div class="apex-variation-group__head">
								<span><?php esc_html_e( 'Exterior Finish', 'apex-motors' ); ?></span>
								<span class="apex-variation-group__active" data-apex-active-color-label>
									<?php esc_html_e( 'Select Color', 'apex-motors' ); ?>
								</span>
							</div>
							<div class="apex-color-list" role="radiogroup" aria-label="<?php esc_attr_e( 'Select Exterior Color', 'apex-motors' ); ?>">
								<?php foreach ( $color_terms as $color_term ) : ?>
									<?php
									$raw_hex   = (string) get_term_meta( $color_term->term_id, '_apex_color_hex', true );
									$color_hex = preg_match( '/^#[0-9A-Fa-f]{6}$/', $raw_hex ) ? $raw_hex : '#2C2F3A';
									?>
									<button
										type="button"
										role="radio"
										class="apex-color-swatch"
										data-apex-color-swatch
										data-value="<?php echo esc_attr( $color_term->slug ); ?>"
										data-label="<?php echo esc_attr( $color_term->name ); ?>"
										aria-checked="false"
										aria-label="<?php echo esc_attr( $color_term->name ); ?>"
										title="<?php echo esc_attr( $color_term->name ); ?>"
									>
										<span class="apex-color-swatch__fill" style="background-color: <?php echo esc_attr( $color_hex ); ?>;"></span>
									</button>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<!-- Native WooCommerce Variable Add-to-Cart Form (Deposit Reservation CTA) -->
					<div class="apex-pdp-wc-form">
						<?php
						if ( function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
							woocommerce_template_single_add_to_cart();
						}
						?>
					</div>

					<div class="apex-pdp-actions">
						<button
							type="button"
							class="apex-btn apex-btn--outline apex-btn--full"
							data-apex-vip-trigger
							data-product-id="<?php echo esc_attr( (string) $product_id ); ?>"
							data-product-title="<?php echo esc_attr( $title ); ?>"
							data-variation-id="0"
						>
							<?php echo apex_motors_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php esc_html_e( 'Book Private Viewing', 'apex-motors' ); ?></span>
						</button>
					</div>
				</aside>
			</section>

			<!-- 4-KPI Performance Telemetry Ribbon -->
			<section class="apex-container" aria-label="<?php esc_attr_e( 'Performance Telemetry', 'apex-motors' ); ?>">
				<div class="apex-telemetry-ribbon">
					<div class="apex-kpi">
						<span class="apex-kpi__label"><?php esc_html_e( 'Horsepower', 'apex-motors' ); ?></span>
						<span class="apex-kpi__value apex-num">
							<?php echo $specs['horsepower'] > 0 ? esc_html( number_format( (int) $specs['horsepower'] ) . ' HP' ) : '—'; ?>
						</span>
					</div>
					<div class="apex-kpi">
						<span class="apex-kpi__label"><?php esc_html_e( '0–100 km/h', 'apex-motors' ); ?></span>
						<span class="apex-kpi__value apex-num">
							<?php echo $specs['zero_to_hundred'] > 0 ? esc_html( number_format( (float) $specs['zero_to_hundred'], 1 ) . ' s' ) : '—'; ?>
						</span>
					</div>
					<div class="apex-kpi">
						<span class="apex-kpi__label"><?php esc_html_e( 'Top Speed', 'apex-motors' ); ?></span>
						<span class="apex-kpi__value apex-num">
							<?php echo $specs['top_speed'] > 0 ? esc_html( (string) $specs['top_speed'] . ' km/h' ) : '—'; ?>
						</span>
					</div>
					<div class="apex-kpi">
						<span class="apex-kpi__label"><?php esc_html_e( 'Powertrain', 'apex-motors' ); ?></span>
						<span class="apex-kpi__value" style="font-size: 1.05rem;">
							<?php echo '' !== $specs['engine'] ? esc_html( $specs['engine'] ) : '—'; ?>
						</span>
					</div>
				</div>
			</section>

			<!-- Full Technical Specifications Matrix -->
			<section class="apex-section">
				<div class="apex-container">
					<div class="apex-section__header">
						<div>
							<span class="apex-eyebrow"><?php esc_html_e( 'Factory Engineering Data', 'apex-motors' ); ?></span>
							<h2 class="apex-section__title"><?php esc_html_e( 'Technical Specifications', 'apex-motors' ); ?></h2>
						</div>
					</div>

					<?php
					$spec_rows = array(
						__( 'Engine / Architecture', 'apex-motors' ) => '' !== $specs['engine'] ? $specs['engine'] : '—',
						__( 'Horsepower', 'apex-motors' )            => $specs['horsepower'] > 0 ? number_format( (int) $specs['horsepower'] ) . ' HP' : '—',
						__( 'Peak Torque', 'apex-motors' )           => $specs['torque'] > 0 ? number_format( (int) $specs['torque'] ) . ' Nm' : '—',
						__( '0–100 km/h', 'apex-motors' )            => $specs['zero_to_hundred'] > 0 ? number_format( (float) $specs['zero_to_hundred'], 1 ) . ' s' : '—',
						__( 'Top Speed', 'apex-motors' )             => $specs['top_speed'] > 0 ? $specs['top_speed'] . ' km/h' : '—',
						__( 'Transmission', 'apex-motors' )          => '' !== $specs['transmission'] ? $specs['transmission'] : '—',
						__( 'Drivetrain', 'apex-motors' )            => '' !== $specs['drivetrain'] ? $specs['drivetrain'] : '—',
						__( 'Curb Weight', 'apex-motors' )           => $specs['curb_weight'] > 0 ? number_format( (int) $specs['curb_weight'] ) . ' kg' : '—',
						__( 'Fuel / Energy', 'apex-motors' )         => $fuel ? $fuel->name : '—',
						__( 'Model Year', 'apex-motors' )            => $specs['model_year'] > 0 ? (string) $specs['model_year'] : '—',
						__( 'Vehicle Category', 'apex-motors' )      => $category ? $category->name : '—',
						__( 'Marque / Brand', 'apex-motors' )        => $brand ? $brand->name : '—',
					);
					?>
					<dl class="apex-spec-grid">
						<?php foreach ( $spec_rows as $spec_label => $spec_val ) : ?>
							<div class="apex-spec-row">
								<dt class="apex-spec-row__key"><?php echo esc_html( $spec_label ); ?></dt>
								<dd class="apex-spec-row__val apex-num" style="margin:0;"><?php echo esc_html( $spec_val ); ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				</div>
			</section>

			<!-- Embedded On-Road Price & Financing Calculator -->
			<section class="apex-section apex-section--bordered" id="financing">
				<div class="apex-container">
					<?php
					get_template_part(
						'template-parts/financing-calculator',
						null,
						array(
							'product_id' => $product_id,
							'msrp'       => $msrp_range['min'],
							'deposit'    => $deposit,
						)
					);
					?>
				</div>
			</section>

			<!-- Editorial Overview -->
			<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
				<section class="apex-section apex-section--bordered">
					<div class="apex-container">
						<span class="apex-eyebrow"><?php esc_html_e( 'Atelier Dossier', 'apex-motors' ); ?></span>
						<h2><?php esc_html_e( 'Bespoke Highlights', 'apex-motors' ); ?></h2>
						<div class="apex-pdp-narrative">
							<?php the_content(); ?>
						</div>
					</div>
				</section>
			<?php endif; ?>

			<!-- Related Allocations (3 vehicles in same vehicle_category) -->
			<?php
			$related_args = array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( $product_id ),
				'fields'         => 'ids',
			);
			if ( $category ) {
				$related_args['tax_query'] = array(
					array(
						'taxonomy' => 'vehicle_category',
						'field'    => 'slug',
						'terms'    => $category->slug,
					),
				);
			}
			$related_ids = get_posts( $related_args );
			if ( ! empty( $related_ids ) ) :
				?>
				<section class="apex-section apex-section--bordered">
					<div class="apex-container">
						<div class="apex-section__header">
							<div>
								<span class="apex-eyebrow"><?php esc_html_e( 'Continue Exploring', 'apex-motors' ); ?></span>
								<h2 class="apex-section__title"><?php esc_html_e( 'Related Allocations', 'apex-motors' ); ?></h2>
							</div>
						</div>
						<div class="apex-vehicle-grid">
							<?php
							foreach ( $related_ids as $rel_id ) {
								get_template_part(
									'template-parts/vehicle-card',
									null,
									array( 'product_id' => (int) $rel_id )
								);
							}
							?>
						</div>
					</div>
				</section>
			<?php endif; ?>
		</article>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
