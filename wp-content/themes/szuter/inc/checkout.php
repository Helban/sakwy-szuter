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

add_action(
	'woocommerce_before_thankyou',
	static function ( int $order_id ): void {
		if ( wc_get_order( $order_id )->has_status( 'failed' ) ) {
			printf( '<h1 class="woocommerce-thankyou-order-received">%s</h1>', esc_html__( 'Płatność się nie udała', 'szuter' ) );
		}
	}
);

// WooCommerce puts a hard space before the way of delivery. Here that goes to the next line, so the
// space would only push the price out of its column.
add_filter(
	'woocommerce_order_shipping_to_display_shipped_via',
	static fn ( string $method ): string => str_replace( '&nbsp;', '', $method )
);
