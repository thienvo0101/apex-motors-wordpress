<?php
/**
 * Apex Motors Theme Bootstrap.
 *
 * Loads presentation modules cleanly and degrades gracefully if WooCommerce
 * or the companion Apex Motors Core plugin is temporarily deactivated.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'APEX_MOTORS_VERSION', '1.3.0' );
define( 'APEX_MOTORS_DIR', get_template_directory() );
define( 'APEX_MOTORS_URI', get_template_directory_uri() );

/**
 * Determine whether WooCommerce is active.
 *
 * @return bool
 */
function apex_motors_is_woocommerce_active(): bool {
	return class_exists( 'WooCommerce' );
}

/**
 * Determine whether the companion Apex Motors Core plugin is active.
 *
 * @return bool
 */
function apex_motors_is_core_active(): bool {
	return class_exists( '\ApexMotors\Plugin' ) || defined( 'APEX_MOTORS_CORE_VERSION' );
}

/**
 * Display a non-fatal WP Admin notice when required companion plugins are inactive.
 */
function apex_motors_dependency_admin_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	$missing = array();
	if ( ! apex_motors_is_woocommerce_active() ) {
		$missing[] = __( 'WooCommerce (free)', 'apex-motors' );
	}
	if ( ! apex_motors_is_core_active() ) {
		$missing[] = __( 'Apex Motors Core companion plugin', 'apex-motors' );
	}

	if ( empty( $missing ) ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p></div>',
		esc_html__( 'Apex Motors Theme:', 'apex-motors' ),
		esc_html(
			sprintf(
				/* translators: %s: comma-separated list of missing plugins. */
				__( 'Please install and activate %s for full showroom, deposit checkout, and VIP booking functionality.', 'apex-motors' ),
				implode( ' & ', $missing )
			)
		)
	);
}
add_action( 'admin_notices', 'apex_motors_dependency_admin_notice' );

/**
 * Load modular theme includes.
 */
$apex_motors_includes = array(
	'/inc/setup.php',
	'/inc/language.php',
	'/inc/customizer.php',
	'/inc/template-helpers.php',
	'/inc/woocommerce-setup.php',
	'/inc/enqueue.php',
);

foreach ( $apex_motors_includes as $apex_motors_file ) {
	$apex_motors_path = APEX_MOTORS_DIR . $apex_motors_file;
	if ( file_exists( $apex_motors_path ) ) {
		require_once $apex_motors_path;
	}
}
