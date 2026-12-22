<?php
/**
 * Priority resolution for vehicle reservation deposits and authoritative MSRP lookups.
 *
 * @package ApexMotors\Commerce
 */

declare(strict_types=1);

namespace ApexMotors\Commerce;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves live MSRP and USD reservation deposits for vehicles and variations.
 */
final class Deposit_Resolver {

	public const OPTION_KEY                = 'apex_motors_core_settings';
	public const META_DEPOSIT              = '_apex_deposit_amount';
	public const DEFAULT_SUPERCAR_DEPOSIT  = 5000.0;
	public const DEFAULT_SUPERBIKE_DEPOSIT = 1500.0;

	/**
	 * Fetch authoritative live MSRP directly from post meta (never from a mutated cart WC_Product).
	 *
	 * @param int $product_id   Parent vehicle product ID.
	 * @param int $variation_id Optional variation ID.
	 * @return float Authoritative MSRP in USD (>= 0.0).
	 */
	public static function get_live_msrp( int $product_id, int $variation_id = 0 ): float {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );
		$target_id    = $variation_id > 0 ? $variation_id : $product_id;

		if ( $target_id <= 0 ) {
			return 0.0;
		}

		// Variable parents can hold multiple _price rows; read all and select lowest positive price.
		if ( 0 === $variation_id ) {
			$all_prices = get_post_meta( $product_id, '_price', false );
			if ( is_array( $all_prices ) && ! empty( $all_prices ) ) {
				$numeric_prices = array();
				foreach ( $all_prices as $price_value ) {
					if ( '' !== $price_value && is_numeric( $price_value ) && (float) $price_value > 0.0 ) {
						$numeric_prices[] = round( (float) $price_value, 2 );
					}
				}
				if ( ! empty( $numeric_prices ) ) {
					return (float) min( $numeric_prices );
				}
			}
		}

		$raw_price = get_post_meta( $target_id, '_price', true );
		if ( '' === $raw_price || ! is_numeric( $raw_price ) ) {
			$raw_price = get_post_meta( $target_id, '_regular_price', true );
		}

		if ( '' === $raw_price || ! is_numeric( $raw_price ) ) {
			return 0.0;
		}

		return max( 0.0, round( (float) $raw_price, 2 ) );
	}

	/**
	 * Fetch authoritative min and max MSRP range for a vehicle product.
	 *
	 * @param int $product_id Parent vehicle product ID.
	 * @return array{min: float, max: float}
	 */
	public static function get_msrp_range( int $product_id ): array {
		$product_id = absint( $product_id );
		if ( $product_id <= 0 ) {
			return array(
				'min' => 0.0,
				'max' => 0.0,
			);
		}

		$all_prices     = get_post_meta( $product_id, '_price', false );
		$numeric_prices = array();

		if ( is_array( $all_prices ) ) {
			foreach ( $all_prices as $price_value ) {
				if ( '' !== $price_value && is_numeric( $price_value ) && (float) $price_value > 0.0 ) {
					$numeric_prices[] = round( (float) $price_value, 2 );
				}
			}
		}

		if ( empty( $numeric_prices ) ) {
			$fallback = self::get_live_msrp( $product_id, 0 );
			return array(
				'min' => $fallback,
				'max' => $fallback,
			);
		}

		return array(
			'min' => (float) min( $numeric_prices ),
			'max' => (float) max( $numeric_prices ),
		);
	}

	/**
	 * Resolve the chargeable USD reservation deposit in strict priority order:
	 * 1. Variation-level _apex_deposit_amount (> 0)
	 * 2. Parent product _apex_deposit_amount (> 0)
	 * 3. Global showroom setting by vehicle_category ($5,000 supercar / $1,500 superbike)
	 * 4. Safety clamp: min(deposit, live_msrp) when live_msrp > 0.
	 *
	 * @param int        $product_id   Parent vehicle product ID.
	 * @param int        $variation_id Optional variation ID.
	 * @param float|null $live_msrp    Optional pre-fetched authoritative MSRP.
	 * @return float Resolved USD deposit amount rounded to 2 decimals.
	 */
	public static function resolve( int $product_id, int $variation_id = 0, ?float $live_msrp = null ): float {
		$product_id   = absint( $product_id );
		$variation_id = absint( $variation_id );

		if ( $product_id <= 0 ) {
			return 0.0;
		}

		$deposit = 0.0;

		// 1. Optional per-variation override.
		if ( $variation_id > 0 ) {
			$var_deposit = get_post_meta( $variation_id, self::META_DEPOSIT, true );
			if ( '' !== $var_deposit && is_numeric( $var_deposit ) && (float) $var_deposit > 0.0 ) {
				$deposit = (float) $var_deposit;
			}
		}

		// 2. Parent product override.
		if ( $deposit <= 0.0 ) {
			$product_deposit = get_post_meta( $product_id, self::META_DEPOSIT, true );
			if ( '' !== $product_deposit && is_numeric( $product_deposit ) && (float) $product_deposit > 0.0 ) {
				$deposit = (float) $product_deposit;
			}
		}

		// 3. Configurable global category default.
		if ( $deposit <= 0.0 ) {
			$settings = self::get_settings();
			if ( has_term( 'superbike', 'vehicle_category', $product_id ) ) {
				$deposit = isset( $settings['default_deposit_superbike'] ) && is_numeric( $settings['default_deposit_superbike'] )
					? (float) $settings['default_deposit_superbike']
					: self::DEFAULT_SUPERBIKE_DEPOSIT;
			} else {
				$deposit = isset( $settings['default_deposit_supercar'] ) && is_numeric( $settings['default_deposit_supercar'] )
					? (float) $settings['default_deposit_supercar']
					: self::DEFAULT_SUPERCAR_DEPOSIT;
			}
		}

		$deposit = max( 0.0, round( $deposit, 2 ) );

		// 4. Safety clamp against live MSRP so remaining balance is never negative.
		$msrp = null !== $live_msrp
			? max( 0.0, round( $live_msrp, 2 ) )
			: self::get_live_msrp( $product_id, $variation_id );

		if ( $msrp > 0.0 && $deposit > $msrp ) {
			$deposit = $msrp;
		}

		return round( $deposit, 2 );
	}

	/**
	 * Format a numeric USD value cleanly for plain-text JSON or UI displays.
	 *
	 * @param float $amount Amount in USD.
	 * @return string Plain formatted currency string (e.g., "$5,000.00").
	 */
	public static function format_usd( float $amount ): string {
		if ( function_exists( 'wc_price' ) ) {
			$formatted = wp_strip_all_tags( wc_price( $amount ) );
			return html_entity_decode( $formatted, ENT_QUOTES, 'UTF-8' );
		}

		return '$' . number_format( $amount, 2, '.', ',' );
	}

	/**
	 * Read global plugin settings cleanly without hard-coupling load order.
	 *
	 * @return array<string, mixed>
	 */
	private static function get_settings(): array {
		if ( class_exists( '\\ApexMotors\\Settings\\Settings_Page' ) && method_exists( '\\ApexMotors\\Settings\\Settings_Page', 'get_settings' ) ) {
			$settings = \ApexMotors\Settings\Settings_Page::get_settings();
			if ( is_array( $settings ) ) {
				return $settings;
			}
		}

		$stored = get_option( self::OPTION_KEY, array() );
		return is_array( $stored ) ? $stored : array();
	}
}
