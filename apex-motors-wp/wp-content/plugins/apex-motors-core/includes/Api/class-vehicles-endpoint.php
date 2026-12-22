<?php
/**
 * REST endpoint for multi-attribute AJAX showroom filtering, sorting, and facets.
 *
 * Route: GET /wp-json/apex-motors/v1/vehicles
 *
 * @package ApexMotors\Api
 */

declare(strict_types=1);

namespace ApexMotors\Api;

use ApexMotors\Account\Wishlist_Service;
use ApexMotors\Catalog\Attributes;
use ApexMotors\Catalog\Vehicle_Meta;
use ApexMotors\Commerce\Deposit_Resolver;

defined( 'ABSPATH' ) || exit;

/**
 * Queries published brand-new vehicles using WooCommerce's indexed lookup table
 * to filter and sort variable product price ranges with zero duplicate rows.
 */
final class Vehicles_Endpoint {

	public const BOUNDS_TRANSIENT     = 'apex_motors_catalog_bounds';
	public const BOUNDS_TTL           = 300;
	public const DEFAULT_PER_PAGE     = 12;
	public const MAX_PER_PAGE         = 24;
	public const MAX_SEARCH_LENGTH    = 100;

	/**
	 * Canonical showroom sort options.
	 *
	 * @var string[]
	 */
	public const ALLOWED_SORTS = array(
		'featured',
		'price_asc',
		'price_desc',
		'hp_desc',
		'newest',
	);

