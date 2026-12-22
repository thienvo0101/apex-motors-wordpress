<?php
/**
 * Dark Luxury 404 Recovery Template.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<section class="apex-container apex-404">
		<div>
			<div class="apex-404__code" aria-hidden="true">404</div>
			<span class="apex-eyebrow"><?php esc_html_e( 'Allocation Not Found', 'apex-motors' ); ?></span>
			<h1><?php esc_html_e( 'This Route Leads Off Track', 'apex-motors' ); ?></h1>
			<p style="max-width: 48ch; margin-inline: auto;">
				<?php esc_html_e( 'The requested vehicle configuration or showroom page is unavailable. Return to the main collection to explore our latest brand-new Supercars and Superbikes.', 'apex-motors' ); ?>
			</p>
			<div class="apex-404__actions">
				<a class="apex-btn apex-btn--primary" href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>">
					<?php esc_html_e( 'Explore Showroom', 'apex-motors' ); ?>
				</a>
				<a class="apex-btn apex-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<?php esc_html_e( 'Return Home', 'apex-motors' ); ?>
				</a>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
