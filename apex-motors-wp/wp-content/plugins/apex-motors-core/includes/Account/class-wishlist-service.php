<?php
/**
 * Authenticated customer wishlist persistence service backed by _apex_wishlist_ids user meta.
 *
 * @package ApexMotors\Account
 */

declare(strict_types=1);

namespace ApexMotors\Account;

use ApexMotors\Api\Vehicles_Endpoint;
use ApexMotors\Commerce\Deposit_Resolver;

defined( 'ABSPATH' ) || exit;

/**
 * Manages sanitized per-user wishlist storage, lazy pruning, and guest-to-account merge.
 */
final class Wishlist_Service {

	public const META_KEY  = '_apex_wishlist_ids';
	public const MAX_ITEMS = 50;

	/**
	 * Register service hooks (present for ApexMotors\Plugin auto-wiring).
	 */
	public function register(): void {
		// Service methods are stateless helpers invoked by Wishlist_Endpoint and My_Account_Endpoints.
	}

	/**
	 * Retrieve a user's saved vehicle product IDs, lazily pruning any deleted or unpublished items.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return int[]
	 */
	public static function get_user_wishlist_ids( int $user_id ): array {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return array();
		}

		$raw = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $raw ) || empty( $raw ) ) {
			return array();
		}

		$sanitized = self::sanitize_id_array( $raw );
		$valid     = self::filter_published_products( $sanitized );
		$valid     = array_slice( $valid, 0, self::MAX_ITEMS );

		// Persist lazily whenever stale or unpublished IDs were pruned.
		if ( $valid !== $raw ) {
			update_user_meta( $user_id, self::META_KEY, $valid );
		}

		return $valid;
	}

	/**
	 * Toggle a single published vehicle product in a user's wishlist.
	 *
	 * @param int $user_id    WordPress user ID.
	 * @param int $product_id WooCommerce product ID.
	 * @return array{action: string, product_id: int, ids: int[], count: int}|\WP_Error
	 */
	public static function toggle( int $user_id, int $product_id ) {
		$user_id    = absint( $user_id );
		$product_id = absint( $product_id );

		if ( $user_id <= 0 ) {
			return new \WP_Error(
				'apex_auth_required',
				__( 'You must be signed in to manage your saved wishlist.', 'apex-motors-core' ),
				array( 'status' => 401 )
			);
		}

		$current = self::get_user_wishlist_ids( $user_id );
		$index   = array_search( $product_id, $current, true );

		// Removal succeeds immediately if already present.
		if ( false !== $index ) {
			unset( $current[ $index ] );
			$updated = array_values( $current );
			update_user_meta( $user_id, self::META_KEY, $updated );

			return array(
				'action'     => 'removed',
				'product_id' => $product_id,
				'ids'        => $updated,
				'count'      => count( $updated ),
			);
		}

		// Addition requires a valid published WooCommerce product.
		if ( $product_id <= 0 || 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
			return new \WP_Error(
				'apex_vehicle_not_found',
				__( 'The requested vehicle could not be found.', 'apex-motors-core' ),
				array( 'status' => 404 )
			);
		}

		if ( count( $current ) >= self::MAX_ITEMS ) {
			return new \WP_Error(
				'apex_wishlist_limit_reached',
				__( 'Your saved wishlist has reached the maximum capacity of 50 vehicles.', 'apex-motors-core' ),
				array( 'status' => 400 )
			);
		}

		$current[] = $product_id;
		$updated   = array_values( array_unique( $current ) );
		update_user_meta( $user_id, self::META_KEY, $updated );

		return array(
			'action'     => 'added',
			'product_id' => $product_id,
			'ids'        => $updated,
			'count'      => count( $updated ),
		);
	}

	/**
	 * Union guest localStorage vehicle IDs into an authenticated user's wishlist without removing existing entries.
	 *
	 * @param int          $user_id   WordPress user ID.
	 * @param array<mixed> $guest_ids Raw array of guest product IDs.
	 * @return array{action: string, added_count: int, ids: int[], count: int}
	 */
	public static function merge_guest_ids( int $user_id, array $guest_ids ): array {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 ) {
			return array(
				'action'      => 'merged',
				'added_count' => 0,
				'ids'         => array(),
				'count'       => 0,
			);
		}

		$existing       = self::get_user_wishlist_ids( $user_id );
		$incoming_clean = array_slice( self::sanitize_id_array( $guest_ids ), 0, self::MAX_ITEMS );
		$incoming_valid = self::filter_published_products( $incoming_clean );

		$merged      = array_values( array_unique( array_merge( $existing, $incoming_valid ) ) );
		$merged      = array_slice( $merged, 0, self::MAX_ITEMS );
		$added_count = max( 0, count( $merged ) - count( $existing ) );

		update_user_meta( $user_id, self::META_KEY, $merged );

		return array(
			'action'      => 'merged',
			'added_count' => $added_count,
			'ids'         => $merged,
			'count'       => count( $merged ),
		);
	}

	/**
	 * Hydrate saved vehicle IDs into summary cards matching Spec 02 §7.2.
	 *
	 * @param int[] $product_ids Validated published product IDs.
	 * @return array<int, array<string, mixed>>
	 */
	public static function hydrate_items( array $product_ids ): array {
		if ( empty( $product_ids ) ) {
			return array();
		}

		$items = array();
		foreach ( $product_ids as $product_id ) {
			$product_id = absint( $product_id );
			if ( $product_id <= 0 || 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) ) {
				continue;
			}

			$product  = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
			$msrp     = Deposit_Resolver::get_msrp_range( $product_id );
			$deposit  = Deposit_Resolver::resolve( $product_id, 0, $msrp['min'] );
			$brand    = Vehicles_Endpoint::get_primary_term( $product_id, 'vehicle_brand' );
			$category = Vehicles_Endpoint::get_primary_term( $product_id, 'vehicle_category' );
			$thumb    = Vehicles_Endpoint::get_thumbnail_payload( $product_id );

			$items[] = array(
				'id'           => $product_id,
				'title'        => html_entity_decode( (string) get_the_title( $product_id ), ENT_QUOTES, 'UTF-8' ),
				'permalink'    => esc_url_raw( (string) get_permalink( $product_id ) ),
				'thumbnail'    => array(
					'url' => $thumb['url'],
					'alt' => $thumb['alt'],
				),
				'brand'        => null !== $brand ? $brand['name'] : '',
				'category'     => null !== $category ? $category['name'] : '',
				'msrp_range'   => array(
					'min'       => $msrp['min'],
					'max'       => $msrp['max'],
					'formatted' => Vehicles_Endpoint::format_msrp_range( $msrp['min'], $msrp['max'] ),
				),
				'deposit'      => array(
					'amount'    => $deposit,
					'formatted' => Deposit_Resolver::format_usd( $deposit ),
				),
				'stock_status' => $product instanceof \WC_Product ? sanitize_key( $product->get_stock_status() ) : 'instock',
			);
		}

		return $items;
	}

	/**
	 * Convert a raw mixed array into unique positive integers preserving first-seen order.
	 *
	 * @param array<mixed> $raw Raw input array.
	 * @return int[]
	 */
	private static function sanitize_id_array( array $raw ): array {
		$ids = array();
		foreach ( $raw as $value ) {
			if ( is_scalar( $value ) ) {
				$id = absint( (string) $value );
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Keep only IDs that correspond to published WooCommerce products, preserving order.
	 *
	 * @param int[] $ids Sanitized positive integers.
	 * @return int[]
	 */
	private static function filter_published_products( array $ids ): array {
		if ( empty( $ids ) ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'post__in'               => $ids,
				'posts_per_page'         => count( $ids ),
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$valid_lookup = array_flip( array_map( 'absint', $query->posts ) );
		$ordered      = array();

		foreach ( $ids as $id ) {
			if ( isset( $valid_lookup[ $id ] ) ) {
				$ordered[] = $id;
			}
		}

		return $ordered;
	}
}
