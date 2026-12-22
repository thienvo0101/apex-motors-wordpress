<?php
/**
 * Vehicle Category Taxonomy Archive (/vehicle-type/{supercar|superbike}/).
 *
 * Delegates directly to the shared Showroom Archive template pre-scoped to the active term.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

locate_template( 'woocommerce/archive-product.php', true );
