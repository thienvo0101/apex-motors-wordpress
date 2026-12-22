<?php
/**
 * Global Obsidian Header, Skip Link, Primary Showroom Navigation & Mobile Drawer.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$apex_showroom_url  = apex_motors_get_showroom_url();
$apex_compare_url   = apex_motors_get_compare_url();
$apex_vip_url       = apex_motors_get_vip_url();
$apex_account_url   = apex_motors_get_account_url();
$apex_wishlist_url  = apex_motors_get_account_url( 'wishlist' );
$apex_cart_url      = apex_motors_get_cart_url();
$apex_cart_count    = apex_motors_get_cart_count();
$apex_wishlist_cnt  = count( apex_motors_get_wishlist_ids() );

$apex_supercar_link = taxonomy_exists( 'vehicle_category' ) ? get_term_link( 'supercar', 'vehicle_category' ) : '';
if ( is_wp_error( $apex_supercar_link ) || '' === $apex_supercar_link ) {
	$apex_supercar_link = add_query_arg( 'category', 'supercar', $apex_showroom_url );
}

$apex_superbike_link = taxonomy_exists( 'vehicle_category' ) ? get_term_link( 'superbike', 'vehicle_category' ) : '';
if ( is_wp_error( $apex_superbike_link ) || '' === $apex_superbike_link ) {
	$apex_superbike_link = add_query_arg( 'category', 'superbike', $apex_showroom_url );
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="apex-skip-link" href="#main-content"><?php esc_html_e( 'Skip to main content', 'apex-motors' ); ?></a>

<header class="apex-header" data-apex-header role="banner">
	<div class="apex-container apex-header__inner">
		<a class="apex-header__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Apex Motors — Return to Home', 'apex-motors' ); ?>">
			<?php echo apex_motors_icon( 'crest' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Apex Motors', 'apex-motors' ); ?></span>
		</a>

		<nav class="apex-header__nav" aria-label="<?php esc_attr_e( 'Primary Showroom Navigation', 'apex-motors' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'apex-header__menu',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			} else {
				?>
				<ul class="apex-header__menu">
					<li><a href="<?php echo esc_url( $apex_showroom_url ); ?>"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_supercar_link ); ?>"><?php esc_html_e( 'Supercars', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_superbike_link ); ?>"><?php esc_html_e( 'Superbikes', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_compare_url ); ?>"><?php esc_html_e( 'Compare', 'apex-motors' ); ?></a></li>
					<li><a href="<?php echo esc_url( $apex_vip_url ); ?>"><?php esc_html_e( 'VIP Concierge', 'apex-motors' ); ?></a></li>
				</ul>
				<?php
			}
			?>
		</nav>

		<div class="apex-header__utils">
            <div class="apex-lang" role="group" aria-label="<?php echo apex_vi_active() ? 'Ngôn ngữ' : 'Language'; ?>">
                <button type="button" lang="en" data-lang="en" aria-label="Switch to English" title="English" aria-pressed="<?php echo apex_vi_active() ? 'false' : 'true'; ?>">EN</button>
                <button type="button" lang="vi" data-lang="vi" aria-label="Chuyển sang tiếng Việt" title="Tiếng Việt" aria-pressed="<?php echo apex_vi_active() ? 'true' : 'false'; ?>">VI</button>
            </div>
			<a class="apex-header__icon-btn" href="<?php echo esc_url( $apex_compare_url ); ?>" aria-label="<?php esc_attr_e( 'Compare Vehicles', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'compare' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="apex-header__badge apex-num" data-apex-compare-count="0" hidden>0</span>
			</a>

			<a class="apex-header__icon-btn" href="<?php echo esc_url( $apex_wishlist_url ); ?>" aria-label="<?php esc_attr_e( 'Saved Wishlist', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="apex-header__badge apex-num" data-apex-wishlist-count="<?php echo esc_attr( (string) $apex_wishlist_cnt ); ?>"<?php echo $apex_wishlist_cnt <= 0 ? ' hidden' : ''; ?>>
					<?php echo esc_html( (string) $apex_wishlist_cnt ); ?>
				</span>
			</a>

			<a class="apex-header__icon-btn" href="<?php echo esc_url( $apex_account_url ); ?>" aria-label="<?php esc_attr_e( 'My Account', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>

			<a class="apex-header__icon-btn" href="<?php echo esc_url( $apex_cart_url ); ?>" aria-label="<?php esc_attr_e( 'Reservation Bag', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'bag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="apex-header__badge apex-num" data-apex-cart-count="<?php echo esc_attr( (string) $apex_cart_count ); ?>"<?php echo $apex_cart_count <= 0 ? ' hidden' : ''; ?>>
					<?php echo esc_html( (string) $apex_cart_count ); ?>
				</span>
			</a>

			<button
				type="button"
				class="apex-btn apex-btn--outline apex-btn--sm apex-header__vip-btn"
				data-apex-vip-trigger
				data-product-id="0"
				data-product-title=""
				data-variation-id="0"
			>
				<?php esc_html_e( 'Book Viewing', 'apex-motors' ); ?>
			</button>

			<button
				type="button"
				class="apex-header__icon-btn apex-header__menu-toggle"
				data-apex-nav-toggle
				aria-controls="apex-mobile-nav"
				aria-expanded="false"
				aria-label="<?php esc_attr_e( 'Open Navigation Menu', 'apex-motors' ); ?>"
			>
				<?php echo apex_motors_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>
</header>

<div id="apex-mobile-nav" class="apex-drawer" role="dialog" aria-modal="true" aria-labelledby="apex-mobile-nav-title" hidden>
	<div class="apex-drawer__backdrop" data-apex-modal-close></div>
	<div class="apex-drawer__panel">
		<div class="apex-drawer__header">
			<div>
				<span class="apex-eyebrow"><?php esc_html_e( 'Showroom Directory', 'apex-motors' ); ?></span>
				<h2 id="apex-mobile-nav-title" class="apex-section__title"><?php esc_html_e( 'Apex Motors', 'apex-motors' ); ?></h2>
			</div>
			<button type="button" class="apex-drawer__close" data-apex-modal-close aria-label="<?php esc_attr_e( 'Close Navigation Menu', 'apex-motors' ); ?>">
				<?php echo apex_motors_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>

		<nav aria-label="<?php esc_attr_e( 'Mobile Showroom Navigation', 'apex-motors' ); ?>">
			<ul class="apex-mobile-nav__links">
				<li><a href="<?php echo esc_url( $apex_showroom_url ); ?>"><?php esc_html_e( 'Showroom', 'apex-motors' ); ?></a></li>
				<li><a href="<?php echo esc_url( $apex_supercar_link ); ?>"><?php esc_html_e( 'Supercars', 'apex-motors' ); ?></a></li>
				<li><a href="<?php echo esc_url( $apex_superbike_link ); ?>"><?php esc_html_e( 'Superbikes', 'apex-motors' ); ?></a></li>
				<li><a href="<?php echo esc_url( $apex_compare_url ); ?>"><?php esc_html_e( 'Compare Vehicles', 'apex-motors' ); ?></a></li>
				<li><a href="<?php echo esc_url( $apex_vip_url ); ?>"><?php esc_html_e( 'VIP Concierge', 'apex-motors' ); ?></a></li>
				<li><a href="<?php echo esc_url( $apex_account_url ); ?>"><?php esc_html_e( 'My Account', 'apex-motors' ); ?></a></li>
			</ul>
		</nav>

		<div style="margin-top: var(--apex-space-6);">
			<button
				type="button"
				class="apex-btn apex-btn--primary apex-btn--full"
				data-apex-vip-trigger
				data-product-id="0"
				data-product-title=""
				data-variation-id="0"
			>
				<?php esc_html_e( 'Book Private Viewing', 'apex-motors' ); ?>
			</button>
		</div>
	</div>
</div>
