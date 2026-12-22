<?php
/**
 * REST endpoint for 2-3 vehicle side-by-side specification comparison and best-value highlighting.
 *
 * Route: GET /wp-json/apex-motors/v1/compare?ids=12,34,56
 *
 * @package ApexMotors\Api
 */

declare(strict_types=1);

namespace ApexMotors\Api;

use ApexMotors\Catalog\Vehicle_Meta;
use ApexMotors\Commerce\Deposit_Resolver;

defined( 'ABSPATH' ) || exit;

/**
 * Serializes up to 3 published brand-new vehicles in requested order with automatic metric highlights.
 */
final class Compare_Endpoint {

	public const MAX_COMPARE_ITEMS = 3;

	/**
	 * Register the public GET /compare route.
	 */
	public function register_routes(): void {
		register_rest_route(
			Rest_Controller::get_namespace(),
			'/compare',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_comparison' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'type'              => 'string',
						'required'          => false,
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Validate up to 3 product IDs, preserve order, prune invalid IDs, and compute best-value highlights.
	 *
	 * @param \WP_REST_Request $request Incoming compare request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_comparison( \WP_REST_Request $request ) {
		$raw_ids = $request->get_param( 'ids' );
		$ids     = self::parse_id_list( $raw_ids );

		if ( empty( $ids ) ) {
			return Rest_Controller::error(
				'apex_compare_empty_ids',
				__( 'Please provide between 1 and 3 valid vehicle IDs to compare.', 'apex-motors-core' ),
				400
			);
		}

		if ( count( $ids ) > self::MAX_COMPARE_ITEMS ) {
			return Rest_Controller::error(
				'apex_compare_limit_exceeded',
				__( 'You can compare at most 3 vehicles simultaneously.', 'apex-motors-core' ),
				400
			);
		}

		// Query strictly published product posts (never drafts, private posts, or non-product CPTs).
		$query = new \WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'post__in'               => $ids,
				'orderby'                => 'post__in',
				'posts_per_page'         => self::MAX_COMPARE_ITEMS,
				'no_found_rows'          => true,
				'update_post_term_cache' => true,
				'update_post_meta_cache' => true,
				'fields'                 => 'ids',
			)
		);

		$found_lookup = array_flip( array_map( 'absint', $query->posts ) );
		$vehicles     = array();
		$invalid_ids  = array();

		foreach ( $ids as $requested_id ) {
			if ( ! isset( $found_lookup[ $requested_id ] ) ) {
				$invalid_ids[] = $requested_id;
				continue;
			}
			$vehicles[] = $this->serialize_compare_vehicle( $requested_id );
		}

		$highlights = $this->compute_highlights( $vehicles );

		return new \WP_REST_Response(
			array(
				'vehicles'    => $vehicles,
				'invalid_ids' => $invalid_ids,
				'highlights'  => $highlights,
			),
			200
		);
	}

	/**
	 * Serialize full 15-row specification payload for one compared vehicle.
	 *
	 * @param int $product_id Published WooCommerce product ID.
	 * @return array<string, mixed>
	 */
	private function serialize_compare_vehicle( int $product_id ): array {
		$specs    = Vehicle_Meta::get_specs( $product_id );
		$msrp     = Deposit_Resolver::get_msrp_range( $product_id );
		$deposit  = Deposit_Resolver::resolve( $product_id, 0, $msrp['min'] );
		$brand    = Vehicles_Endpoint::get_primary_term( $product_id, 'vehicle_brand' );
		$category = Vehicles_Endpoint::get_primary_term( $product_id, 'vehicle_category' );
		$fuel     = Vehicles_Endpoint::get_primary_term( $product_id, 'vehicle_fuel' );
		$thumb    = Vehicles_Endpoint::get_thumbnail_payload( $product_id );

		return array(
			'id'         => $product_id,
			'title'      => html_entity_decode( (string) get_the_title( $product_id ), ENT_QUOTES, 'UTF-8' ),
			'permalink'  => esc_url_raw( (string) get_permalink( $product_id ) ),
			'thumbnail'  => array(
				'url' => $thumb['url'],
				'alt' => $thumb['alt'],
			),
			'brand'      => null !== $brand ? $brand['name'] : '',
			'category'   => $category,
			'fuel'       => $fuel,
			'model_year' => absint( $specs['model_year'] ?? (int) gmdate( 'Y' ) ),
			'msrp'       => array(
				'min'       => $msrp['min'],
				'max'       => $msrp['max'],
				'formatted' => Vehicles_Endpoint::format_msrp_range( $msrp['min'], $msrp['max'] ),
			),
			'deposit'    => array(
				'amount'    => $deposit,
				'formatted' => Deposit_Resolver::format_usd( $deposit ),
			),
			'specs'      => array(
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
	 * Compute best-value winner product IDs across all 6 comparable numeric metrics.
	 * Returns empty arrays whenever fewer than 2 valid values exist or all valid values tie.
	 *
	 * @param array<int, array<string, mixed>> $vehicles Serialized compared vehicles.
	 * @return array<string, int[]>
	 */
	private function compute_highlights( array $vehicles ): array {
		$metrics = array(
			'msrp_min'        => 'min',
			'horsepower'      => 'max',
			'torque'          => 'max',
			'zero_to_hundred' => 'min',
			'top_speed'       => 'max',
			'curb_weight'     => 'min',
		);

		$highlights = array_fill_keys( array_keys( $metrics ), array() );

		if ( count( $vehicles ) < 2 ) {
			return $highlights;
		}

		foreach ( $metrics as $metric_key => $direction ) {
			$values = array();
			foreach ( $vehicles as $vehicle ) {
				$vid = absint( $vehicle['id'] ?? 0 );
				if ( 'msrp_min' === $metric_key ) {
					$val = (float) ( $vehicle['msrp']['min'] ?? 0.0 );
				} else {
					$val = (float) ( $vehicle['specs'][ $metric_key ] ?? 0.0 );
				}

				if ( $vid > 0 && $val > 0.0 ) {
					$values[ $vid ] = $val;
				}
			}

			if ( count( $values ) < 2 ) {
				continue;
			}

			$min_val = (float) min( $values );
			$max_val = (float) max( $values );

			// Suppress highlights when every compared vehicle is tied at the identical metric.
			if ( abs( $max_val - $min_val ) < 0.0001 ) {
				continue;
			}

			$winning_val = 'max' === $direction ? $max_val : $min_val;
			foreach ( $values as $vid => $val ) {
				if ( abs( $val - $winning_val ) < 0.0001 ) {
					$highlights[ $metric_key ][] = $vid;
				}
			}
		}

		return $highlights;
	}

	/**
	 * Parse comma-separated positive integers preserving first-seen order without duplicates.
	 *
	 * @param mixed $raw Raw query parameter.
	 * @return int[]
	 */
	private static function parse_id_list( mixed $raw ): array {
		if ( ! is_scalar( $raw ) ) {
			return array();
		}

		$parts = explode( ',', (string) $raw );
		$ids   = array();

		foreach ( $parts as $part ) {
			$id = absint( trim( $part ) );
			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return array_values( array_unique( $ids ) );
	}
}
