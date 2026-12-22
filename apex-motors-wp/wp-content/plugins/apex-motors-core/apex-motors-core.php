<?php
/**
 * Plugin Name:       Apex Motors Core
 * Plugin URI:        https://github.com/apex-motors/apex-motors-wordpress
 * Description:       Companion core plugin for the Apex Motors Dark Luxury Supercar & Superbike Showroom (catalog schema, reservation deposits, VIP bookings, REST API, and customer account endpoints).
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Requires Plugins:  woocommerce
 * Author:            Apex Motors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       apex-motors-core
 * Domain Path:       /languages
 * WC requires at least: 9.0
 * WC tested up to:   9.8
 *
 * @package ApexMotors
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'APEX_MOTORS_CORE_VERSION', '1.1.0' );
define( 'APEX_MOTORS_CORE_FILE', __FILE__ );
define( 'APEX_MOTORS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'APEX_MOTORS_CORE_URL', plugin_dir_url( __FILE__ ) );
define( 'APEX_MOTORS_CORE_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Lightweight zero-Composer autoloader mapping ApexMotors\Subdir\Class_Name
 * to includes/Subdir/class-class-name.php (and ApexMotors\Class_Name to includes/class-class-name.php).
 */
spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'ApexMotors\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative   = substr( $class_name, strlen( $prefix ) );
		$segments   = explode( '\\', $relative );
		$short_name = array_pop( $segments );

		if ( ! is_string( $short_name ) || '' === $short_name ) {
			return;
		}

		$file_name = 'class-' . strtolower( str_replace( '_', '-', $short_name ) ) . '.php';
		$subdir    = ! empty( $segments ) ? implode( DIRECTORY_SEPARATOR, $segments ) . DIRECTORY_SEPARATOR : '';
		$file_path = APEX_MOTORS_CORE_DIR . 'includes' . DIRECTORY_SEPARATOR . $subdir . $file_name;

		if ( is_readable( $file_path ) ) {
			require_once $file_path;
		}
	}
);

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				APEX_MOTORS_CORE_FILE,
				true
			);
		}
	}
);

register_activation_hook(
	APEX_MOTORS_CORE_FILE,
	static function (): void {
		\ApexMotors\Activator::activate();
	}
);

register_deactivation_hook(
	APEX_MOTORS_CORE_FILE,
	static function (): void {
		\ApexMotors\Activator::deactivate();
	}
);

/**
 * Display an admin notice when WooCommerce is inactive.
 */
function apex_motors_core_woocommerce_missing_notice(): void {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'Apex Motors Core requires WooCommerce to be installed and active. Showroom features are paused until WooCommerce is activated.', 'apex-motors-core' )
	);
}

/**
 * Boot the companion plugin after all plugins have loaded.
 */
add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain(
			'apex-motors-core',
			false,
			dirname( APEX_MOTORS_CORE_BASENAME ) . '/languages'
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', 'apex_motors_core_woocommerce_missing_notice' );
			return;
		}

		\ApexMotors\Plugin::instance()->boot();
	},
	20
);

if ( ! function_exists( 'apex_motors_core_plugin' ) ) {
	/**
	 * Retrieve the booted ApexMotors\Plugin singleton when WooCommerce is active.
	 *
	 * @return \ApexMotors\Plugin|null
	 */
	function apex_motors_core_plugin(): ?\ApexMotors\Plugin {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( \ApexMotors\Plugin::class ) ) {
			return null;
		}

		return \ApexMotors\Plugin::instance();
	}
}
