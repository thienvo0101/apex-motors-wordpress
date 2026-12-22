<?php
/**
 * Persistent Sticky Bottom Compare Dock (Up to 3 Vehicles).
 *
 * Managed dynamically by compare.js using localStorage (apex_compare_ids).
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;
?>

<aside
	id="apex-compare-dock"
	class="apex-compare-dock"
	aria-label="<?php esc_attr_e( 'Vehicle Comparison Tray', 'apex-motors' ); ?>"
	hidden
>
	<div class="apex-container apex-compare-dock__inner">
		<div class="apex-compare-dock__slots" data-apex-compare-slots></div>

		<div class="apex-compare-dock__actions">
			<button type="button" class="apex-btn apex-btn--ghost apex-btn--sm" data-apex-compare-clear>
				<?php esc_html_e( 'Clear', 'apex-motors' ); ?>
			</button>
			<a
				href="<?php echo esc_url( apex_motors_get_compare_url() ); ?>"
				class="apex-btn apex-btn--gold apex-btn--sm"
				data-apex-compare-go
			>
				<?php esc_html_e( 'Compare Now', 'apex-motors' ); ?>
			</a>
		</div>
	</div>
</aside>
