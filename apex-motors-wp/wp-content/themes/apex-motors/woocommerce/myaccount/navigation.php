<?php
/**
 * Dark Luxury My Account vertical navigation sidebar override.
 *
 * @package ApexMotorsTheme
 * @version 9.3.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation apex-account-nav" aria-label="<?php esc_attr_e( 'Client Account Navigation', 'apex-motors' ); ?>">
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
			<?php
			$is_current = function_exists( 'wc_is_current_account_menu_item' ) && wc_is_current_account_menu_item( $endpoint );
			?>
			<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
				<a
					href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>"
					<?php echo $is_current ? 'aria-current="page"' : ''; ?>
				>
					<span><?php echo esc_html( $label ); ?></span>
					<?php
					if ( function_exists( 'apex_motors_icon' ) ) {
						echo wp_kses(
							apex_motors_icon( 'chevron-right' ),
							array(
								'svg' => array( 'class' => true, 'width' => true, 'height' => true, 'aria-hidden' => true, 'focusable' => true ),
								'use' => array( 'href' => true ),
							)
						);
					}
					?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php
do_action( 'woocommerce_after_account_navigation' );
