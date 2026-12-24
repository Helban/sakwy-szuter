<?php
/**
 * Theme setup: presentation only. Delivery, payment and the limits of the demo live in plugins.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/assets.php';
require_once __DIR__ . '/inc/blocks.php';
require_once __DIR__ . '/inc/checkout.php';
require_once __DIR__ . '/inc/descriptions.php';
require_once __DIR__ . '/inc/photos.php';

add_filter( 'should_load_remote_block_patterns', '__return_false' );

// Customers have no accounts here, so the icon WooCommerce adds to the header leads nowhere.
add_filter(
	'hooked_block_types',
	static fn ( array $blocks ): array => array_diff( $blocks, array( 'woocommerce/customer-account' ) ),
	PHP_INT_MAX
);

add_action(
	'after_setup_theme',
	static function (): void {
		remove_theme_support( 'core-block-patterns' );
		add_theme_support( 'woocommerce' );
		add_editor_style( 'style.css' );
	}
);

// "Do koszyka" on the front page has to end in the cart, not on the page it was sent to.
add_filter( 'woocommerce_add_to_cart_redirect', static fn ( $address ) => is_admin() ? $address : wc_get_cart_url() );
