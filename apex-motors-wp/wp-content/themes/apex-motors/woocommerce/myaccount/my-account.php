<?php
/**
 * Dark Luxury My Account shell template override.
 *
 * @package ApexMotorsTheme
 * @version 3.5.0
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$display_name = ( $current_user instanceof \WP_User && '' !== $current_user->display_name )
	? $current_user->display_name
	: __( 'Collector', 'apex-motors' );
?>
<div class="apex-container">
	<header class="apex-section__header" style="padding-top: var(--apex-space-8); margin-bottom: var(--apex-space-4);">
		<span class="apex-eyebrow"><?php esc_html_e( 'Private Client Portal', 'apex-motors' ); ?></span>
		<h1 class="apex-section__title">
			<?php
			printf(
				/* translators: %s: client display name */
				esc_html__( 'Welcome, %s', 'apex-motors' ),
				esc_html( $display_name )
			);
			?>
		</h1>
	</header>

	<div class="apex-account-layout">
		<?php do_action( 'woocommerce_account_navigation' ); ?>

		<div class="woocommerce-MyAccount-content apex-account-content">
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
</div>
