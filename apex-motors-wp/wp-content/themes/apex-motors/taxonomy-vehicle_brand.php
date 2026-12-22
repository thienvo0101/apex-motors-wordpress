<?php
/**
 * Vehicle Brand Taxonomy Archive (/brand/{slug}/).
 *
 * Delegates directly to the shared Showroom Archive template pre-scoped to the active brand.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

locate_template( 'woocommerce/archive-product.php', true );
