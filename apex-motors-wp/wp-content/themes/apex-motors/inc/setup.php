<?php
/**
 * Theme supports, navigation menus, image sizes, and document head hooks.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

/**
 * Register core WordPress and WooCommerce theme supports.
 */
function apex_motors_setup(): void {
	load_theme_textdomain( 'apex-motors', APEX_MOTORS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);

	// Studio vehicle photography aspect ratios (16:10 primary card/hero framing).
	add_image_size( 'apex-vehicle-card', 800, 500, true );
	add_image_size( 'apex-vehicle-hero', 1600, 1000, true );

	// Register editorial navigation locations.
	register_nav_menus(
		array(
			'primary'          => __( 'Primary Showroom Navigation', 'apex-motors' ),
			'footer_explore'   => __( 'Footer — Explore Showroom', 'apex-motors' ),
			'footer_concierge' => __( 'Footer — Concierge & Account', 'apex-motors' ),
		)
	);

	// Declare WooCommerce template override & gallery support.
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 800,
			'single_image_width'    => 1200,
			'product_grid'          => array(
				'default_rows'    => 4,
				'min_rows'        => 1,
				'default_columns' => 3,
				'min_columns'     => 1,
				'max_columns'     => 3,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'apex_motors_setup' );

/**
 * Append dark luxury theme classes to the document body.
 *
 * @param string[] $classes Existing body classes.
 * @return string[]
 */
function apex_motors_body_classes( array $classes ): array {
	$classes[] = 'apex-dark-luxury';

	if ( is_front_page() ) {
		$classes[] = 'apex-has-hero';
	}

	return $classes;
}
add_filter( 'body_class', 'apex_motors_body_classes' );

/**
 * Output theme-color meta tag and bundled SVG favicon when no custom site icon is set.
 */
function apex_motors_head_meta(): void {
	echo '<meta name="theme-color" content="#070709">' . "\n";

	if ( ! has_site_icon() ) {
		$favicon_path = APEX_MOTORS_DIR . '/assets/images/favicon.svg';
		if ( file_exists( $favicon_path ) ) {
			printf(
				'<link rel="icon" type="image/svg+xml" href="%s">' . "\n",
				esc_url( APEX_MOTORS_URI . '/assets/images/favicon.svg' )
			);
		}
	}
}
add_action( 'wp_head', 'apex_motors_head_meta', 5 );

/**
 * Inline the local SVG icon sprite once at wp_body_open so templates reference
 * lightweight <use href="#icon-..."> symbols with zero extra HTTP requests.
 */
function apex_motors_inline_svg_sprite(): void {
	$sprite_path = APEX_MOTORS_DIR . '/assets/images/icons/sprite.svg';
	if ( ! file_exists( $sprite_path ) || ! is_readable( $sprite_path ) ) {
		return;
	}

	// Safe read of theme-bundled static SVG sprite (not user-supplied content).
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$svg = file_get_contents( $sprite_path );
	if ( is_string( $svg ) && '' !== $svg ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $svg;
	}
}
add_action( 'wp_body_open', 'apex_motors_inline_svg_sprite', 1 );
