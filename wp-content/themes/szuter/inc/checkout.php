<?php
/**
 * Markup around the order form.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

// One box around the heading, the products and the payment, so it can stand beside the form.
add_action(
	'woocommerce_checkout_before_order_review_heading',
	static function (): void {
		echo '<div class="order-summary">';
	},
	PHP_INT_MAX
);

add_action(
	'woocommerce_checkout_after_order_review',
	static function (): void {
		echo '</div>';
	},
	0
);