	/**
	 * Register the public GET /vehicles route.
	 */
	public function register_routes(): void {
		register_rest_route(
			Rest_Controller::get_namespace(),
			'/vehicles',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_vehicles' ),
				'permission_callback' => '__return_true',
				'args'                => $this->get_collection_args(),
			)
		);
	}

	/**
	 * Execute multi-attribute vehicle filter query and return normalized catalog JSON.
	 *
	 * @param \WP_REST_Request $request Incoming filter request.
	 * @return \WP_REST_Response
	 */
	public function get_vehicles( \WP_REST_Request $request ): \WP_REST_Response {
		$categories = self::parse_slug_list( $request->get_param( 'category' ) );
		$brands     = self::parse_slug_list( $request->get_param( 'brand' ) );
		$fuels      = self::parse_slug_list( $request->get_param( 'fuel' ) );

		$min_price = self::parse_optional_non_negative_float( $request->get_param( 'min_price' ) );
		$max_price = self::parse_optional_non_negative_float( $request->get_param( 'max_price' ) );
		if ( null !== $min_price && null !== $max_price && $min_price > $max_price ) {
			$tmp       = $min_price;
			$min_price = $max_price;
			$max_price = $tmp;
		}

		$min_hp = self::parse_optional_non_negative_int( $request->get_param( 'min_hp' ) );
		$max_hp = self::parse_optional_non_negative_int( $request->get_param( 'max_hp' ) );
		if ( null !== $min_hp && null !== $max_hp && $min_hp > $max_hp ) {
			$tmp    = $min_hp;
			$min_hp = $max_hp;
			$max_hp = $tmp;
		}

		$raw_search = $request->get_param( 'search' );
		$search     = is_scalar( $raw_search ) ? trim( sanitize_text_field( (string) $raw_search ) ) : '';
		$search     = function_exists( 'mb_substr' )
			? mb_substr( $search, 0, self::MAX_SEARCH_LENGTH, 'UTF-8' )
			: substr( $search, 0, self::MAX_SEARCH_LENGTH );

		$raw_sort = $request->get_param( 'sort' );
		$sort     = is_scalar( $raw_sort ) ? sanitize_key( (string) $raw_sort ) : 'featured';
		if ( ! in_array( $sort, self::ALLOWED_SORTS, true ) ) {
			$sort = 'featured';
		}

		$page     = max( 1, absint( $request->get_param( 'page' ) ?? 1 ) );
		$per_page = absint( $request->get_param( 'per_page' ) ?? self::DEFAULT_PER_PAGE );
		$per_page = max( 1, min( self::MAX_PER_PAGE, $per_page > 0 ? $per_page : self::DEFAULT_PER_PAGE ) );

		// Build tax_query excluding hidden catalog products.
		$tax_query = array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog' ),
				'operator' => 'NOT IN',
			),
		);

		if ( ! empty( $categories ) ) {
			$tax_query[] = array(
				'taxonomy' => 'vehicle_category',
				'field'    => 'slug',
				'terms'    => $categories,
				'operator' => 'IN',
			);
		}

		if ( ! empty( $brands ) ) {
			$tax_query[] = array(
				'taxonomy' => 'vehicle_brand',
				'field'    => 'slug',
				'terms'    => $brands,
				'operator' => 'IN',
			);
		}

		if ( ! empty( $fuels ) ) {
			$tax_query[] = array(
				'taxonomy' => 'vehicle_fuel',
				'field'    => 'slug',
				'terms'    => $fuels,
				'operator' => 'IN',
			);
		}

		// Build HP numeric meta_query.
		$meta_query = array();
		if ( null !== $min_hp && null !== $max_hp ) {
			$meta_query[] = array(
				'key'     => '_apex_horsepower',
				'value'   => array( $min_hp, $max_hp ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			);
		} elseif ( null !== $min_hp ) {
			$meta_query[] = array(
				'key'     => '_apex_horsepower',
				'value'   => $min_hp,
				'compare' => '>=',
				'type'    => 'NUMERIC',
			);
		} elseif ( null !== $max_hp ) {
			$meta_query[] = array(
				'key'     => '_apex_horsepower',
				'value'   => $max_hp,
				'compare' => '<=',
				'type'    => 'NUMERIC',
			);
		}

		$query_args = array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'tax_query'      => $tax_query,
			'fields'         => 'ids',
		);

		if ( ! empty( $meta_query ) ) {
			$meta_query['relation']   = 'AND';
			$query_args['meta_query'] = $meta_query;
		}

		$featured_ids = function_exists( 'wc_get_featured_product_ids' )
			? array_values( array_filter( array_map( 'absint', (array) wc_get_featured_product_ids() ) ) )
			: array();

		$clauses_callback = function ( array $clauses ) use ( $min_price, $max_price, $sort, $search, $featured_ids ): array {
			return $this->apply_lookup_and_sort_clauses(
				$clauses,
				$min_price,
				$max_price,
				$sort,
				$search,
				$featured_ids
			);
		};

		add_filter( 'posts_clauses', $clauses_callback, 20, 1 );
		try {
			$query = new \WP_Query( $query_args );
		} finally {
			remove_filter( 'posts_clauses', $clauses_callback, 20 );
		}

		$wishlisted_ids = array();
		if ( is_user_logged_in() && class_exists( Wishlist_Service::class ) ) {
			$wishlisted_ids = Wishlist_Service::get_user_wishlist_ids( get_current_user_id() );
		}

		$featured_lookup   = array_flip( $featured_ids );
		$wishlisted_lookup = array_flip( $wishlisted_ids );
		$items             = array();

		foreach ( $query->posts as $post_id ) {
			$product_id = absint( $post_id );
			if ( $product_id <= 0 ) {
				continue;
			}
			$items[] = $this->serialize_vehicle_card(
				$product_id,
				isset( $featured_lookup[ $product_id ] ),
				isset( $wishlisted_lookup[ $product_id ] )
			);
		}

		$total_items = absint( $query->found_posts );
		$total_pages = absint( $query->max_num_pages );

		return new \WP_REST_Response(
			array(
				'items'           => $items,
				'pagination'      => array(
					'page'        => $page,
					'per_page'    => $per_page,
					'total'       => $total_items,
					'total_items' => $total_items,
					'total_pages' => $total_pages,
					'has_next'    => $page < $total_pages,
					'has_prev'    => $page > 1,
				),
				'facets'          => $this->get_facets_and_bounds(),
				'applied_filters' => array(
					'category'  => implode( ',', $categories ),
					'brand'     => implode( ',', $brands ),
					'fuel'      => implode( ',', $fuels ),
					'min_price' => $min_price,
					'max_price' => $max_price,
					'min_hp'    => $min_hp,
					'max_hp'    => $max_hp,
					'search'    => $search,
					'sort'      => $sort,
				),
			),
			200
		);
	}

	/**
	 * Scoped posts_clauses modifier joining WooCommerce's 1-row-per-product lookup table
	 * for duplicate-free variable product price filtering, prepared keyword search, and sorting.
	 *
	 * @param array<string, string> $clauses      WP_Query SQL clauses.
	 * @param float|null            $min_price    Optional lower USD MSRP bound.
	 * @param float|null            $max_price    Optional upper USD MSRP bound.
	 * @param string                $sort         Validated sort enum.
	 * @param string                $search       Sanitized keyword query.
	 * @param int[]                 $featured_ids Sanitized featured product IDs.
	 * @return array<string, string>
	 */
	private function apply_lookup_and_sort_clauses(
		array $clauses,
		?float $min_price,
		?float $max_price,
		string $sort,
		string $search,
		array $featured_ids
	): array {
		global $wpdb;

		$lookup_table     = $wpdb->prefix . 'wc_product_meta_lookup';
		$clauses['join'] .= " INNER JOIN {$lookup_table} AS apex_lookup ON {$wpdb->posts}.ID = apex_lookup.product_id ";

		// Overlap filter on [apex_lookup.min_price, apex_lookup.max_price].
		if ( null !== $min_price ) {
			$clauses['where'] .= $wpdb->prepare( ' AND apex_lookup.max_price >= %f ', $min_price );
		}
		if ( null !== $max_price ) {
			$clauses['where'] .= $wpdb->prepare( ' AND apex_lookup.min_price <= %f ', $max_price );
		}

		// Prepared keyword search across title, excerpt, _apex_engine, and vehicle_brand term names.
		if ( '' !== $search ) {
			$like              = '%' . $wpdb->esc_like( $search ) . '%';
			$clauses['where'] .= $wpdb->prepare(
				" AND (
					{$wpdb->posts}.post_title LIKE %s
					OR {$wpdb->posts}.post_excerpt LIKE %s
					OR EXISTS (
						SELECT 1 FROM {$wpdb->postmeta} AS apex_s_pm
						WHERE apex_s_pm.post_id = {$wpdb->posts}.ID
						  AND apex_s_pm.meta_key = %s
						  AND apex_s_pm.meta_value LIKE %s
					)
					OR EXISTS (
						SELECT 1 FROM {$wpdb->term_relationships} AS apex_s_tr
						INNER JOIN {$wpdb->term_taxonomy} AS apex_s_tt ON apex_s_tr.term_taxonomy_id = apex_s_tt.term_taxonomy_id
						INNER JOIN {$wpdb->terms} AS apex_s_t ON apex_s_tt.term_id = apex_s_t.term_id
						WHERE apex_s_tr.object_id = {$wpdb->posts}.ID
						  AND apex_s_tt.taxonomy = %s
						  AND apex_s_t.name LIKE %s
					)
				) ",
				$like,
				$like,
				'_apex_engine',
				$like,
				'vehicle_brand',
				$like
			);
		}

		// Deterministic sorting (all joined non-PK columns aggregated for MySQL 8.0 ONLY_FULL_GROUP_BY).
		switch ( $sort ) {
			case 'price_asc':
				$clauses['orderby'] = "MIN(apex_lookup.min_price) ASC, {$wpdb->posts}.ID DESC";
				break;

			case 'price_desc':
				$clauses['orderby'] = "MAX(apex_lookup.max_price) DESC, {$wpdb->posts}.ID DESC";
				break;

			case 'hp_desc':
				$clauses['join']   .= $wpdb->prepare(
					" LEFT JOIN {$wpdb->postmeta} AS apex_hp_sort ON ({$wpdb->posts}.ID = apex_hp_sort.post_id AND apex_hp_sort.meta_key = %s) ",
					'_apex_horsepower'
				);
				$clauses['orderby'] = "MAX(CAST(COALESCE(apex_hp_sort.meta_value, 0) AS UNSIGNED)) DESC, {$wpdb->posts}.ID DESC";
				break;

			case 'newest':
				$clauses['join']   .= $wpdb->prepare(
					" LEFT JOIN {$wpdb->postmeta} AS apex_yr_sort ON ({$wpdb->posts}.ID = apex_yr_sort.post_id AND apex_yr_sort.meta_key = %s) ",
					'_apex_model_year'
				);
				$clauses['orderby'] = "MAX(CAST(COALESCE(apex_yr_sort.meta_value, 0) AS UNSIGNED)) DESC, {$wpdb->posts}.post_date DESC";
				break;

			case 'featured':
			default:
				if ( ! empty( $featured_ids ) ) {
					$placeholders       = implode( ',', array_fill( 0, count( $featured_ids ), '%d' ) );
					$featured_order_sql = $wpdb->prepare(
						"CASE WHEN {$wpdb->posts}.ID IN ({$placeholders}) THEN 0 ELSE 1 END ASC",
						...$featured_ids
					);
					$clauses['orderby'] = "{$featured_order_sql}, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_date DESC";
				} else {
					$clauses['orderby'] = "{$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_date DESC";
				}
				break;
		}

		// Guarantee unique rows per product ID across any taxonomy or postmeta joins.
		$clauses['groupby'] = "{$wpdb->posts}.ID";

		return $clauses;
	}

	/**
	 * Serialize a single showroom vehicle card matching Spec 02 §4.4.
	 *
	 * @param int  $product_id    WooCommerce product ID.
	 * @param bool $is_featured   Whether product is marked featured.
	 * @param bool $is_wishlisted Whether product is in the authenticated user's wishlist.
	 * @return array<string, mixed>
	 */
	private function serialize_vehicle_card( int $product_id, bool $is_featured, bool $is_wishlisted ): array {
		$product   = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
		$specs     = Vehicle_Meta::get_specs( $product_id );
		$msrp      = Deposit_Resolver::get_msrp_range( $product_id );
		$deposit   = Deposit_Resolver::resolve( $product_id, 0, $msrp['min'] );
		$in_stock  = $product instanceof \WC_Product ? $product->is_in_stock() : true;
		$stock_str = $product instanceof \WC_Product ? $product->get_stock_status() : 'instock';

		$trims_count = 0;
		$colors      = array();
		if ( $product instanceof \WC_Product ) {
			$trim_terms = wp_get_post_terms( $product_id, 'pa_trim', array( 'fields' => 'ids' ) );
			if ( is_array( $trim_terms ) ) {
				$trims_count = count( $trim_terms );
			}

			$color_terms = wp_get_post_terms( $product_id, 'pa_exterior_color' );
			if ( is_array( $color_terms ) ) {
				foreach ( $color_terms as $term ) {
					if ( $term instanceof \WP_Term ) {
						$raw_hex = (string) get_term_meta( $term->term_id, '_apex_color_hex', true );
						$hex     = class_exists( Attributes::class )
							? Attributes::sanitize_color_hex( $raw_hex )
							: ( 1 === preg_match( '/^#[0-9A-Fa-f]{6}$/', $raw_hex ) ? strtoupper( $raw_hex ) : '' );
						$colors[] = array(
							'slug' => $term->slug,
							'name' => $term->name,
							'hex'  => $hex,
						);
					}
				}
			}
		}

		return array(
			'id'            => $product_id,
			'slug'          => (string) get_post_field( 'post_name', $product_id ),
			'title'         => html_entity_decode( (string) get_the_title( $product_id ), ENT_QUOTES, 'UTF-8' ),
			'permalink'     => esc_url_raw( (string) get_permalink( $product_id ) ),
			'thumbnail'     => self::get_thumbnail_payload( $product_id ),
			'brand'         => self::get_primary_term( $product_id, 'vehicle_brand' ),
			'category'      => self::get_primary_term( $product_id, 'vehicle_category' ),
			'fuel'          => self::get_primary_term( $product_id, 'vehicle_fuel' ),
			'model_year'    => absint( $specs['model_year'] ?? (int) gmdate( 'Y' ) ),
			'featured'      => $is_featured,
			'stock_status'  => sanitize_key( $stock_str ),
			'in_stock'      => $in_stock,
			'is_wishlisted' => $is_wishlisted,
			'trims_count'   => $trims_count,
			'colors'        => $colors,
			'msrp_range'    => array(
				'min'       => $msrp['min'],
				'max'       => $msrp['max'],
				'formatted' => self::format_msrp_range( $msrp['min'], $msrp['max'] ),
			),
			'deposit'       => array(
				'amount'    => $deposit,
				'formatted' => Deposit_Resolver::format_usd( $deposit ),
			),
			'specs'         => array(
				'engine'          => (string) ( $specs['engine'] ?? '' ),
				'horsepower'      => absint( $specs['horsepower'] ?? 0 ),
				'torque'          => absint( $specs['torque'] ?? 0 ),
				'zero_to_hundred' => round( (float) ( $specs['zero_to_hundred'] ?? 0.0 ), 2 ),
				'top_speed'       => absint( $specs['top_speed'] ?? 0 ),
				'transmission'    => (string) ( $specs['transmission'] ?? '' ),
				'drivetrain'      => (string) ( $specs['drivetrain'] ?? '' ),
				'curb_weight'     => absint( $specs['curb_weight'] ?? 0 ),
			),
		);
	}

	/**
	 * Compute and cache showroom taxonomy facets plus global MSRP and HP bounds.
	 *
	 * @return array<string, mixed>
	 */
	private function get_facets_and_bounds(): array {
		$cached = get_transient( self::BOUNDS_TRANSIENT );
		if ( is_array( $cached ) && isset( $cached['categories'], $cached['brands'], $cached['fuels'], $cached['price_bounds'], $cached['hp_bounds'] ) ) {
			return $cached;
		}

		global $wpdb;

		$lookup_table = $wpdb->prefix . 'wc_product_meta_lookup';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$price_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT MIN(l.min_price) AS min_msrp, MAX(l.max_price) AS max_msrp
				 FROM {$lookup_table} AS l
				 INNER JOIN {$wpdb->posts} AS p ON l.product_id = p.ID
				 WHERE p.post_type = %s
				   AND p.post_status = %s
				   AND l.min_price > 0",
				'product',
				'publish'
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$hp_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT MIN(CAST(pm.meta_value AS UNSIGNED)) AS min_hp, MAX(CAST(pm.meta_value AS UNSIGNED)) AS max_hp
				 FROM {$wpdb->postmeta} AS pm
				 INNER JOIN {$wpdb->posts} AS p ON pm.post_id = p.ID
				 WHERE p.post_type = %s
				   AND p.post_status = %s
				   AND pm.meta_key = %s
				   AND CAST(pm.meta_value AS UNSIGNED) > 0",
				'product',
				'publish',
				'_apex_horsepower'
			),
			ARRAY_A
		);

		$facets = array(
			'categories'   => self::get_taxonomy_facet( 'vehicle_category' ),
			'brands'       => self::get_taxonomy_facet( 'vehicle_brand' ),
			'fuels'        => self::get_taxonomy_facet( 'vehicle_fuel' ),
			'price_bounds' => array(
				'min' => is_array( $price_row ) && isset( $price_row['min_msrp'] ) ? round( (float) $price_row['min_msrp'], 2 ) : 0.0,
				'max' => is_array( $price_row ) && isset( $price_row['max_msrp'] ) ? round( (float) $price_row['max_msrp'], 2 ) : 0.0,
			),
			'hp_bounds'    => array(
				'min' => is_array( $hp_row ) && isset( $hp_row['min_hp'] ) ? absint( $hp_row['min_hp'] ) : 0,
				'max' => is_array( $hp_row ) && isset( $hp_row['max_hp'] ) ? absint( $hp_row['max_hp'] ) : 0,
			),
		);

		set_transient( self::BOUNDS_TRANSIENT, $facets, self::BOUNDS_TTL );

		return $facets;
	}

	/**
	 * Fetch published term facets for a given vehicle taxonomy.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<int, array{slug: string, name: string, count: int}>
	 */
	private static function get_taxonomy_facet( string $taxonomy ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( ! is_array( $terms ) ) {
			return array();
		}

		$result = array();
		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$result[] = array(
					'slug'  => $term->slug,
					'name'  => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ),
					'count' => absint( $term->count ),
				);
			}
		}

		return $result;
	}

	/**
	 * Return primary term slug and name for a product taxonomy.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $taxonomy   Taxonomy slug.
	 * @return array{slug: string, name: string}|null
	 */
	public static function get_primary_term( int $product_id, string $taxonomy ): ?array {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( ! is_array( $terms ) || empty( $terms ) || ! ( $terms[0] instanceof \WP_Term ) ) {
			return null;
		}

		return array(
			'slug' => $terms[0]->slug,
			'name' => html_entity_decode( $terms[0]->name, ENT_QUOTES, 'UTF-8' ),
		);
	}

	/**
	 * Build responsive thumbnail payload with fallback placeholder awareness.
	 *
	 * @param int $product_id Product ID.
	 * @return array{url: string, alt: string, width: int, height: int}
	 */
	public static function get_thumbnail_payload( int $product_id ): array {
		$thumb_id = absint( get_post_thumbnail_id( $product_id ) );
		$alt      = $thumb_id > 0 ? trim( (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) ) : '';

		if ( '' === $alt ) {
			$alt = html_entity_decode( (string) get_the_title( $product_id ), ENT_QUOTES, 'UTF-8' );
		}

		if ( $thumb_id > 0 ) {
			$img = wp_get_attachment_image_src( $thumb_id, 'large' );
			if ( is_array( $img ) && ! empty( $img[0] ) ) {
				return array(
					'url'    => esc_url_raw( (string) $img[0] ),
					'alt'    => $alt,
					'width'  => absint( $img[1] ?? 1600 ),
					'height' => absint( $img[2] ?? 1000 ),
				);
			}
		}

		$placeholder = function_exists( 'wc_placeholder_img_src' ) ? (string) wc_placeholder_img_src( 'large' ) : '';

		return array(
			'url'    => esc_url_raw( $placeholder ),
			'alt'    => $alt,
			'width'  => 1600,
			'height' => 1000,
		);
	}

	/**
	 * Format an MSRP min/max USD range concisely (e.g., "$342,205 – $384,500" or "$241,300").
	 *
	 * @param float $min Minimum MSRP.
	 * @param float $max Maximum MSRP.
	 * @return string
	 */
	public static function format_msrp_range( float $min, float $max ): string {
		$fmt_min = '$' . number_format( $min, 0, '.', ',' );
		if ( abs( $max - $min ) < 0.01 || $max <= $min ) {
			return $fmt_min;
		}

		$fmt_max = '$' . number_format( $max, 0, '.', ',' );
		return $fmt_min . ' – ' . $fmt_max;
	}

	/**
	 * Define REST argument schema for GET /vehicles (gracefully tolerating empty optional filter strings).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_collection_args(): array {
		$optional_numeric_validator = static function ( mixed $value ): bool {
			if ( null === $value || '' === $value ) {
				return true;
			}
			return is_scalar( $value ) && is_numeric( trim( (string) $value ) ) && (float) trim( (string) $value ) >= 0.0;
		};

		return array(
			'category'  => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'brand'     => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'fuel'      => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'min_price' => array(
				'default'           => null,
				'validate_callback' => $optional_numeric_validator,
			),
			'max_price' => array(
				'default'           => null,
				'validate_callback' => $optional_numeric_validator,
			),
			'min_hp'    => array(
				'default'           => null,
				'validate_callback' => $optional_numeric_validator,
			),
			'max_hp'    => array(
				'default'           => null,
				'validate_callback' => $optional_numeric_validator,
			),
			'search'    => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			),
			'sort'      => array(
				'type'              => 'string',
				'default'           => 'featured',
				'validate_callback' => static function ( mixed $value ): bool {
					if ( null === $value || '' === $value ) {
						return true;
					}
					return is_scalar( $value ) && in_array( sanitize_key( (string) $value ), self::ALLOWED_SORTS, true );
				},
				'sanitize_callback' => static function ( mixed $value ): string {
					$key = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
					return in_array( $key, self::ALLOWED_SORTS, true ) ? $key : 'featured';
				},
			),
			'page'      => array(
				'default'           => 1,
				'sanitize_callback' => static fn ( mixed $value ): int => max( 1, absint( is_scalar( $value ) ? (string) $value : '1' ) ),
			),
			'per_page'  => array(
				'default'           => self::DEFAULT_PER_PAGE,
				'sanitize_callback' => static function ( mixed $value ): int {
					$parsed = absint( is_scalar( $value ) ? (string) $value : (string) self::DEFAULT_PER_PAGE );
					return max( 1, min( self::MAX_PER_PAGE, $parsed > 0 ? $parsed : self::DEFAULT_PER_PAGE ) );
				},
			),
		);
	}

	/**
	 * Parse a comma-separated list of taxonomy slugs into unique sanitized slugs.
	 *
	 * @param mixed $raw Raw query parameter.
	 * @return string[]
	 */
	private static function parse_slug_list( mixed $raw ): array {
		if ( ! is_scalar( $raw ) ) {
			return array();
		}

		$parts = explode( ',', (string) $raw );
		$clean = array();
		foreach ( $parts as $part ) {
			$slug = sanitize_title( trim( $part ) );
			if ( '' !== $slug ) {
				$clean[] = $slug;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Parse an optional non-negative float query argument.
	 *
	 * @param mixed $raw Raw parameter value.
	 * @return float|null
	 */
	private static function parse_optional_non_negative_float( mixed $raw ): ?float {
		if ( null === $raw || ! is_scalar( $raw ) ) {
			return null;
		}
		$trimmed = trim( (string) $raw );
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return null;
		}
		return max( 0.0, round( (float) $trimmed, 2 ) );
	}

	/**
	 * Parse an optional non-negative integer query argument.
	 *
	 * @param mixed $raw Raw parameter value.
	 * @return int|null
	 */
	private static function parse_optional_non_negative_int( mixed $raw ): ?int {
		if ( null === $raw || ! is_scalar( $raw ) ) {
			return null;
		}
		$trimmed = trim( (string) $raw );
		if ( '' === $trimmed || ! is_numeric( $trimmed ) ) {
			return null;
		}
		return max( 0, (int) floor( (float) $trimmed ) );
	}
}
