<?php
/**
 * Lightweight, idempotent 18-model Curated Showcase Importer.
 *
 * Imports 18 showcase vehicles (15 Supercars + 3 Superbikes)
 * with realistic trims, exterior color swatches, full _apex_* specifications,
 * MSRP pricing, deposit overrides/fallbacks, and local studio WebP imagery
 * without external network dependencies.
 *
 * @package ApexMotors\Admin
 */

declare(strict_types=1);

namespace ApexMotors\Admin;

use ApexMotors\Catalog\Attributes;
use ApexMotors\Catalog\Taxonomies;
use ApexMotors\Catalog\Vehicle_Meta;
use ApexMotors\Settings\Settings_Page;

defined( 'ABSPATH' ) || exit;

final class Showcase_Importer {

	public const META_SHOWCASE_SLUG  = '_apex_showcase_slug';
	public const META_SHOWCASE_ASSET = '_apex_showcase_asset';
	public const ACTION_IMPORT       = 'apex_motors_core_import_showcase';
	public const NONCE_ACTION        = 'apex_motors_core_import_showcase';
	public const NONCE_NAME          = 'apex_motors_core_import_showcase_nonce';

	/**
	 * Register WP Admin UI hooks, form handler, and optional WP-CLI command.
	 */
	public function register(): void {
		add_action( 'apex_motors_core_settings_page_notices', array( $this, 'render_admin_notice' ) );
		add_action( 'apex_motors_core_settings_page_after_form', array( $this, 'render_settings_panel' ) );
		add_action( 'admin_post_' . self::ACTION_IMPORT, array( $this, 'handle_admin_import' ) );

		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
			\WP_CLI::add_command( 'apex showcase import', array( $this, 'cli_import' ) );
		}
	}

	/**
	 * Return the canonical 18 flagship showcase vehicle definitions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_showcase_catalog(): array {
		$base = array(
			array(
				'slug'              => 'porsche-911-gt3-rs',
				'name'              => '2026 Porsche 911 GT3 RS',
				'featured'          => false,
				'category'          => 'supercar',
				'brand_slug'        => 'porsche',
				'brand_label'       => 'Porsche',
				'fuel'              => 'petrol',
				'image_file'        => 'porsche-911-gt3-rs.webp',
				'deposit_override'  => '',
				'short_description' => 'Motorsport-derived active aerodynamics and a 9,000 RPM naturally aspirated flat-six built for uncompromising lap precision.',
				'description'       => 'Factory-new 2026 Porsche 911 GT3 RS delivered with full motorsport DRS rear wing, double-wishbone front axle, and bespoke carbon-fiber body architecture. Reserve your showroom allocation online or arrange a private concierge viewing.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '4.0L Naturally Aspirated Flat-6',
					Vehicle_Meta::META_HORSEPOWER      => 518,
					Vehicle_Meta::META_TORQUE          => 465,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 3.2,
					Vehicle_Meta::META_TOP_SPEED       => 296,
					Vehicle_Meta::META_TRANSMISSION    => '7-Speed PDK Dual-Clutch',
					Vehicle_Meta::META_DRIVETRAIN      => 'RWD',
					Vehicle_Meta::META_CURB_WEIGHT     => 1450,
				),
				'trims'             => array(
					'Standard'         => 241300.00,
					'Weissach Package' => 274820.00,
				),
				'colors'            => array(
					'Ice Grey Metallic'  => '#CFD4D8',
					'GT Silver Metallic' => '#A6AAAD',
					'Guards Red'         => '#C61C22',
				),
			),
			array(
				'slug'              => 'ferrari-296-gtb',
				'name'              => '2026 Ferrari 296 GTB',
				'featured'          => true,
				'category'          => 'supercar',
				'brand_slug'        => 'ferrari',
				'brand_label'       => 'Ferrari',
				'fuel'              => 'hybrid',
				'image_file'        => 'ferrari-296-gtb.webp',
				'deposit_override'  => '',
				'short_description' => 'Maranello\'s 819 HP 120-degree twin-turbo V6 plug-in hybrid berlinetta redefining mid-rear-engine agility.',
				'description'       => 'Factory-new 2026 Ferrari 296 GTB pairing an instantaneous electric motor with Ferrari\'s acclaimed 3.0L V6 twin-turbo powertrain. Configure Base or track-focused Assetto Fiorano specification and lock your build allocation today.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '3.0L Twin-Turbo V6 Plug-In Hybrid',
					Vehicle_Meta::META_HORSEPOWER      => 819,
					Vehicle_Meta::META_TORQUE          => 740,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.9,
					Vehicle_Meta::META_TOP_SPEED       => 330,
					Vehicle_Meta::META_TRANSMISSION    => '8-Speed F1 Dual-Clutch (DCT)',
					Vehicle_Meta::META_DRIVETRAIN      => 'RWD',
					Vehicle_Meta::META_CURB_WEIGHT     => 1470,
				),
				'trims'             => array(
					'Base'            => 342205.00,
					'Assetto Fiorano' => 384500.00,
				),
				'colors'            => array(
					'Rosso Corsa'   => '#D40000',
					'Nero Daytona'  => '#141519',
					'Giallo Modena' => '#F4C300',
				),
			),
			array(
				'slug'              => 'lamborghini-revuelto',
				'name'              => '2026 Lamborghini Revuelto',
				'featured'          => true,
				'category'          => 'supercar',
				'brand_slug'        => 'lamborghini',
				'brand_label'       => 'Lamborghini',
				'fuel'              => 'hybrid',
				'image_file'        => 'lamborghini-revuelto.webp',
				'deposit_override'  => '10000.00',
				'short_description' => 'The 1,001 HP V12 High Performance Electrified Vehicle combining Sant\'Agata theatre with tri-motor e-4WD precision.',
				'description'       => 'Factory-new 2026 Lamborghini Revuelto built around a full carbon monofuselage and a naturally aspirated 6.5L V12 augmented by three electric motors. Requires a $10,000 online reservation hold to secure priority build allocation.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '6.5L Naturally Aspirated V12 + Tri-Motor PHEV',
					Vehicle_Meta::META_HORSEPOWER      => 1001,
					Vehicle_Meta::META_TORQUE          => 1062,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.5,
					Vehicle_Meta::META_TOP_SPEED       => 350,
					Vehicle_Meta::META_TRANSMISSION    => '8-Speed Transverse Dual-Clutch',
					Vehicle_Meta::META_DRIVETRAIN      => 'AWD (e-4WD)',
					Vehicle_Meta::META_CURB_WEIGHT     => 1772,
				),
				'trims'             => array(
					'Base'              => 608358.00,
					'Ad Personam Track' => 665000.00,
				),
				'colors'            => array(
					'Arancio Apodis'   => '#E8531A',
					'Nero Noctis'      => '#111216',
					'Bianco Monocerus' => '#ECEEE9',
				),
			),
			array(
				'slug'              => 'mclaren-750s-coupe',
				'name'              => '2026 McLaren 750S Coupe',
				'featured'          => false,
				'category'          => 'supercar',
				'brand_slug'        => 'mclaren',
				'brand_label'       => 'McLaren',
				'fuel'              => 'petrol',
				'image_file'        => 'mclaren-750s-coupe.webp',
				'deposit_override'  => '',
				'short_description' => 'Featherweight carbon Monocage II construction paired with 740 HP of twin-turbocharged V8 immediacy.',
				'description'       => 'Factory-new 2026 McLaren 750S Coupe delivering benchmark power-to-weight engagement, Proactive Chassis Control III, and central-exit stainless exhaust acoustics. Available for direct allocation deposit and private showroom consultation.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '4.0L Twin-Turbocharged V8',
					Vehicle_Meta::META_HORSEPOWER      => 740,
					Vehicle_Meta::META_TORQUE          => 800,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.8,
					Vehicle_Meta::META_TOP_SPEED       => 332,
					Vehicle_Meta::META_TRANSMISSION    => '7-Speed Seamless Shift (SSG)',
					Vehicle_Meta::META_DRIVETRAIN      => 'RWD',
					Vehicle_Meta::META_CURB_WEIGHT     => 1389,
				),
				'trims'             => array(
					'Standard'         => 324000.00,
					'Performance Pack' => 358500.00,
				),
				'colors'            => array(
					'Papaya Spark' => '#F26A1B',
					'Onyx Black'   => '#131418',
					'Ceramic Grey' => '#848B92',
				),
			),
			array(
				'slug'              => 'rimac-nevera',
				'name'              => '2026 Rimac Nevera',
				'featured'          => true,
				'category'          => 'supercar',
				'brand_slug'        => 'rimac',
				'brand_label'       => 'Rimac',
				'fuel'              => 'electric',
				'image_file'        => 'rimac-nevera.webp',
				'deposit_override'  => '25000.00',
				'short_description' => '1,914 HP all-electric hypercar achieving 0–100 km/h in 1.81 seconds via quad-motor torque vectoring.',
				'description'       => 'Factory-new 2026 Rimac Nevera flagship electric hypercar engineered with four independent permanent-magnet motors, 120 kWh structural battery pack, and carbon monocoque. Bespoke limited allocation subject to a $25,000 online reservation hold.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => 'Quad Permanent-Magnet Electric Motors (120 kWh)',
					Vehicle_Meta::META_HORSEPOWER      => 1914,
					Vehicle_Meta::META_TORQUE          => 2360,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 1.81,
					Vehicle_Meta::META_TOP_SPEED       => 412,
					Vehicle_Meta::META_TRANSMISSION    => 'Single-Speed Quad Torque Vectoring',
					Vehicle_Meta::META_DRIVETRAIN      => 'AWD (R-AWTV 2)',
					Vehicle_Meta::META_CURB_WEIGHT     => 2300,
				),
				'trims'             => array(
					'Standard'            => 2200000.00,
					'Time Attack Edition' => 2450000.00,
				),
				'colors'            => array(
					'Stellar Black'     => '#101218',
					'Pearlescent White' => '#E8ECEF',
					'Lightning Green'   => '#78D62A',
				),
			),
			array(
				'slug'              => 'ducati-panigale-v4-s',
				'name'              => '2026 Ducati Panigale V4 S',
				'featured'          => true,
				'category'          => 'superbike',
				'brand_slug'        => 'ducati',
				'brand_label'       => 'Ducati',
				'fuel'              => 'petrol',
				'image_file'        => 'ducati-panigale-v4-s.webp',
				'deposit_override'  => '',
				'short_description' => 'Borgo Panigale\'s MotoGP-derived 216 HP Desmosedici Stradale V4 superbike with Ohlins Smart EC 3.0 suspension.',
				'description'       => 'Factory-new 2026 Ducati Panigale V4 S sculpted with integrated aerodynamic winglets, forged aluminum wheels, and Brembo Hypure calipers. Reserve online with a $1,500 superbike allocation deposit.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '1,103 cc Desmosedici Stradale 90-deg V4',
					Vehicle_Meta::META_HORSEPOWER      => 216,
					Vehicle_Meta::META_TORQUE          => 121,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.8,
					Vehicle_Meta::META_TOP_SPEED       => 299,
					Vehicle_Meta::META_TRANSMISSION    => '6-Speed Ducati Quick Shift (DQS 2.0)',
					Vehicle_Meta::META_DRIVETRAIN      => 'Chain Drive (Rear Wheel)',
					Vehicle_Meta::META_CURB_WEIGHT     => 187,
				),
				'trims'             => array(
					'Standard'          => 33895.00,
					'Carbon Track Pack' => 38995.00,
				),
				'colors'            => array(
					'Ducati Red'          => '#CC0000',
					'Stealth Matte Black' => '#1C1D22',
				),
			),
			array(
				'slug'              => 'bmw-m-1000-rr',
				'name'              => '2026 BMW M 1000 RR',
				'featured'          => false,
				'category'          => 'superbike',
				'brand_slug'        => 'bmw-motorrad',
				'brand_label'       => 'BMW Motorrad',
				'fuel'              => 'petrol',
				'image_file'        => 'bmw-m-1000-rr.webp',
				'deposit_override'  => '',
				'short_description' => 'WorldSBK-homologated carbon aero superbike pushing 212 HP and 314 km/h with M Carbon wheel options.',
				'description'       => 'Factory-new 2026 BMW M 1000 RR engineered in the wind tunnel with high-downforce M Winglets, titanium connecting rods, and M Brake calipers. Available in Base or M Competition trim.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '999 cc Water/Oil-Cooled Inline-4 ShiftCam',
					Vehicle_Meta::META_HORSEPOWER      => 212,
					Vehicle_Meta::META_TORQUE          => 113,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.9,
					Vehicle_Meta::META_TOP_SPEED       => 314,
					Vehicle_Meta::META_TRANSMISSION    => '6-Speed Shift Assistant Pro',
					Vehicle_Meta::META_DRIVETRAIN      => 'Chain Drive (M Endurance)',
					Vehicle_Meta::META_CURB_WEIGHT     => 192,
				),
				'trims'             => array(
					'Base'          => 33345.00,
					'M Competition' => 38690.00,
				),
				'colors'            => array(
					'Light White M Motorsport' => '#EAECEF',
					'Blackstorm Metallic'      => '#191B20',
				),
			),
			array(
				'slug'              => 'kawasaki-ninja-h2-carbon',
				'name'              => '2026 Kawasaki Ninja H2 Carbon',
				'featured'          => false,
				'category'          => 'superbike',
				'brand_slug'        => 'kawasaki',
				'brand_label'       => 'Kawasaki',
				'fuel'              => 'petrol',
				'image_file'        => 'kawasaki-ninja-h2-carbon.webp',
				'deposit_override'  => '',
				'short_description' => 'Hand-built supercharged hypersport machine featuring a carbon-fiber upper cowl and self-healing mirror matte finish.',
				'description'       => 'Factory-new 2026 Kawasaki Ninja H2 Carbon powered by Kawasaki\'s balanced in-house centrifugal supercharger delivering relentless 228 HP acceleration and unmatched straight-line velocity.',
				'specs'             => array(
					Vehicle_Meta::META_MODEL_YEAR      => 2026,
					Vehicle_Meta::META_ENGINE          => '998 cc Supercharged DOHC Inline-4',
					Vehicle_Meta::META_HORSEPOWER      => 228,
					Vehicle_Meta::META_TORQUE          => 141,
					Vehicle_Meta::META_ZERO_TO_HUNDRED => 2.7,
					Vehicle_Meta::META_TOP_SPEED       => 331,
					Vehicle_Meta::META_TRANSMISSION    => '6-Speed Dog-Ring Quick Shifter',
					Vehicle_Meta::META_DRIVETRAIN      => 'Chain Drive (Rear Wheel)',
					Vehicle_Meta::META_CURB_WEIGHT     => 238,
				),
				'trims'             => array(
					'Standard'            => 36000.00,
					'Performance Edition' => 39500.00,
				),
				'colors'            => array(
					'Mirror Coated Matte Spark Black' => '#1A1C21',
				),
			),
		);
		return array_merge( $base, require __DIR__ . '/hypercars.php' );
	}

	/**
	 * Render admin feedback banner after triggering the one-click showcase import.
	 */
	public function render_admin_notice(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect summary banner.
		if ( ! isset( $_GET['apex_showcase_imported'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$created = isset( $_GET['created'] ) ? absint( wp_unslash( $_GET['created'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$skipped = isset( $_GET['skipped'] ) ? absint( wp_unslash( $_GET['skipped'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$errors  = isset( $_GET['errors'] ) ? absint( wp_unslash( $_GET['errors'] ) ) : 0;

		$notice_class = $errors > 0 ? 'notice-warning' : 'notice-success';
		?>
		<div class="notice <?php echo esc_attr( $notice_class ); ?> is-dismissible">
			<p>
				<?php
				printf(
					/* translators: 1: created count, 2: skipped count, 3: error count */
					esc_html__( 'Curated Showcase Importer finished: %1$d created, %2$d skipped (already imported), %3$d errors.', 'apex-motors-core' ),
					absint( $created ),
					absint( $skipped ),
					absint( $errors )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render the nonce-protected one-click showcase importer panel inside Apex Motors -> Settings.
	 */
	public function render_settings_panel(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$catalog        = self::get_showcase_catalog();
		$total_models   = count( $catalog );
		$imported_count = $this->count_imported_models();
		?>
		<hr style="margin: 28px 0;" />
		<div class="card" style="max-width: 820px; padding: 18px 22px;">
			<h2><?php esc_html_e( 'Curated Showcase Starter Pack (18 Models)', 'apex-motors-core' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: imported count, 2: total showcase models */
					esc_html__( 'Status: %1$d of %2$d curated showroom models currently imported. Importing is strictly idempotent — existing models keyed by _apex_showcase_slug and studio images keyed by _apex_showcase_asset are skipped without creating duplicates.', 'apex-motors-core' ),
					absint( $imported_count ),
					absint( $total_models )
				);
				?>
			</p>
			<ul style="list-style: disc; margin-left: 20px; columns: 2;">
				<?php foreach ( $catalog as $vehicle ) : ?>
					<li>
						<strong><?php echo esc_html( (string) $vehicle['name'] ); ?></strong>
						(<?php echo esc_html( ucfirst( (string) $vehicle['category'] ) . ' · ' . ucfirst( (string) $vehicle['fuel'] ) ); ?>)
					</li>
				<?php endforeach; ?>
			</ul>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 16px;">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION_IMPORT ); ?>" />
				<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>
				<?php
				submit_button(
					__( 'Import Curated Showcase Vehicles (18 Models)', 'apex-motors-core' ),
					'secondary',
					'apex_import_showcase_submit',
					false
				);
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle authenticated WP Admin one-click import POST requests.
	 */
	public function handle_admin_import(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to import showcase vehicles.', 'apex-motors-core' ),
				esc_html__( 'Access Denied', 'apex-motors-core' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_NAME );

		$summary = $this->import_all();

		$redirect_url = add_query_arg(
			array(
				'page'                   => Settings_Page::PAGE_SLUG,
				'apex_showcase_imported' => '1',
				'created'                => $summary['created'],
				'skipped'                => $summary['skipped'],
				'errors'                 => $summary['errors'],
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * WP-CLI handler for `wp apex showcase import`.
	 *
	 * @param array<int, string>    $args       Positional arguments.
	 * @param array<string, string> $assoc_args Associative flags.
	 */
	public function cli_import( array $args = array(), array $assoc_args = array() ): void {
		unset( $args, $assoc_args );
		$summary = $this->import_all();

		if ( class_exists( 'WP_CLI' ) ) {
			\WP_CLI::success(
				sprintf(
					'Apex Motors Showcase import complete: %d created, %d skipped, %d errors.',
					$summary['created'],
					$summary['skipped'],
					$summary['errors']
				)
			);
		}
	}

	/**
	 * Idempotently import all 18 curated showcase models.
	 *
	 * @return array{created: int, skipped: int, errors: int, messages: string[]}
	 */
	public function import_all(): array {
		$summary = array(
			'created'  => 0,
			'skipped'  => 0,
			'errors'   => 0,
			'messages' => array(),
		);

		if ( ! class_exists( 'WC_Product_Variable' ) || ! class_exists( 'WC_Product_Variation' ) ) {
			++$summary['errors'];
			$summary['messages'][] = __( 'WooCommerce product classes are unavailable.', 'apex-motors-core' );
			return $summary;
		}

		// Ensure taxonomies, canonical terms, and global attributes exist before authoring vehicles.
		Taxonomies::register_taxonomies();
		Taxonomies::seed_default_terms();
		Attributes::ensure_global_attributes();

		foreach ( self::get_showcase_catalog() as $model ) {
			$slug = sanitize_title( (string) $model['slug'] );

			if ( $this->find_existing_product_id( $slug ) > 0 ) {
				++$summary['skipped'];
				continue;
			}

			$product_id = $this->create_variable_vehicle( $model );

			if ( $product_id > 0 ) {
				++$summary['created'];
			} else {
				++$summary['errors'];
				$summary['messages'][] = sprintf(
					/* translators: %s: vehicle model slug */
					__( 'Failed to create showcase model: %s', 'apex-motors-core' ),
					$slug
				);
			}
		}

		Vehicle_Meta::flush_catalog_bounds_cache();

		return $summary;
	}

	/**
	 * Count how many of the 18 canonical showcase models currently exist in the catalog.
	 *
	 * @return int
	 */
	public function count_imported_models(): int {
		$count = 0;

		foreach ( self::get_showcase_catalog() as $model ) {
			if ( $this->find_existing_product_id( (string) $model['slug'] ) > 0 ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Find an existing product ID by its idempotency _apex_showcase_slug meta key.
	 *
	 * @param string $slug Showcase slug.
	 * @return int Product ID or 0 when absent.
	 */
	private function find_existing_product_id( string $slug ): int {
		$ids = get_posts(
			array(
				'post_type'              => 'product',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private' ),
				'meta_key'               => self::META_SHOWCASE_SLUG,
				'meta_value'             => $slug,
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		return ( is_array( $ids ) && ! empty( $ids ) ) ? absint( $ids[0] ) : 0;
	}

	/**
	 * Create a single WooCommerce Variable Product with taxonomies, attributes,
	 * variations, 11 _apex_* meta specs, and local studio featured image.
	 *
	 * @param array<string, mixed> $model Model definition array.
	 * @return int Created product ID or 0 on failure.
	 */
	private function create_variable_vehicle( array $model ): int {
		$slug = sanitize_title( (string) $model['slug'] );
		$name = sanitize_text_field( (string) $model['name'] );

		// Ensure taxonomy terms exist.
		$this->ensure_term( (string) $model['brand_label'], (string) $model['brand_slug'], Taxonomies::TAX_BRAND );

		// Ensure trim and exterior color global attribute terms exist.
		$trim_term_ids  = array();
		$trim_slugs     = array();
		$trim_prices    = array();

		foreach ( (array) $model['trims'] as $trim_label => $msrp ) {
			$trim_slug = sanitize_title( (string) $trim_label );
			$term_id   = $this->ensure_term( (string) $trim_label, $trim_slug, Attributes::ATTR_TRIM );
			if ( $term_id > 0 ) {
				$trim_term_ids[]           = $term_id;
				$trim_slugs[]              = $trim_slug;
				$trim_prices[ $trim_slug ] = round( (float) $msrp, 2 );
			}
		}

		$color_term_ids = array();
		$color_slugs    = array();

		foreach ( (array) $model['colors'] as $color_label => $hex ) {
			$color_slug = sanitize_title( (string) $color_label );
			$term_id    = $this->ensure_term( (string) $color_label, $color_slug, Attributes::ATTR_EXTERIOR_COLOR );
			if ( $term_id > 0 ) {
				$clean_hex = Attributes::sanitize_color_hex( (string) $hex );
				if ( '' !== $clean_hex ) {
					update_term_meta( $term_id, Attributes::META_COLOR_HEX, $clean_hex );
				}
				$color_term_ids[] = $term_id;
				$color_slugs[]    = $color_slug;
			}
		}

		if ( empty( $trim_term_ids ) || empty( $color_term_ids ) ) {
			return 0;
		}

		$attachment_id = $this->import_local_studio_image( (string) $model['image_file'], $name );

		$product = new \WC_Product_Variable();
		$product->set_name( $name );
		$product->set_slug( $slug );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_featured( ! empty( $model['featured'] ) );
		$product->set_sold_individually( true );
		$product->set_short_description( wp_kses_post( (string) $model['short_description'] ) );
		$product->set_description( wp_kses_post( (string) $model['description'] ) );

		if ( $attachment_id > 0 ) {
			$product->set_image_id( $attachment_id );
		}

		$trim_attr = new \WC_Product_Attribute();
		$trim_attr->set_id( function_exists( 'wc_attribute_taxonomy_id_by_name' ) ? (int) wc_attribute_taxonomy_id_by_name( 'trim' ) : 0 );
		$trim_attr->set_name( Attributes::ATTR_TRIM );
		$trim_attr->set_options( $trim_term_ids );
		$trim_attr->set_position( 0 );
		$trim_attr->set_visible( true );
		$trim_attr->set_variation( true );

		$color_attr = new \WC_Product_Attribute();
		$color_attr->set_id( function_exists( 'wc_attribute_taxonomy_id_by_name' ) ? (int) wc_attribute_taxonomy_id_by_name( 'exterior_color' ) : 0 );
		$color_attr->set_name( Attributes::ATTR_EXTERIOR_COLOR );
		$color_attr->set_options( $color_term_ids );
		$color_attr->set_position( 1 );
		$color_attr->set_visible( true );
		$color_attr->set_variation( true );

		$product->set_attributes( array( $trim_attr, $color_attr ) );
		$product->set_default_attributes(
			array(
				Attributes::ATTR_TRIM           => $trim_slugs[0],
				Attributes::ATTR_EXTERIOR_COLOR => $color_slugs[0],
			)
		);

		$product_id = (int) $product->save();
		if ( $product_id <= 0 ) {
			return 0;
		}

		// Assign custom vehicle taxonomies.
		wp_set_object_terms( $product_id, array( sanitize_title( (string) $model['category'] ) ), Taxonomies::TAX_CATEGORY );
		wp_set_object_terms( $product_id, array( sanitize_title( (string) $model['brand_slug'] ) ), Taxonomies::TAX_BRAND );
		wp_set_object_terms( $product_id, array( sanitize_title( (string) $model['fuel'] ) ), Taxonomies::TAX_FUEL );

		// Persist vehicle technical specifications and idempotency slug.
		foreach ( (array) $model['specs'] as $meta_key => $meta_value ) {
			$normalized = ( Vehicle_Meta::META_ZERO_TO_HUNDRED === (string) $meta_key )
				? Vehicle_Meta::sanitize_zero_to_hundred( $meta_value )
				: $meta_value;
			update_post_meta( $product_id, (string) $meta_key, $normalized );
		}

		$deposit_override = Vehicle_Meta::sanitize_deposit_amount( $model['deposit_override'] ?? '' );
		if ( '' !== $deposit_override ) {
			update_post_meta( $product_id, Vehicle_Meta::META_DEPOSIT_AMOUNT, $deposit_override );
		}

		update_post_meta( $product_id, self::META_SHOWCASE_SLUG, $slug );

		if ( ! empty( $model['demo'] ) ) { update_post_meta( $product_id, '_apex_demo_listing', 'yes' ); }
		// Create all (pa_trim x pa_exterior_color) virtual brand-new allocation variations.
		foreach ( $trim_slugs as $trim_slug ) {
			$msrp_formatted = sprintf( '%.2f', $trim_prices[ $trim_slug ] );

			foreach ( $color_slugs as $color_slug ) {
				$variation = new \WC_Product_Variation();
				$variation->set_parent_id( $product_id );
				$variation->set_status( 'publish' );
				$variation->set_attributes(
					array(
						Attributes::ATTR_TRIM           => $trim_slug,
						Attributes::ATTR_EXTERIOR_COLOR => $color_slug,
					)
				);
				$variation->set_regular_price( $msrp_formatted );
				$variation->set_virtual( true );
				$variation->set_manage_stock( true );
				$variation->set_stock_quantity( 3 );
				$variation->set_stock_status( 'instock' );
				$variation->set_sold_individually( true );
				$variation->save();
			}
		}

		\WC_Product_Variable::sync( $product_id );

		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $product_id );
		}

		return $product_id;
	}

	/**
	 * Ensure a taxonomy term exists and return its integer term ID.
	 *
	 * @param string $label    Human-readable term name.
	 * @param string $slug     Canonical slug.
	 * @param string $taxonomy Target taxonomy slug.
	 * @return int
	 */
	private function ensure_term( string $label, string $slug, string $taxonomy ): int {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return 0;
		}

		$existing = term_exists( $slug, $taxonomy );
		if ( is_array( $existing ) && isset( $existing['term_id'] ) ) {
			return absint( $existing['term_id'] );
		}
		if ( is_int( $existing ) || ( is_string( $existing ) && ctype_digit( $existing ) ) ) {
			return absint( $existing );
		}

		$inserted = wp_insert_term(
			sanitize_text_field( $label ),
			$taxonomy,
			array( 'slug' => sanitize_title( $slug ) )
		);

		if ( is_wp_error( $inserted ) || ! is_array( $inserted ) || ! isset( $inserted['term_id'] ) ) {
			return 0;
		}

		return absint( $inserted['term_id'] );
	}

	/**
	 * Idempotently import a bundled studio WebP image from assets/showcase/ into the Media Library.
	 *
	 * @param string $filename Canonical filename inside assets/showcase/.
	 * @param string $title    Vehicle display title for attachment title and alt text.
	 * @return int Attachment post ID or 0 if unavailable.
	 */
	private function import_local_studio_image( string $filename, string $title ): int {
		$safe_filename = sanitize_file_name( basename( $filename ) );
		if ( '' === $safe_filename ) {
			return 0;
		}

		// Reuse existing attachment on repeated runs to guarantee zero duplicate media items.
		$existing_ids = get_posts(
			array(
				'post_type'              => 'attachment',
				'post_status'            => 'inherit',
				'meta_key'               => self::META_SHOWCASE_ASSET,
				'meta_value'             => $safe_filename,
				'fields'                 => 'ids',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		if ( is_array( $existing_ids ) && ! empty( $existing_ids ) ) {
			$existing_id = absint( $existing_ids[0] );
			if ( $existing_id > 0 && wp_get_attachment_url( $existing_id ) ) {
				return $existing_id;
			}
		}

		$source_path = APEX_MOTORS_CORE_DIR . 'assets' . DIRECTORY_SEPARATOR . 'showcase' . DIRECTORY_SEPARATOR . $safe_filename;
		if ( ! is_readable( $source_path ) ) {
			return 0;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading bundled local plugin asset.
		$binary_contents = file_get_contents( $source_path );
		if ( ! is_string( $binary_contents ) || '' === $binary_contents ) {
			return 0;
		}

		$upload = wp_upload_bits( $safe_filename, null, $binary_contents );
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
			return 0;
		}

		$file_path = (string) $upload['file'];
		$filetype  = wp_check_filetype( basename( $file_path ) );
		$mime_type = ! empty( $filetype['type'] ) ? (string) $filetype['type'] : 'image/webp';

		$attachment_id = wp_insert_attachment(
			array(
				'guid'           => (string) ( $upload['url'] ?? '' ),
				'post_mime_type' => $mime_type,
				'post_title'     => sanitize_text_field( $title ),
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$file_path
		);

		if ( is_wp_error( $attachment_id ) || (int) $attachment_id <= 0 ) {
			return 0;
		}

		$attachment_id = (int) $attachment_id;

		if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$metadata = wp_generate_attachment_metadata( $attachment_id, $file_path );
		if ( is_array( $metadata ) ) {
			wp_update_attachment_metadata( $attachment_id, $metadata );
		}

		update_post_meta( $attachment_id, self::META_SHOWCASE_ASSET, $safe_filename );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );

		return $attachment_id;
	}
}
