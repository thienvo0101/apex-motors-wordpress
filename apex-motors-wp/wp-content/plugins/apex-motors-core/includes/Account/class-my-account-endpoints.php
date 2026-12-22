<?php
/**
 * WooCommerce My Account custom endpoints (wishlist, vip-bookings),
 * luxury Deposit Reservations orders customization, and template loader.
 *
 * @package ApexMotors\Account
 */

declare(strict_types=1);

namespace ApexMotors\Account;

use ApexMotors\Bookings\Vip_Booking_CPT;
use ApexMotors\Commerce\Deposit_Resolver;

defined( 'ABSPATH' ) || exit;

final class My_Account_Endpoints {

	public const ENDPOINT_WISHLIST     = 'wishlist';
	public const ENDPOINT_VIP_BOOKINGS = 'vip-bookings';

	/**
	 * Register rewrite endpoints, query vars, navigation menu, order columns, and view callbacks.
	 *
	 * Note: Rewrite rules are flushed exclusively in Activator::activate() / deactivate(),
	 * never on init.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_endpoints' ), 10 );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_vars' ), 10 );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'customize_account_menu' ), 20 );

		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT_WISHLIST . '_title', array( $this, 'wishlist_endpoint_title' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT_VIP_BOOKINGS . '_title', array( $this, 'vip_bookings_endpoint_title' ) );

		add_action( 'woocommerce_account_' . self::ENDPOINT_WISHLIST . '_endpoint', array( $this, 'render_wishlist_endpoint' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT_VIP_BOOKINGS . '_endpoint', array( $this, 'render_vip_bookings_endpoint' ) );

		// Enhance standard My Account Orders tab & order details with MSRP / Deposit / Balance breakdown.
		add_filter( 'woocommerce_my_account_my_orders_columns', array( $this, 'customize_orders_columns' ), 20 );
		add_action( 'woocommerce_my_account_my_orders_column_apex-vehicle', array( $this, 'render_orders_vehicle_column' ) );
		add_action( 'woocommerce_my_account_my_orders_column_apex-msrp', array( $this, 'render_orders_msrp_column' ) );
		add_action( 'woocommerce_my_account_my_orders_column_apex-deposit', array( $this, 'render_orders_deposit_column' ) );
		add_action( 'woocommerce_my_account_my_orders_column_apex-balance', array( $this, 'render_orders_balance_column' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_order_deposit_summary' ), 10, 1 );
	}

	/**
	 * Register wishlist and vip-bookings rewrite endpoints on EP_ROOT | EP_PAGES.
	 */
	public function register_endpoints(): void {
		add_rewrite_endpoint( self::ENDPOINT_WISHLIST, EP_ROOT | EP_PAGES );
		add_rewrite_endpoint( self::ENDPOINT_VIP_BOOKINGS, EP_ROOT | EP_PAGES );
	}

	/**
	 * Expose custom endpoint slugs to WooCommerce query vars for title and active nav resolution.
	 *
	 * @param array<string, string> $vars Existing WooCommerce query vars.
	 * @return array<string, string>
	 */
	public function add_query_vars( array $vars ): array {
		$vars[ self::ENDPOINT_WISHLIST ]     = self::ENDPOINT_WISHLIST;
		$vars[ self::ENDPOINT_VIP_BOOKINGS ] = self::ENDPOINT_VIP_BOOKINGS;

		return $vars;
	}

	/**
	 * Customize WooCommerce My Account navigation: remove downloads, relabel orders,
	 * and insert Saved Wishlist + VIP Bookings in canonical Spec 02 §7.3 order.
	 *
	 * @param array<string, string> $items Existing navigation items.
	 * @return array<string, string>
	 */
	public function customize_account_menu( array $items ): array {
		unset( $items['downloads'] );

		$ordered = array(
			'dashboard'                 => __( 'Overview', 'apex-motors-core' ),
			'orders'                    => __( 'Deposit Reservations', 'apex-motors-core' ),
			self::ENDPOINT_WISHLIST     => __( 'Saved Wishlist', 'apex-motors-core' ),
			self::ENDPOINT_VIP_BOOKINGS => __( 'VIP Bookings', 'apex-motors-core' ),
			'edit-address'              => __( 'Billing Details', 'apex-motors-core' ),
			'edit-account'              => __( 'Account Details', 'apex-motors-core' ),
		);

		// Preserve any unexpected third-party endpoint cleanly before Sign Out.
		foreach ( $items as $key => $label ) {
			if ( ! array_key_exists( $key, $ordered ) && 'customer-logout' !== $key ) {
				$ordered[ $key ] = $label;
			}
		}

		$ordered['customer-logout'] = __( 'Sign Out', 'apex-motors-core' );

		return $ordered;
	}

