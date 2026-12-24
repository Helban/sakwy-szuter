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
require_once __DIR__ . '/inc/navigation.php';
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
		// The excerpt of a page is its description for search engines.
		add_post_type_support( 'page', 'excerpt' );
		add_editor_style( array( 'style.css', 'assets/css/header-footer.css', 'assets/css/pages.css' ) );
	}
);

// A bag sent with a form ends in the cart under its own address, so refreshing the page does not
// add it again. Links such as /kasa/?add-to-cart=12 still lead where they say.
add_filter(
	'woocommerce_add_to_cart_redirect',
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Only compared.
	static fn ( $address ) => 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ? wc_get_cart_url() : $address
);

// WooCommerce's Polish sentence is masculine ("został dodany") and links to the cart from the cart.
add_filter(
	'wc_add_to_cart_message_html',
	static function ( string $message, array $products ): string {
		$names = array_map( static fn ( int $product_id ): string => esc_html( get_the_title( $product_id ) ), array_keys( $products ) );

		/* translators: %s: product names. */
		return sprintf( __( 'Dodano do koszyka: %s.', 'szuter' ), implode( ', ', $names ) );
	},
	10,
	2
);

// A search with one hit jumps to the product. After a filter that leaves one bag, the list would
// load that page into itself and end up empty.
add_filter( 'woocommerce_redirect_single_search_result', '__return_false' );
