<?php
/**
 * PHPUnit bootstrap: loads WooCommerce and the three plugins into the WordPress test suite.
 *
 * @package SakwySzuter
 */

$szuter_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( false === $szuter_tests_dir || '' === $szuter_tests_dir ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- WordPress is not loaded yet.
	fwrite( STDERR, "WP_TESTS_DIR is not set. Run the suite with `composer test`, which runs it inside wp-env.\n" );
	exit( 1 );
}

require_once dirname( __DIR__ ) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
require_once $szuter_tests_dir . '/includes/functions.php';

define( 'BLIK_SANDBOX_STRIPE_KEY', 'sk_test_made_up_for_tests' );

tests_add_filter(
	'muplugins_loaded',
	static function (): void {
		foreach ( array( 'woocommerce', 'polish-checkout', 'blik-sandbox-gateway', 'demo-shop-guard' ) as $plugin ) {
			require_once WP_PLUGIN_DIR . "/$plugin/$plugin.php";
		}
	}
);

tests_add_filter(
	'setup_theme',
	static function (): void {
		update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
		WC_Install::install();

		// WooCommerce adds roles during install; rebuild them so capability checks see them.
		$GLOBALS['wp_roles'] = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Same reset WooCommerce's own test bootstrap does.
		wp_roles();
	}
);

require_once $szuter_tests_dir . '/includes/bootstrap.php';
require_once __DIR__ . '/integration/class-shop-test-case.php';
