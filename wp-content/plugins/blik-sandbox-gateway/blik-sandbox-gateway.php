<?php
/**
 * Plugin Name:       BLIK w trybie testowym
 * Description:       Płatność BLIK przez piaskownicę Stripe. Działa wyłącznie z kluczem testowym, prawdziwego nie przyjmie.
 * Version:           0.1.0
 * Requires at least: 7.1
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            Adam Kramarczyk
 * Author URI:        https://helban.dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       blik-sandbox-gateway
 * Update URI:        false
 *
 * @package BlikSandbox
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
			( new BlikSandbox\Plugin( __FILE__ ) )->register();
		}
	}
);
