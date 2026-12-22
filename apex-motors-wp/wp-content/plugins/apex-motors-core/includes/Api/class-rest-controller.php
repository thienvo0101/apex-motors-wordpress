<?php
/**
 * Shared REST API controller orchestrator, security nonces, and IP rate-limiting utilities.
 *
 * @package ApexMotors\Api
 */

declare(strict_types=1);

namespace ApexMotors\Api;

defined( 'ABSPATH' ) || exit;

/**
 * Orchestrates all apex-motors/v1 REST endpoints and provides shared security helpers.
 */
final class Rest_Controller {

	public const API_NAMESPACE = 'apex-motors/v1';

	/**
	 * Register REST API initialization and response header dispatch hooks.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_all_endpoints' ) );
		add_filter( 'rest_post_dispatch', array( $this, 'attach_rate_limit_headers' ), 10, 3 );
	}

	/**
	 * Auto-register all available endpoint classes under apex-motors/v1 using class_exists() guards.
	 */
	public function register_all_endpoints(): void {
		$endpoints = array(
			Bookings_Endpoint::class,
			Vehicles_Endpoint::class,
			Compare_Endpoint::class,
			Wishlist_Endpoint::class,
		);

		foreach ( $endpoints as $endpoint_class ) {
			if ( class_exists( $endpoint_class ) ) {
				$instance = new $endpoint_class();
				if ( method_exists( $instance, 'register_routes' ) ) {
					$instance->register_routes();
				}
			}
		}
	}

	/**
	 * Emit standard HTTP Retry-After header whenever an endpoint returns a 429 rate-limit response.
	 *
	 * @param \WP_HTTP_Response $result  Dispatched REST response.
	 * @param \WP_REST_Server   $server  REST server instance.
	 * @param \WP_REST_Request  $request Current request object.
	 * @return \WP_HTTP_Response
	 */
	public function attach_rate_limit_headers( \WP_HTTP_Response $result, \WP_REST_Server $server, \WP_REST_Request $request ): \WP_HTTP_Response {
		unset( $server, $request );

		if ( 429 === $result->get_status() ) {
			$data = $result->get_data();
			if ( is_array( $data ) && isset( $data['data']['retry_after'] ) ) {
				$result->header( 'Retry-After', (string) max( 1, absint( $data['data']['retry_after'] ) ) );
			}
		}

		return $result;
	}

	/**
	 * Return canonical REST API namespace.
	 *
	 * @return string
	 */
	public static function get_namespace(): string {
		return self::API_NAMESPACE;
	}

	/**
	 * Resolve client IP strictly from REMOTE_ADDR (never trusting spoofable X-Forwarded-For headers).
	 *
	 * @return string
	 */
	public static function get_client_ip(): string {
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) )
			: '';

		$valid_ip = filter_var( $raw_ip, FILTER_VALIDATE_IP );
		return false !== $valid_ip ? (string) $valid_ip : '0.0.0.0';
	}

	/**
	 * Enforce fixed-window IP transient rate limiting for abuse-prone public endpoints.
	 *
	 * @param string $bucket         Rate-limit bucket slug (e.g., 'vip').
	 * @param int    $max_requests   Maximum requests permitted within the window.
	 * @param int    $window_seconds Window duration in seconds.
	 * @return true|\WP_Error
	 */
	public static function check_rate_limit( string $bucket, int $max_requests, int $window_seconds ) {
		$key = 'apex_rl_' . sanitize_key( $bucket ) . '_' . md5( self::get_client_ip() );
		$now = time();

		$record = get_transient( $key );
		if ( ! is_array( $record ) || ! isset( $record['count'], $record['expires_at'] ) || (int) $record['expires_at'] <= $now ) {
			$record = array(
				'count'      => 1,
				'expires_at' => $now + $window_seconds,
			);
			set_transient( $key, $record, $window_seconds );
			return true;
		}

		$count      = absint( $record['count'] );
		$expires_at = (int) $record['expires_at'];

		if ( $count >= $max_requests ) {
			$retry_after = max( 1, $expires_at - $now );
			return self::error(
				'apex_rate_limited',
				__( 'Too many requests from your network. Please wait a few minutes before submitting again.', 'apex-motors-core' ),
				429,
				array( 'retry_after' => $retry_after )
			);
		}

		$record['count'] = $count + 1;
		set_transient( $key, $record, max( 1, $expires_at - $now ) );

		return true;
	}

	/**
	 * Verify a custom WordPress action nonce sent via request header or JSON body parameter.
	 *
	 * @param \WP_REST_Request $request     Incoming request.
	 * @param string           $header_name Header name (e.g., 'X-Apex-Nonce').
	 * @param string           $body_param  Fallback body parameter (e.g., '_apex_nonce').
	 * @param string           $action      WordPress nonce action name.
	 * @return bool
	 */
	public static function verify_action_nonce( \WP_REST_Request $request, string $header_name, string $body_param, string $action ): bool {
		$header_val = $request->get_header( $header_name );
		$nonce      = is_string( $header_val ) ? $header_val : '';
		if ( '' === $nonce ) {
			$param_val = $request->get_param( $body_param );
			$nonce     = is_scalar( $param_val ) ? (string) $param_val : '';
		}

		$nonce = sanitize_text_field( $nonce );
		if ( '' === $nonce ) {
			return false;
		}

		return false !== wp_verify_nonce( $nonce, $action );
	}

	/**
	 * Construct a consistent REST WP_Error with HTTP status and optional extra payload data.
	 *
	 * @param string               $code       Machine-readable error code.
	 * @param string               $message    Human-readable English error message.
	 * @param int                  $status     HTTP status code.
	 * @param array<string, mixed> $extra_data Optional structured details (e.g., validation errors).
	 * @return \WP_Error
	 */
	public static function error( string $code, string $message, int $status, array $extra_data = array() ): \WP_Error {
		$data = array_merge( array( 'status' => $status ), $extra_data );
		return new \WP_Error( $code, $message, $data );
	}
}
