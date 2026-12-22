<?php
/**
 * Global WooCommerce vehicle attributes (pa_trim, pa_exterior_color)
 * and exterior color swatch hex metadata (_apex_color_hex).
 *
 * @package ApexMotors\Catalog
 */

declare(strict_types=1);

namespace ApexMotors\Catalog;

defined( 'ABSPATH' ) || exit;

final class Attributes {

	public const ATTR_TRIM           = 'pa_trim';
	public const ATTR_EXTERIOR_COLOR = 'pa_exterior_color';
	public const META_COLOR_HEX      = '_apex_color_hex';

	private const NONCE_ACTION = 'apex_motors_core_save_color_hex';
	private const NONCE_NAME   = 'apex_color_hex_nonce';

	/**
	 * Register WordPress hooks for exterior color swatch metadata and admin columns.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_term_meta' ), 20 );
		add_action( self::ATTR_EXTERIOR_COLOR . '_add_form_fields', array( $this, 'render_add_color_hex_field' ) );
		add_action( self::ATTR_EXTERIOR_COLOR . '_edit_form_fields', array( $this, 'render_edit_color_hex_field' ) );
		add_action( 'created_' . self::ATTR_EXTERIOR_COLOR, array( $this, 'save_color_hex_meta' ) );
		add_action( 'edited_' . self::ATTR_EXTERIOR_COLOR, array( $this, 'save_color_hex_meta' ) );
		add_filter( 'manage_edit-' . self::ATTR_EXTERIOR_COLOR . '_columns', array( $this, 'add_color_swatch_column' ) );
		add_filter( 'manage_' . self::ATTR_EXTERIOR_COLOR . '_custom_column', array( $this, 'render_color_swatch_column' ), 10, 3 );
	}

	/**
	 * Register _apex_color_hex term meta on pa_exterior_color.
	 */
	public function register_term_meta(): void {
		if ( ! taxonomy_exists( self::ATTR_EXTERIOR_COLOR ) ) {
			return;
		}

		register_term_meta(
			self::ATTR_EXTERIOR_COLOR,
			self::META_COLOR_HEX,
			array(
				'type'              => 'string',
				'description'       => __( 'Factory paint swatch hex value (#RRGGBB).', 'apex-motors-core' ),
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => false,
				'sanitize_callback' => array( self::class, 'sanitize_color_hex' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'manage_woocommerce' );
				},
			)
		);
	}

	/**
	 * Idempotently ensure WooCommerce global attributes pa_trim and pa_exterior_color exist.
	 */
	public static function ensure_global_attributes(): void {
		if ( ! function_exists( 'wc_create_attribute' ) || ! function_exists( 'wc_attribute_taxonomy_id_by_name' ) ) {
			return;
		}

		$definitions = array(
			array(
				'slug'     => 'trim',
				'taxonomy' => self::ATTR_TRIM,
				'name'     => __( 'Trim / Version', 'apex-motors-core' ),
			),
			array(
				'slug'     => 'exterior_color',
				'taxonomy' => self::ATTR_EXTERIOR_COLOR,
				'name'     => __( 'Exterior Color', 'apex-motors-core' ),
			),
		);

		$created_any = false;

		foreach ( $definitions as $attribute ) {
			$existing_id = wc_attribute_taxonomy_id_by_name( $attribute['slug'] );

			if ( empty( $existing_id ) ) {
				$result = wc_create_attribute(
					array(
						'name'         => $attribute['name'],
						'slug'         => $attribute['slug'],
						'type'         => 'select',
						'order_by'     => 'menu_order',
						'has_archives' => false,
					)
				);

				if ( ! is_wp_error( $result ) ) {
					$created_any = true;
				}
			}

			// Ensure the pa_* taxonomy is registered in the current lifecycle for immediate term operations.
			if ( ! taxonomy_exists( $attribute['taxonomy'] ) ) {
				register_taxonomy(
					$attribute['taxonomy'],
					array( 'product' ),
					array(
						'hierarchical' => false,
						'show_ui'      => false,
						'query_var'    => true,
						'rewrite'      => false,
					)
				);
			}
		}

		if ( $created_any ) {
			delete_transient( 'wc_attribute_taxonomies' );
			if ( class_exists( 'WC_Cache_Helper' ) ) {
				\WC_Cache_Helper::invalidate_cache_group( 'woocommerce-attributes' );
			}
		}
	}

	/**
	 * Render the hex swatch input on the Add Exterior Color term screen.
	 */
	public function render_add_color_hex_field(): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<div class="form-field term-apex-color-hex-wrap">
			<label for="apex_color_hex"><?php esc_html_e( 'Color Swatch Hex (#RRGGBB)', 'apex-motors-core' ); ?></label>
			<input
				type="text"
				name="apex_color_hex"
				id="apex_color_hex"
				value=""
				maxlength="7"
				placeholder="#C8A45D"
				pattern="^#[0-9A-Fa-f]{6}$"
				class="regular-text"
			/>
			<p class="description">
				<?php esc_html_e( 'Optional 6-digit hex color code (e.g. #D40000 for Rosso Corsa) used for storefront paint swatches.', 'apex-motors-core' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render the hex swatch input on the Edit Exterior Color term screen.
	 *
	 * @param \WP_Term $term Term being edited.
	 */
	public function render_edit_color_hex_field( \WP_Term $term ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		$hex = self::get_color_hex( (int) $term->term_id );
		?>
		<tr class="form-field term-apex-color-hex-wrap">
			<th scope="row">
				<label for="apex_color_hex"><?php esc_html_e( 'Color Swatch Hex (#RRGGBB)', 'apex-motors-core' ); ?></label>
			</th>
			<td>
				<div style="display:flex;align-items:center;gap:10px;">
					<input
						type="text"
						name="apex_color_hex"
						id="apex_color_hex"
						value="<?php echo esc_attr( $hex ); ?>"
						maxlength="7"
						placeholder="#C8A45D"
						pattern="^#[0-9A-Fa-f]{6}$"
						class="regular-text"
					/>
					<?php if ( '' !== $hex ) : ?>
						<span
							aria-hidden="true"
							style="display:inline-block;width:28px;height:28px;border-radius:50%;border:1px solid #8c8f94;background-color:<?php echo esc_attr( $hex ); ?>;"
						></span>
					<?php endif; ?>
				</div>
				<p class="description">
					<?php esc_html_e( 'Optional 6-digit hex color code (e.g. #101116 for Nero Noctis) used for Dark Luxury color swatches.', 'apex-motors-core' ); ?>
				</p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Validate nonce, capability, and hex color value when saving an exterior color term.
	 *
	 * @param int $term_id Saved term ID.
	 */
	public function save_color_hex_meta( int $term_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_NAME ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! isset( $_POST['apex_color_hex'] ) ) {
			return;
		}

		$raw_hex = sanitize_text_field( wp_unslash( $_POST['apex_color_hex'] ) );
		$hex     = self::sanitize_color_hex( $raw_hex );

		if ( '' === $hex ) {
			delete_term_meta( $term_id, self::META_COLOR_HEX );
			return;
		}

		update_term_meta( $term_id, self::META_COLOR_HEX, $hex );
	}

	/**
	 * Add a Swatch preview column to the pa_exterior_color terms table.
	 *
	 * @param array<string, string> $columns Existing admin list columns.
	 * @return array<string, string>
	 */
	public function add_color_swatch_column( array $columns ): array {
		$updated = array();

		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'name' === $key ) {
				$updated['apex_swatch'] = __( 'Swatch', 'apex-motors-core' );
			}
		}

		return $updated;
	}

	/**
	 * Render the color swatch cell in WP Admin term table.
	 *
	 * @param mixed      $content     Default cell output.
	 * @param string     $column_name Current column name.
	 * @param int|string $term_id     Term ID.
	 * @return string
	 */
	public function render_color_swatch_column( mixed $content, string $column_name, int|string $term_id ): string {
		$fallback = is_string( $content ) ? $content : '';
		if ( 'apex_swatch' !== $column_name ) {
			return $fallback;
		}

		$hex = self::get_color_hex( (int) $term_id );

		if ( '' === $hex ) {
			return '<span class="description">&mdash;</span>';
		}

		return sprintf(
			'<span style="display:inline-flex;align-items:center;gap:6px;"><span aria-hidden="true" style="display:inline-block;width:16px;height:16px;border-radius:50%%;border:1px solid #8c8f94;background-color:%1$s;"></span><code>%2$s</code></span>',
			esc_attr( $hex ),
			esc_html( $hex )
		);
	}

	/**
	 * Sanitize a hex color string strictly to uppercase #RRGGBB or empty string.
	 *
	 * Uses a strict regex instead of Customizer-only sanitize_hex_color() so it
	 * executes safely in REST API, admin-post, frontend, and WP-CLI contexts.
	 *
	 * @param mixed $value Raw hex input.
	 * @return string
	 */
	public static function sanitize_color_hex( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$trimmed = trim( $value );
		if ( '' === $trimmed ) {
			return '';
		}

		if ( '#' !== $trimmed[0] ) {
			$trimmed = '#' . $trimmed;
		}

		if ( ! preg_match( '/^#[0-9A-Fa-f]{6}$/', $trimmed ) ) {
			return '';
		}

		return strtoupper( $trimmed );
	}

	/**
	 * Retrieve the sanitized hex color swatch for an exterior color term.
	 *
	 * @param int $term_id Exterior color term ID.
	 * @return string
	 */
	public static function get_color_hex( int $term_id ): string {
		$stored = get_term_meta( $term_id, self::META_COLOR_HEX, true );

		return self::sanitize_color_hex( is_string( $stored ) ? $stored : '' );
	}
}
