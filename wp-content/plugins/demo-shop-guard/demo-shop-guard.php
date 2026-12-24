<?php
/**
 * Plugin Name:       Zabezpieczenia sklepu pokazowego
 * Description:       Ogranicza liczbę zamówień, zatrzymuje całą pocztę, kasuje dane po dobie i mówi na każdej stronie, że to pokaz.
 * Version:           0.1.0
 * Requires at least: 7.1
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Adam Kramarczyk
 * Author URI:        https://helban.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       demo-shop-guard
 * Update URI:        false
 *
 * @package DemoShop
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/autoload.php';

add_action(
	'before_woocommerce_init',
	static function (): void {
		Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
	}
);

// Plugins load in alphabetical order, some of them before WooCommerce.
add_action(
	'plugins_loaded',
	static function (): void {
		if ( class_exists( 'WooCommerce' ) ) {
			( new DemoShop\Plugin( __FILE__ ) )->register();
		}
	}
);
