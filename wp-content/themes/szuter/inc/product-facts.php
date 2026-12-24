<?php
/**
 * Table with the facts about a product.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Draws the table. WooCommerce's own block also prints attributes the owner marked as hidden,
 * such as the range of capacity that only the filters need.
 */
function szuter_render_product_facts(): string {
	$product = wc_get_product( get_the_ID() );

	if ( ! $product instanceof WC_Product ) {
		return '';
	}

	ob_start();
	wc_display_product_attributes( $product );

	return (string) ob_get_clean();
}

add_action(
	'init',
	static function (): void {
		register_block_type(
			'szuter/product-facts',
			array(
				'api_version'     => 3,
				'title'           => __( 'Wymiary i materiał', 'szuter' ),
				'category'        => 'woocommerce',
				'render_callback' => 'szuter_render_product_facts',
			)
		);
	}
);
