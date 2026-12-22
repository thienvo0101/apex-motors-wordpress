<?php
/**
 * Generic Page Template (Cart, Checkout, My Account shortcodes & policy pages).
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="apex-main" tabindex="-1">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<header class="apex-page-header">
			<div class="apex-container">
				<nav class="apex-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'apex-motors' ); ?>">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'apex-motors' ); ?></a>
					<span aria-hidden="true">/</span>
					<span aria-current="page"><?php the_title(); ?></span>
				</nav>
				<h1 class="apex-section__title"><?php the_title(); ?></h1>
			</div>
		</header>

		<div class="apex-container apex-section">
			<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
				<?php the_content(); ?>
			</article>
		</div>
		<?php
	endwhile;
	?>
</main>

<?php
get_footer();