	/**
	 * Page title for /my-account/wishlist/.
	 *
	 * @param mixed $title Default title.
	 * @return string
	 */
	public function wishlist_endpoint_title( mixed $title ): string {
		unset( $title );
		return __( 'Saved Wishlist', 'apex-motors-core' );
	}

	/**
	 * Page title for /my-account/vip-bookings/.
	 *
	 * @param mixed $title Default title.
	 * @return string
	 */
	public function vip_bookings_endpoint_title( mixed $title ): string {
		unset( $title );
		return __( 'VIP Bookings', 'apex-motors-core' );
	}

	/**
	 * Render /my-account/wishlist/ using active theme override or plugin fallback template.
	 */
	public function render_wishlist_endpoint(): void {
		$wishlist_products = self::get_current_user_wishlist_products();
		$this->load_template(
			'wishlist.php',
			array(
				'wishlist_products' => $wishlist_products,
			)
		);
	}

	/**
	 * Render /my-account/vip-bookings/ using active theme override or plugin fallback template.
	 */
	public function render_vip_bookings_endpoint(): void {
		$vip_bookings = self::get_current_user_vip_bookings();
		$this->load_template(
			'vip-bookings.php',
			array(
				'vip_bookings' => $vip_bookings,
			)
		);
	}

	/**
	 * Customize standard My Account orders table columns to surface vehicle MSRP, Deposit, and Balance.
	 *
	 * @param array<string, string> $columns Default WooCommerce columns.
	 * @return array<string, string>
	 */
	public function customize_orders_columns( array $columns ): array {
		unset( $columns );

		return array(
			'order-number'  => __( 'Reservation', 'apex-motors-core' ),
			'order-date'    => __( 'Date', 'apex-motors-core' ),
			'apex-vehicle'  => __( 'Reserved Vehicle', 'apex-motors-core' ),
			'apex-msrp'     => __( 'Vehicle MSRP', 'apex-motors-core' ),
			'apex-deposit'  => __( 'Deposit Paid', 'apex-motors-core' ),
			'apex-balance'  => __( 'Est. Remaining Balance', 'apex-motors-core' ),
			'order-status'  => __( 'Status', 'apex-motors-core' ),
			'order-actions' => __( 'Actions', 'apex-motors-core' ),
		);
	}

