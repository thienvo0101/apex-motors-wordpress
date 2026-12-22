<?php
/**
 * Authenticated REST endpoints for customer Wishlist retrieval, toggling, and guest-login merge.
 *
 * Routes:
 * - GET  /wp-json/apex-motors/v1/wishlist
 * - POST /wp-json/apex-motors/v1/wishlist/toggle
 *
 * @package ApexMotors\Api
 */

declare(strict_types=1);

namespace ApexMotors\Api;

use ApexMotors\Account\Wishlist_Service;

defined( 'ABSPATH' ) || exit;

/**
 * Exposes per-user wishlist API backed by _apex_wishlist_ids user meta.
 */
final class Wishlist_Endpoint {

	/**
	 * Register wishlist GET and POST toggle/merge routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			Rest_Controller::get_namespace(),
			'/wishlist',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_wishlist' ),
				'permission_callback' => array( $this, 'require_logged_in' ),
			)
		);

		register_rest_route(
			Rest_Controller::get_namespace(),
			'/wishlist/toggle',
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'toggle_or_merge' ),
				'permission_callback' => array( $this, 'require_logged_in' ),
			)
		);
	}

	/**
	 * Require an authenticated WordPress session (WP REST Core verifies X-WP-Nonce on cookie auth).
	 *
	 * @return true|\WP_Error
	 */
	public function require_logged_in() {
		if ( ! is_user_logged_in() ) {
			return Rest_Controller::error(
				'apex_auth_required',
				__( 'Authentication is required to access your saved wishlist.', 'apex-motors-core' ),
				401
			);
		}

		return true;
	}

	/**
	 * Return authenticated user's saved wishlist IDs and hydrated vehicle cards.
	 *
	 * @param \WP_REST_Request $request Incoming request.
	 * @return \WP_REST_Response
	 */
	public function get_wishlist( \WP_REST_Request $request ): \WP_REST_Response {
		unset( $request );

		$user_id = get_current_user_id();
		$ids     = Wishlist_Service::get_user_wishlist_ids( $user_id );
		$items   = Wishlist_Service::hydrate_items( $ids );

		return new \WP_REST_Response(
			array(
				'ids'   => $ids,
				'count' => count( $ids ),
				'items' => $items,
			),
			200
		);
	}

	/**
	 * Handle either single vehicle toggle ({ product_id }) or guest-to-account merge
	 * ({ action: "merge", product_ids: [...] } or { merge_ids: [...] }).
	 *
	 * @param \WP_REST_Request $request Incoming toggle/merge request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function toggle_or_merge( \WP_REST_Request $request ) {
		$user_id    = get_current_user_id();
		$raw_action = $request->get_param( 'action' );
		$action     = is_scalar( $raw_action ) ? sanitize_key( (string) $raw_action ) : '';
		$merge_ids  = $request->get_param( 'merge_ids' );

		// Mode 2: Guest-to-Account Login Merge.
		if ( 'merge' === $action || is_array( $merge_ids ) ) {
			$incoming = is_array( $merge_ids ) ? $merge_ids : $request->get_param( 'product_ids' );
			if ( ! is_array( $incoming ) ) {
				return Rest_Controller::error(
					'apex_invalid_merge_payload',
					__( 'Guest wishlist merge requires an array of product IDs.', 'apex-motors-core' ),
					400
				);
			}

			$result = Wishlist_Service::merge_guest_ids( $user_id, $incoming );

			return new \WP_REST_Response(
				array(
					'success'     => true,
					'action'      => $result['action'],
					'added_count' => $result['added_count'],
					'ids'         => $result['ids'],
					'count'       => $result['count'],
				),
				200
			);
		}

		// Mode 1: Single Vehicle Toggle.
		$raw_product_id = $request->get_param( 'product_id' );
		$product_id     = is_scalar( $raw_product_id ) ? absint( (string) $raw_product_id ) : 0;

		if ( $product_id <= 0 ) {
			return Rest_Controller::error(
				'apex_invalid_product_id',
				__( 'A valid vehicle product ID is required.', 'apex-motors-core' ),
				400
			);
		}

		$result = Wishlist_Service::toggle( $user_id, $product_id );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new \WP_REST_Response(
			array(
				'success'    => true,
				'action'     => $result['action'],
				'product_id' => $result['product_id'],
				'ids'        => $result['ids'],
				'count'      => $result['count'],
			),
			200
		);
	}
}
