<?php
/**
 * Core plugin singleton orchestrating Apex Motors subsystems.
 *
 * @package ApexMotors
 */

declare(strict_types=1);

namespace ApexMotors;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Guard flag preventing duplicate hook registration.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Instantiated subsystem map keyed by module handle.
	 *
	 * @var array<string, object>
	 */
	private array $modules = array();

	/**
	 * Private constructor enforcing singleton usage.
	 */
	private function __construct() {}

	/**
	 * Retrieve the singleton Plugin instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Boot all available Apex Motors subsystems using class_exists() guards
	 * so parallel and downstream modules auto-wire cleanly without editing this file.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		$module_classes = array(
			'taxonomies'           => Catalog\Taxonomies::class,
			'attributes'           => Catalog\Attributes::class,
			'vehicle_meta'         => Catalog\Vehicle_Meta::class,
			'settings_page'        => Settings\Settings_Page::class,
			'showcase_importer'    => Admin\Showcase_Importer::class,
			'deposit_manager'      => Commerce\Deposit_Manager::class,
			'order_meta'           => Commerce\Order_Meta::class,
			'shipping_policy'      => Commerce\Shipping_Policy::class,
			'vip_booking_cpt'      => Bookings\Vip_Booking_CPT::class,
			'vip_booking_admin'    => Bookings\Vip_Booking_Admin::class,
			'rest_controller'      => Api\Rest_Controller::class,
			'my_account_endpoints' => Account\My_Account_Endpoints::class,
			'wishlist_service'     => Account\Wishlist_Service::class,
		);

		foreach ( $module_classes as $key => $class_name ) {
			if ( ! class_exists( $class_name ) ) {
				continue;
			}

			$instance = new $class_name();

			if ( method_exists( $instance, 'register' ) ) {
				$instance->register();
			}

			$this->modules[ $key ] = $instance;
		}
	}

	/**
	 * Retrieve a registered subsystem instance by key.
	 *
	 * @param string $key Module handle key.
	 * @return object|null
	 */
	public function get_module( string $key ): ?object {
		return $this->modules[ $key ] ?? null;
	}

	/**
	 * Retrieve all registered subsystem instances.
	 *
	 * @return array<string, object>
	 */
	public function get_modules(): array {
		return $this->modules;
	}
}
