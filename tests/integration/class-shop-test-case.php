<?php
/**
 * Base of the tests that need a shop with a product.
 *
 * @package SklepWooCommerce
 */

/**
 * Builds orders and form values.
 */
abstract class Shop_Test_Case extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();

		update_option( 'woocommerce_currency', 'PLN' );
		$_POST                  = array();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.5';
		wc_clear_notices();
	}

	/**
	 * Order for two pieces of a product with ten in stock.
	 *
	 * @param array<string, mixed> $props Order properties to set.
	 */
	protected function create_order( array $props = array() ): WC_Order {
		$product = new WC_Product_Simple();
		$product->set_props(
			array(
				'name'           => 'Torba testowa',
				'regular_price'  => '100',
				'manage_stock'   => true,
				'stock_quantity' => 10,
			)
		);
		$product->save();

		$order = new WC_Order();
		$order->add_product( $product, 2 );
		$order->set_props( $props + array( 'billing_email' => 'jan@example.com' ) );
		$order->calculate_totals();
		$order->save();

		return $order;
	}

	/**
	 * Runs the checks WooCommerce runs on a sent order form.
	 *
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 * @param WP_Error             $errors     Mistakes found so far.
	 */
	protected function validate( array $order_form, WP_Error $errors = new WP_Error() ): WP_Error {
		do_action( 'woocommerce_after_checkout_validation', $order_form, $errors );

		return $errors;
	}
}
