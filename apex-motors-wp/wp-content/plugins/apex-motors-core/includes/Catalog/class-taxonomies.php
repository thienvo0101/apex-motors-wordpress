<?php
/**
 * Custom vehicle taxonomies registered on WooCommerce products.
 *
 * @package ApexMotors\Catalog
 */

declare(strict_types=1);

namespace ApexMotors\Catalog;

defined( 'ABSPATH' ) || exit;

final class Taxonomies {

	public const TAX_CATEGORY = 'vehicle_category';
	public const TAX_BRAND    = 'vehicle_brand';
	public const TAX_FUEL     = 'vehicle_fuel';

	/**
	 * Canonical V1 vehicle_category terms seeded on activation.
	 *
	 * @var array<string, string>
	 */
	public const DEFAULT_CATEGORIES = array(
		'supercar'  => 'Supercar',
		'superbike' => 'Superbike',
	);

	/**
	 * Canonical V1 vehicle_fuel terms seeded on activation.
	 *
	 * @var array<string, string>
	 */
	public const DEFAULT_FUELS = array(
		'petrol'   => 'Petrol',
		'hybrid'   => 'Hybrid',
		'electric' => 'Electric',
	);

	/**
	 * Register WordPress hooks.
	 */
	public function register(): void {
		add_action( 'init', array( self::class, 'register_taxonomies' ), 10 );
	}

	/**
	 * Register hierarchical vehicle_category, vehicle_brand, and vehicle_fuel taxonomies
	 * strictly on the WooCommerce product post type.
	 */
	public static function register_taxonomies(): void {
		register_taxonomy(
			self::TAX_CATEGORY,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'              => _x( 'Vehicle Categories', 'taxonomy general name', 'apex-motors-core' ),
					'singular_name'     => _x( 'Vehicle Category', 'taxonomy singular name', 'apex-motors-core' ),
					'search_items'      => __( 'Search Vehicle Categories', 'apex-motors-core' ),
					'all_items'         => __( 'All Vehicle Categories', 'apex-motors-core' ),
					'parent_item'       => __( 'Parent Vehicle Category', 'apex-motors-core' ),
					'parent_item_colon' => __( 'Parent Vehicle Category:', 'apex-motors-core' ),
					'edit_item'         => __( 'Edit Vehicle Category', 'apex-motors-core' ),
					'update_item'       => __( 'Update Vehicle Category', 'apex-motors-core' ),
					'add_new_item'      => __( 'Add New Vehicle Category', 'apex-motors-core' ),
					'new_item_name'     => __( 'New Vehicle Category Name', 'apex-motors-core' ),
					'menu_name'         => __( 'Vehicle Categories', 'apex-motors-core' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => 'vehicle-type',
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		register_taxonomy(
			self::TAX_BRAND,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'              => _x( 'Vehicle Brands', 'taxonomy general name', 'apex-motors-core' ),
					'singular_name'     => _x( 'Vehicle Brand', 'taxonomy singular name', 'apex-motors-core' ),
					'search_items'      => __( 'Search Vehicle Brands', 'apex-motors-core' ),
					'all_items'         => __( 'All Vehicle Brands', 'apex-motors-core' ),
					'parent_item'       => __( 'Parent Vehicle Brand', 'apex-motors-core' ),
					'parent_item_colon' => __( 'Parent Vehicle Brand:', 'apex-motors-core' ),
					'edit_item'         => __( 'Edit Vehicle Brand', 'apex-motors-core' ),
					'update_item'       => __( 'Update Vehicle Brand', 'apex-motors-core' ),
					'add_new_item'      => __( 'Add New Vehicle Brand', 'apex-motors-core' ),
					'new_item_name'     => __( 'New Vehicle Brand Name', 'apex-motors-core' ),
					'menu_name'         => __( 'Vehicle Brands', 'apex-motors-core' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => 'brand',
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		register_taxonomy(
			self::TAX_FUEL,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'              => _x( 'Fuel Types', 'taxonomy general name', 'apex-motors-core' ),
					'singular_name'     => _x( 'Fuel Type', 'taxonomy singular name', 'apex-motors-core' ),
					'search_items'      => __( 'Search Fuel Types', 'apex-motors-core' ),
					'all_items'         => __( 'All Fuel Types', 'apex-motors-core' ),
					'parent_item'       => __( 'Parent Fuel Type', 'apex-motors-core' ),
					'parent_item_colon' => __( 'Parent Fuel Type:', 'apex-motors-core' ),
					'edit_item'         => __( 'Edit Fuel Type', 'apex-motors-core' ),
					'update_item'       => __( 'Update Fuel Type', 'apex-motors-core' ),
					'add_new_item'      => __( 'Add New Fuel Type', 'apex-motors-core' ),
					'new_item_name'     => __( 'New Fuel Type Name', 'apex-motors-core' ),
					'menu_name'         => __( 'Fuel Types', 'apex-motors-core' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => 'fuel-type',
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);
	}

	/**
	 * Idempotently seed canonical V1 category and fuel taxonomy terms.
	 */
	public static function seed_default_terms(): void {
		if ( taxonomy_exists( self::TAX_CATEGORY ) ) {
			foreach ( self::DEFAULT_CATEGORIES as $slug => $label ) {
				if ( ! term_exists( $slug, self::TAX_CATEGORY ) ) {
					wp_insert_term(
						$label,
						self::TAX_CATEGORY,
						array( 'slug' => $slug )
					);
				}
			}
		}

		if ( taxonomy_exists( self::TAX_FUEL ) ) {
			foreach ( self::DEFAULT_FUELS as $slug => $label ) {
				if ( ! term_exists( $slug, self::TAX_FUEL ) ) {
					wp_insert_term(
						$label,
						self::TAX_FUEL,
						array( 'slug' => $slug )
					);
				}
			}
		}
	}
}