	/**
	 * Render the Reserved Vehicle column in My Account orders table.
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_orders_vehicle_column( mixed $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$names = array();
		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( $item instanceof \WC_Order_Item_Product ) {
				$names[] = $item->get_name();
			}
		}

		echo esc_html( ! empty( $names ) ? implode( ', ', $names ) : __( 'Showroom Reservation', 'apex-motors-core' ) );
	}

	/**
	 * Render the Vehicle MSRP column in My Account orders table (HPOS-safe).
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_orders_msrp_column( mixed $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$totals = self::get_order_deposit_totals( $order );
		if ( $totals['msrp'] > 0.0 ) {
			echo wp_kses_post( wc_price( $totals['msrp'], array( 'currency' => $order->get_currency() ) ) );
			return;
		}

		echo '&mdash;';
	}

	/**
	 * Render the Deposit Paid column in My Account orders table (HPOS-safe).
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_orders_deposit_column( mixed $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$totals = self::get_order_deposit_totals( $order );
		echo wp_kses_post( wc_price( $totals['deposit'], array( 'currency' => $order->get_currency() ) ) );
	}

	/**
	 * Render the Estimated Remaining Balance column in My Account orders table (HPOS-safe).
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_orders_balance_column( mixed $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$totals = self::get_order_deposit_totals( $order );
		if ( $totals['msrp'] > 0.0 ) {
			echo wp_kses_post( wc_price( $totals['balance'], array( 'currency' => $order->get_currency() ) ) );
			return;
		}

		echo '&mdash;';
	}

	/**
	 * Render a clean Reservation Deposit Breakdown block beneath Order Details (theme-independent).
	 *
	 * @param mixed $order WooCommerce order instance.
	 */
	public function render_order_deposit_summary( mixed $order ): void {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$totals = self::get_order_deposit_totals( $order );
		if ( $totals['msrp'] <= 0.0 ) {
			return;
		}

		$currency     = $order->get_currency();
		$status_label = self::get_reservation_status_label( $order->get_status() );
		?>
		<section class="apex-order-deposit-summary" aria-label="<?php esc_attr_e( 'Reservation Deposit Breakdown', 'apex-motors-core' ); ?>">
			<h3><?php esc_html_e( 'Reservation Deposit Breakdown', 'apex-motors-core' ); ?></h3>
			<table class="woocommerce-table shop_table apex-deposit-breakdown-table">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( 'Reservation Status', 'apex-motors-core' ); ?></th>
						<td><?php echo esc_html( $status_label ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Total Vehicle MSRP', 'apex-motors-core' ); ?></th>
						<td><?php echo wp_kses_post( wc_price( $totals['msrp'], array( 'currency' => $currency ) ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Reservation Deposit Paid', 'apex-motors-core' ); ?></th>
						<td><strong><?php echo wp_kses_post( wc_price( $totals['deposit'], array( 'currency' => $currency ) ) ); ?></strong></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Estimated Remaining Balance at Delivery', 'apex-motors-core' ); ?></th>
						<td><?php echo wp_kses_post( wc_price( $totals['balance'], array( 'currency' => $currency ) ) ); ?></td>
					</tr>
				</tbody>
			</table>
		</section>
		<?php
	}

	/**
	 * Retrieve HPOS-safe MSRP, deposit, and remaining balance totals for an order.
	 *
	 * @param \WC_Order $order Order instance.
	 * @return array{msrp: float, deposit: float, balance: float}
	 */
	public static function get_order_deposit_totals( \WC_Order $order ): array {
		$msrp_meta    = $order->get_meta( '_apex_total_msrp', true );
		$deposit_meta = $order->get_meta( '_apex_total_deposit', true );
		$balance_meta = $order->get_meta( '_apex_total_remaining_balance', true );

		$msrp    = is_numeric( $msrp_meta ) ? round( (float) $msrp_meta, 2 ) : 0.0;
		$deposit = is_numeric( $deposit_meta ) ? round( (float) $deposit_meta, 2 ) : round( (float) $order->get_total(), 2 );
		$balance = is_numeric( $balance_meta ) ? round( (float) $balance_meta, 2 ) : max( 0.0, round( $msrp - $deposit, 2 ) );

		return array(
			'msrp'    => $msrp,
			'deposit' => $deposit,
			'balance' => $balance,
		);
	}

	/**
	 * Map WooCommerce order status slug to showroom reservation copy.
	 *
	 * @param string $status WooCommerce order status without wc- prefix.
	 * @return string
	 */
	public static function get_reservation_status_label( string $status ): string {
		$clean = sanitize_key( $status );
		$map   = array(
			'on-hold'    => __( 'On-Hold: Awaiting Settlement', 'apex-motors-core' ),
			'processing' => __( 'Processing: Allocation Locked', 'apex-motors-core' ),
			'completed'  => __( 'Completed', 'apex-motors-core' ),
			'cancelled'  => __( 'Cancelled', 'apex-motors-core' ),
			'pending'    => __( 'Pending Deposit Confirmation', 'apex-motors-core' ),
			'refunded'   => __( 'Deposit Refunded', 'apex-motors-core' ),
			'failed'     => __( 'Reservation Failed', 'apex-motors-core' ),
		);

		if ( isset( $map[ $clean ] ) ) {
			return $map[ $clean ];
		}

		return function_exists( 'wc_get_order_status_name' )
			? (string) wc_get_order_status_name( $clean )
			: ucfirst( $clean );
	}

	/**
	 * Fetch published WC_Product objects saved in the currently logged-in user's wishlist.
	 *
	 * @return \WC_Product[]
	 */
	public static function get_current_user_wishlist_products(): array {
		if ( ! is_user_logged_in() || ! function_exists( 'wc_get_product' ) ) {
			return array();
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return array();
		}

		$ids = array();
		if ( class_exists( Wishlist_Service::class ) && method_exists( Wishlist_Service::class, 'get_user_wishlist_ids' ) ) {
			$ids = Wishlist_Service::get_user_wishlist_ids( $user_id );
		} else {
			$raw = get_user_meta( $user_id, '_apex_wishlist_ids', true );
			if ( is_array( $raw ) ) {
				foreach ( $raw as $candidate ) {
					$id = absint( $candidate );
					if ( $id > 0 && 'product' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ) {
						$ids[] = $id;
					}
				}
				$ids = array_values( array_unique( $ids ) );
			}
		}

		$products = array();
		foreach ( $ids as $product_id ) {
			$product = wc_get_product( absint( $product_id ) );
			if ( $product instanceof \WC_Product && 'publish' === $product->get_status() ) {
				$products[] = $product;
			}
		}

		return $products;
	}

	/**
	 * Fetch VIP bookings owned STRICTLY by the currently logged-in WordPress user.
	 *
	 * Security: Filters exclusively by _apex_booking_user_id === get_current_user_id()
	 * (never by unverified email address) to prevent IDOR leaks.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_current_user_vip_bookings(): array {
		if ( ! is_user_logged_in() ) {
			return array();
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return array();
		}

		$query = new \WP_Query(
			array(
				'post_type'              => Vip_Booking_CPT::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => 50,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Scoped user-owned VIP bookings list.
				'meta_query'             => array(
					array(
						'key'     => '_apex_booking_user_id',
						'value'   => $user_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		$bookings = array();

		foreach ( $query->posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$booking_id = (int) $post->ID;

			// Defense-in-depth strict ownership check.
			if ( absint( get_post_meta( $booking_id, '_apex_booking_user_id', true ) ) !== $user_id ) {
				continue;
			}

			$status       = Vip_Booking_CPT::sanitize_status( get_post_meta( $booking_id, '_apex_booking_status', true ) );
			$type         = Vip_Booking_CPT::sanitize_type( get_post_meta( $booking_id, '_apex_booking_type', true ) );
			$product_id   = absint( get_post_meta( $booking_id, '_apex_booking_product_id', true ) );
			$variation_id = absint( get_post_meta( $booking_id, '_apex_booking_variation_id', true ) );

			$product_title   = __( 'General Concierge Inquiry', 'apex-motors-core' );
			$product_url     = '';
			$variation_label = '';

			if ( $product_id > 0 && 'product' === get_post_type( $product_id ) ) {
				$product_title = get_the_title( $product_id );
				if ( 'publish' === get_post_status( $product_id ) ) {
					$product_url = (string) get_permalink( $product_id );
				}
			}

			if ( $variation_id > 0 && function_exists( 'wc_get_product' ) ) {
				$variation = wc_get_product( $variation_id );
				if ( $variation instanceof \WC_Product_Variation && (int) $variation->get_parent_id() === $product_id ) {
					$variation_label = wc_get_formatted_variation( $variation, true, false, true );
				}
			}

			$bookings[] = array(
				'id'              => $booking_id,
				'reference'       => Vip_Booking_CPT::format_reference( $booking_id ),
				'status'          => $status,
				'status_label'    => Vip_Booking_CPT::get_status_label( $status ),
				'type'            => $type,
				'type_label'      => Vip_Booking_CPT::get_type_label( $type ),
				'date'            => (string) get_post_meta( $booking_id, '_apex_booking_date', true ),
				'time_slot'       => (string) get_post_meta( $booking_id, '_apex_booking_time_slot', true ),
				'product_id'      => $product_id,
				'product_title'   => $product_title,
				'product_url'     => $product_url,
				'variation_label' => is_string( $variation_label ) ? $variation_label : '',
				'notes'           => (string) get_post_meta( $booking_id, '_apex_booking_notes', true ),
				'submitted_date'  => (string) get_the_date( 'Y-m-d', $booking_id ),
			);
		}

		return $bookings;
	}

	/**
	 * Format a product's MSRP range and resolved deposit for My Account wishlist views.
	 *
	 * @param \WC_Product $product Product instance.
	 * @return array{msrp_formatted: string, deposit_formatted: string}
	 */
	public static function get_wishlist_product_pricing( \WC_Product $product ): array {
		$product_id = (int) $product->get_id();

		if ( class_exists( Deposit_Resolver::class ) ) {
			$range   = Deposit_Resolver::get_msrp_range( $product_id );
			$deposit = Deposit_Resolver::resolve( $product_id, 0, $range['min'] > 0.0 ? $range['min'] : null );

			$msrp_formatted = ( $range['max'] > $range['min'] )
				? sprintf( '%s – %s', Deposit_Resolver::format_usd( $range['min'] ), Deposit_Resolver::format_usd( $range['max'] ) )
				: Deposit_Resolver::format_usd( $range['min'] );

			return array(
				'msrp_formatted'    => $msrp_formatted,
				'deposit_formatted' => Deposit_Resolver::format_usd( $deposit ),
			);
		}

		return array(
			'msrp_formatted'    => wp_strip_all_tags( $product->get_price_html() ),
			'deposit_formatted' => '',
		);
	}

	/**
	 * Resolve active theme override in woocommerce/myaccount/<file> first,
	 * falling back cleanly to plugin templates/myaccount/<file>.
	 *
	 * @param string               $template_name Template filename (e.g. wishlist.php).
	 * @param array<string, mixed> $args          Variables exposed to the template scope.
	 */
	private function load_template( string $template_name, array $args = array() ): void {
		$safe_name = sanitize_file_name( basename( $template_name ) );
		$located   = locate_template( array( 'woocommerce/myaccount/' . $safe_name ) );

		if ( '' === $located ) {
			$located = APEX_MOTORS_CORE_DIR . 'templates' . DIRECTORY_SEPARATOR . 'myaccount' . DIRECTORY_SEPARATOR . $safe_name;
		}

		if ( ! is_readable( $located ) ) {
			return;
		}

		// Expose explicitly passed view variables to the template scope.
		foreach ( $args as $var_name => $var_value ) {
			if ( is_string( $var_name ) && preg_match( '/^[a-zA-Z_][a-zA-Z0-9_]*$/', $var_name ) ) {
				${$var_name} = $var_value;
			}
		}

		include $located;
	}
}
