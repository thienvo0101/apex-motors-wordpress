<?php
/**
 * Vehicle Fuel Taxonomy Archive (/fuel-type/{petrol|hybrid|electric}/).
 *
 * Delegates directly to the shared Showroom Archive template pre-scoped to the active fuel type.
 *
 * @package ApexMotorsTheme
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

locate_template( 'woocommerce/archive-product.php', true );
