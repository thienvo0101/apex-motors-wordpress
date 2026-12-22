<?php
/**
 * 6-Band Dark Luxury Editorial Homepage (front-page.php).
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();

$showroom_url = apex_motors_get_showroom_url();
$vip_url      = apex_motors_get_vip_url();
$hero_custom  = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_image' ) : '';
$hero_img_url = '' !== $hero_custom ? $hero_custom : APEX_MOTORS_URI . '/assets/images/hero-showroom.webp';
$hero_eyebrow = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_eyebrow' ) : __( 'Factory-New Allocations · 2026 Collection', 'apex-motors' );
$hero_title   = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_title' ) : __( 'Bespoke Speed. Obsidian Precision.', 'apex-motors' );
$hero_sub     = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_subtitle' ) : __( 'Discover 100% brand-new flagship Supercars and Superbikes. Configure authentic factory trims, evaluate transparent USD financing, and lock your allocation online.', 'apex-motors' );
$hero_cta1    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_cta_primary_label' ) : __( 'Explore Showroom', 'apex-motors' );
$hero_cta2    = function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_hero_cta_secondary_label' ) : __( 'Book Private Viewing', 'apex-motors' );

// Live category terms & counts.
$supercar_term  = taxonomy_exists( 'vehicle_category' ) ? get_term_by( 'slug', 'supercar', 'vehicle_category' ) : false;
$superbike_term = taxonomy_exists( 'vehicle_category' ) ? get_term_by( 'slug', 'superbike', 'vehicle_category' ) : false;

$supercar_url  = ( $supercar_term instanceof \WP_Term ) ? get_term_link( $supercar_term ) : add_query_arg( 'category', 'supercar', $showroom_url );
$superbike_url = ( $superbike_term instanceof \WP_Term ) ? get_term_link( $superbike_term ) : add_query_arg( 'category', 'superbike', $showroom_url );
if ( is_wp_error( $supercar_url ) ) {
	$supercar_url = add_query_arg( 'category', 'supercar', $showroom_url );
}
if ( is_wp_error( $superbike_url ) ) {
	$superbike_url = add_query_arg( 'category', 'superbike', $showroom_url );
}

$supercar_count  = ( $supercar_term instanceof \WP_Term ) ? absint( $supercar_term->count ) : 0;
$superbike_count = ( $superbike_term instanceof \WP_Term ) ? absint( $superbike_term->count ) : 0;

// Pick representative showcase thumbnails for discipline panels safely.
$supercar_img  = apex_motors_get_placeholder_image_url();
$superbike_img = apex_motors_get_placeholder_image_url();

if ( taxonomy_exists( 'vehicle_category' ) ) {
	$sc_probe = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array(
				array(
					'taxonomy' => 'vehicle_category',
					'field'    => 'slug',
					'terms'    => 'supercar',
				),
			),
		)
	);
	if ( ! empty( $sc_probe ) ) {
		$url = get_the_post_thumbnail_url( (int) $sc_probe[0], 'apex-vehicle-hero' );
		if ( is_string( $url ) && '' !== $url ) {
			$supercar_img = $url;
		}
	}

	$sb_probe = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'tax_query'      => array(
				array(
					'taxonomy' => 'vehicle_category',
					'field'    => 'slug',
					'terms'    => 'superbike',
				),
			),
		)
	);
	if ( ! empty( $sb_probe ) ) {
		$url = get_the_post_thumbnail_url( (int) $sb_probe[0], 'apex-vehicle-hero' );
		if ( is_string( $url ) && '' !== $url ) {
			$superbike_img = $url;
		}
	}
}

// Curated Flagship Allocations (up to 6 published brand-new vehicles).
$featured_ids = get_posts(
	array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => 6,
		'fields'         => 'ids',
		'orderby'        => 'menu_order date',
		'order'          => 'DESC',
	)
);

// Active Atelier Marques (`vehicle_brand`).
$brand_terms = taxonomy_exists( 'vehicle_brand' ) ? get_terms(
	array(
		'taxonomy'   => 'vehicle_brand',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
) : array();
if ( is_wp_error( $brand_terms ) || ! is_array( $brand_terms ) ) {
	$brand_terms = array();
}
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<?php
$lineup = array(
 'lamborghini-revuelto' => ['Lamborghini','Revuelto','#ba4109'],
 'ferrari-296-gtb' => ['Ferrari','296 GTB','#b31322'],
 'rimac-nevera' => ['Rimac','Nevera','#16459d'],
 'porsche-911-gt3-rs' => ['Porsche','911 GT3 RS','#a71e32'],
 'mclaren-750s-coupe' => ['McLaren','750S Coupe','#9e5203'],
 'ducati-panigale-v4-s' => ['Ducati','Panigale V4 S','#bc111f'],
 'bmw-m-1000-rr' => ['BMW','M 1000 RR','#184382'],
 'kawasaki-ninja-h2-carbon' => ['Kawasaki','Ninja H2 Carbon','#317124'],
);
$inventory = get_posts(['post_type'=>'product','post_status'=>'publish','post_name__in'=>array_keys($lineup),'posts_per_page'=>8]);
$slides = [];
foreach ($inventory as $item) {
 $vehicle = function_exists('wc_get_product') ? wc_get_product($item->ID) : false;
 if ($vehicle && $vehicle->is_visible()) $slides[$item->post_name] = $item;
}
 $slides = array_filter(array_replace(array_fill_keys(array_keys($lineup), null), $slides));
if ($slides && !$hero_custom) :
$first = reset($slides);
?>
<section class="motor" aria-label="Apex Motors collection" aria-roledescription="carousel" tabindex="0" style="--paint:<?php echo esc_attr($lineup[$first->post_name][2]); ?>">
 <h1 class="apex-sr-only">Apex Motors Showroom</h1>
 <div class="motor-stage">
 <?php foreach ($slides as $slug=>$item) :
  [$marque,$model,$paint]=$lineup[$slug];
  $active=$first===$item;
 ?>
  <div class="motor-slide" data-id="<?php echo (int)$item->ID; ?>" data-title="<?php echo esc_attr(get_the_title($item)); ?>" data-url="<?php echo esc_url(get_permalink($item)); ?>" data-paint="<?php echo esc_attr($paint); ?>" <?php echo $active?'':'hidden'; ?>>
   <div class="motor-name"><span><?php echo esc_html($marque); ?></span><strong style="font-size:<?php echo esc_attr((string)min(17,130/strlen($model))); ?>cqw"><?php echo esc_html($model); ?></strong></div>
   <img draggable="false" fetchpriority="<?php echo $active?'high':'low'; ?>" src="<?php echo esc_url(APEX_MOTORS_URI.'/assets/studio/'.$slug.'.webp'); ?>" alt="<?php echo esc_attr($marque.' '.$model); ?>">
  </div>
 <?php endforeach; ?>
 </div>
 <div class="motor-actions">
  <button type="button" data-apex-vip-trigger data-product-id="<?php echo (int)$first->ID; ?>" data-product-title="<?php echo esc_attr(get_the_title($first)); ?>">Book Viewing</button>
  <a href="<?php echo esc_url(get_permalink($first)); ?>">Details</a>
 </div>
 <?php if(count($slides)>1): ?>
 <button type="button" class="motor-prev" aria-label="Previous vehicle">‹</button>
 <button type="button" class="motor-next" aria-label="Next vehicle">›</button>
 <div class="motor-nav">
 <?php foreach ($slides as $item): ?>
 <button type="button" aria-label="<?php echo esc_attr(get_the_title($item)); ?>" aria-current="<?php echo $item===$first?'true':'false'; ?>"></button>
 <?php endforeach; ?>
 <button type="button" class="motor-play" aria-label="Pause slideshow">Ⅱ</button>
 </div>
 <?php endif; ?>
</section>
<?php else: ?>
<!-- Band 1: Full-Bleed Cinematic Dark Luxury Hero -->
	<section class="apex-hero" aria-label="<?php esc_attr_e( 'Flagship Showroom Hero', 'apex-motors' ); ?>">
		<div class="apex-hero__media">
			<img
				src="<?php echo esc_url( $hero_img_url ); ?>"
				alt="<?php esc_attr_e( 'Apex Motors obsidian flagship showroom showcasing brand-new supercars', 'apex-motors' ); ?>"
				width="1600"
				height="900"
				fetchpriority="high"
			>
		</div>
		<div class="apex-hero__scrim" aria-hidden="true"></div>
		<div class="apex-container">
			<div class="apex-hero__content">
				<span class="apex-eyebrow"><?php echo esc_html( $hero_eyebrow ); ?></span>
				<h1 class="apex-hero__title"><?php echo nl2br( esc_html( $hero_title ) ); ?></h1>
				<p class="apex-hero__subtitle">
					<?php echo esc_html( $hero_sub ); ?>
				</p>
				<div class="apex-hero__actions">
					<a class="apex-btn apex-btn--primary" href="<?php echo esc_url( $showroom_url ); ?>">
						<?php echo esc_html( $hero_cta1 ); ?>
						<?php echo apex_motors_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
					<button
						type="button"
						class="apex-btn apex-btn--outline"
						data-apex-vip-trigger
						data-product-id="0"
						data-product-title=""
						data-variation-id="0"
					>
						<?php echo esc_html( $hero_cta2 ); ?>
					</button>
				</div>
			</div>
		</div>
	</section>

	<?php endif; ?>
	<!-- Band 2: 50/50 Dual Discipline Split (Supercars vs Superbikes) -->
	<section class="apex-disciplines" aria-label="<?php esc_attr_e( 'Vehicle Disciplines', 'apex-motors' ); ?>">
		<a class="apex-discipline-card" href="<?php echo esc_url( $supercar_url ); ?>">
			<img class="apex-discipline-card__img" src="<?php echo esc_url( $supercar_img ); ?>" alt="<?php esc_attr_e( 'Brand-new Supercars collection', 'apex-motors' ); ?>" loading="lazy">
			<div class="apex-discipline-card__body">
				<span class="apex-badge apex-badge--gold apex-num">
					<?php
					printf(
						/* translators: %d: number of supercar models */
						esc_html( _n( '%d Allocation', '%d Allocations', $supercar_count, 'apex-motors' ) ),
						$supercar_count
					);
					?>
				</span>
				<h2 class="apex-discipline-card__title"><?php esc_html_e( 'Supercars', 'apex-motors' ); ?></h2>
				<p><?php esc_html_e( 'Naturally aspirated, twin-turbo hybrid, and all-electric hyper-GT icons.', 'apex-motors' ); ?></p>
			</div>
		</a>

		<a class="apex-discipline-card" href="<?php echo esc_url( $superbike_url ); ?>">
			<img class="apex-discipline-card__img" src="<?php echo esc_url( $superbike_img ); ?>" alt="<?php esc_attr_e( 'Brand-new Superbikes collection', 'apex-motors' ); ?>" loading="lazy">
			<div class="apex-discipline-card__body">
				<span class="apex-badge apex-badge--gold apex-num">
					<?php
					printf(
						/* translators: %d: number of superbike models */
						esc_html( _n( '%d Allocation', '%d Allocations', $superbike_count, 'apex-motors' ) ),
						$superbike_count
					);
					?>
				</span>
				<h2 class="apex-discipline-card__title"><?php esc_html_e( 'Superbikes', 'apex-motors' ); ?></h2>
				<p><?php esc_html_e( 'Homologation-grade MotoGP and WorldSBK two-wheel engineering.', 'apex-motors' ); ?></p>
			</div>
		</a>
	</section>

	<!-- Band 3: Curated Flagship Allocations Grid -->
	<section class="apex-section">
		<div class="apex-container">
			<div class="apex-section__header">
				<div>
					<span class="apex-eyebrow"><?php esc_html_e( 'Curated Inventory', 'apex-motors' ); ?></span>
					<h2 class="apex-section__title"><?php esc_html_e( 'Flagship Allocations', 'apex-motors' ); ?></h2>
				</div>
				<div class="apex-section__actions">
					<a class="apex-btn apex-btn--outline apex-btn--sm" href="<?php echo esc_url( $showroom_url ); ?>">
						<?php esc_html_e( 'View Full Showroom', 'apex-motors' ); ?>
						<?php echo apex_motors_icon( 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				</div>
			</div>

			<?php if ( ! empty( $featured_ids ) ) : ?>
				<div class="apex-vehicle-grid">
					<?php
					foreach ( $featured_ids as $vehicle_id ) {
						get_template_part(
							'template-parts/vehicle-card',
							null,
							array( 'product_id' => (int) $vehicle_id )
						);
					}
					?>
				</div>
			<?php else : ?>
				<div class="apex-empty-state">
					<span class="apex-eyebrow"><?php esc_html_e( 'Showroom Ready', 'apex-motors' ); ?></span>
					<h3><?php esc_html_e( 'Import Curated Showcase Vehicles', 'apex-motors' ); ?></h3>
					<p><?php esc_html_e( 'No vehicles are published yet. Administrators can import the 8 flagship brand-new models in one click under WP Admin → Apex Motors → Settings.', 'apex-motors' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>

	<!-- Band 4: 3-Step Bespoke Acquisition Experience -->
	<section class="apex-section apex-section--bordered">
		<div class="apex-container">
			<div class="apex-section__header">
				<div>
					<span class="apex-eyebrow"><?php esc_html_e( 'The Acquisition Protocol', 'apex-motors' ); ?></span>
					<h2 class="apex-section__title"><?php esc_html_e( 'Three Steps to Delivery', 'apex-motors' ); ?></h2>
				</div>
			</div>

			<div class="apex-steps">
				<div class="apex-step">
					<span class="apex-step__num apex-num">01</span>
					<h3><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_1_title' ) : __( 'Configure & Compare', 'apex-motors' ) ); ?></h3>
					<p><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_1_desc' ) : __( 'Inspect full technical telemetry, compare up to three flagship models side-by-side, choose factory trims and exterior liveries, and model on-road USD financing.', 'apex-motors' ) ); ?></p>
				</div>
				<div class="apex-step">
					<span class="apex-step__num apex-num">02</span>
					<h3><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_2_title' ) : __( 'Reserve Allocation Online', 'apex-motors' ) ); ?></h3>
					<p><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_2_desc' ) : __( 'Secure your build slot immediately with a transparent reservation deposit applied directly toward final purchase MSRP, with zero physical shipping clutter.', 'apex-motors' ) ); ?></p>
				</div>
				<div class="apex-step">
					<span class="apex-step__num apex-num">03</span>
					<h3><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_3_title' ) : __( 'Private Showroom Handover', 'apex-motors' ) ); ?></h3>
					<p><?php echo esc_html( function_exists( 'apex_motors_get_mod' ) ? apex_motors_get_mod( 'apex_protocol_step_3_desc' ) : __( 'Schedule an invitation-only atelier viewing, curated test drive, or final handover session coordinated directly by your dedicated Apex Motors concierge.', 'apex-motors' ) ); ?></p>
				</div>
			</div>
		</div>
	</section>

	<!-- Band 5: Atelier Marques Brand Strip -->
	<?php if ( ! empty( $brand_terms ) ) : ?>
		<section class="apex-section apex-section--bordered">
			<div class="apex-container">
				<div class="apex-section__header">
					<div>
						<span class="apex-eyebrow"><?php esc_html_e( 'Atelier Marques', 'apex-motors' ); ?></span>
						<h2 class="apex-section__title"><?php esc_html_e( 'Browse By Manufacturer', 'apex-motors' ); ?></h2>
					</div>
				</div>

				<div class="apex-marques">
					<?php foreach ( $brand_terms as $brand_term ) : ?>
						<a
							class="apex-marque-pill"
							href="<?php echo esc_url( add_query_arg( 'brand', $brand_term->slug, $showroom_url ) ); ?>"
						>
							<?php echo esc_html( $brand_term->name ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Band 6: VIP Concierge Invitation Band -->
	<section class="apex-section apex-section--bordered">
		<div class="apex-container">
			<div class="apex-concierge-band">
				<div>
					<span class="apex-eyebrow"><?php esc_html_e( 'Private Client Services', 'apex-motors' ); ?></span>
					<h2 class="apex-section__title"><?php esc_html_e( 'Experience the Atelier in Private', 'apex-motors' ); ?></h2>
					<p style="margin-top: var(--apex-space-2); max-width: 56ch;">
						<?php esc_html_e( 'Arrange a private showroom inspection, curated track or road test drive, or bespoke specification consultation with an Apex Motors specialist.', 'apex-motors' ); ?>
					</p>
				</div>
				<div class="apex-hero__actions">
					<button
						type="button"
						class="apex-btn apex-btn--gold"
						data-apex-vip-trigger
						data-product-id="0"
						data-product-title=""
						data-variation-id="0"
					>
						<?php esc_html_e( 'Schedule Private Viewing', 'apex-motors' ); ?>
					</button>
					<a class="apex-btn apex-btn--outline" href="<?php echo esc_url( $vip_url ); ?>">
						<?php esc_html_e( 'Concierge Page', 'apex-motors' ); ?>
					</a>
				</div>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
