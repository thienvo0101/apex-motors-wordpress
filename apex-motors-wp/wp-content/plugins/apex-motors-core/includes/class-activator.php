<?php
/**
 * Activation and deactivation lifecycle handler for Apex Motors Core.
 *
 * @package ApexMotors
 */

declare(strict_types=1);

namespace ApexMotors;

defined( 'ABSPATH' ) || exit;

final class Activator {

	/**
	 * Run idempotent setup tasks on plugin activation.
	 */
	public static function activate(): void {
		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			wp_die(
				esc_html__( 'Apex Motors Core requires PHP 8.2 or higher.', 'apex-motors-core' ),
				esc_html__( 'Plugin Activation Error', 'apex-motors-core' ),
				array( 'back_link' => true )
			);
		}

		// Seed default settings non-destructively when absent.
		if ( class_exists( Settings\Settings_Page::class ) ) {
			add_option(
				Settings\Settings_Page::OPTION_KEY,
				Settings\Settings_Page::get_defaults(),
				'',
				false
			);
		}

		update_option( 'apex_motors_core_version', APEX_MOTORS_CORE_VERSION, false );

		// Register vehicle taxonomies and idempotently seed canonical terms.
		if ( class_exists( Catalog\Taxonomies::class ) ) {
			Catalog\Taxonomies::register_taxonomies();
			Catalog\Taxonomies::seed_default_terms();
		}

		// Ensure global WooCommerce attributes (pa_trim, pa_exterior_color) exist.
		if ( class_exists( Catalog\Attributes::class ) ) {
			Catalog\Attributes::ensure_global_attributes();
		}

		// Register VIP Booking CPT if present before flushing rewrites.
		if ( class_exists( Bookings\Vip_Booking_CPT::class ) ) {
			$vip_cpt = new Bookings\Vip_Booking_CPT();
			if ( method_exists( $vip_cpt, 'register_post_type' ) ) {
				$vip_cpt->register_post_type();
			}
		}

		// Register My Account custom endpoints (wishlist, vip-bookings) before flushing rewrites.
		if ( class_exists( Account\My_Account_Endpoints::class ) ) {
			$endpoints = new Account\My_Account_Endpoints();
			$endpoints->register_endpoints();
		}

		delete_transient( 'apex_motors_catalog_bounds' );
		delete_option( 'apex_motors_core_needs_rewrite_flush' );
		flush_rewrite_rules( false );
	}

	/**
	 * Clean up transient caches and rewrite rules on plugin deactivation.
	 */
	public static function deactivate(): void {
		delete_transient( 'apex_motors_catalog_bounds' );
		delete_option( 'apex_motors_core_needs_rewrite_flush' );
		flush_rewrite_rules( false );
	}
}
