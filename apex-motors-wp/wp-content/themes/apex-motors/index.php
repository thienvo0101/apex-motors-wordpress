<?php
/**
 * Standard Fallback Template.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<div class="apex-container apex-section">
		<?php if ( have_posts() ) : ?>
			<?php
			while ( have_posts() ) :
				the_post();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
					<header class="apex-page-header">
						<h1><?php the_title(); ?></h1>
					</header>
					<div class="apex-section">
						<?php the_content(); ?>
					</div>
				</article>
				<?php
			endwhile;
			?>
		<?php else : ?>
			<div class="apex-empty-state">
				<span class="apex-eyebrow"><?php esc_html_e( 'Showroom Archive', 'apex-motors' ); ?></span>
				<h2><?php esc_html_e( 'No Content Available', 'apex-motors' ); ?></h2>
				<p><?php esc_html_e( 'Explore our curated collection of brand-new Supercars and Superbikes in the Showroom.', 'apex-motors' ); ?></p>
				<a class="apex-btn apex-btn--primary" href="<?php echo esc_url( apex_motors_get_showroom_url() ); ?>">
					<?php esc_html_e( 'Explore Showroom', 'apex-motors' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
