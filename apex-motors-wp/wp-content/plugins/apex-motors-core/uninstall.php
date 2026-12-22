<?php
/**
 * Safe uninstall cleanup for Apex Motors Core.
 *
 * Removes plugin configuration options and ephemeral caches while deliberately
 * preserving WooCommerce products, deposit orders, customer wishlists, and
 * VIP booking records so business data is never lost on uninstall.
 *
 * @package ApexMotors
 */

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

delete_option( 'apex_motors_core_settings' );
delete_option( 'apex_motors_core_version' );
delete_option( 'apex_motors_core_needs_rewrite_flush' );
delete_transient( 'apex_motors_catalog_bounds' );

// Remove transient rate-limit buckets cleanly using prepared LIKE patterns.
$transient_like         = $wpdb->esc_like( '_transient_apex_rl_' ) . '%';
$transient_timeout_like = $wpdb->esc_like( '_transient_timeout_apex_rl_' ) . '%';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$transient_like,
		$transient_timeout_like
	)
);
