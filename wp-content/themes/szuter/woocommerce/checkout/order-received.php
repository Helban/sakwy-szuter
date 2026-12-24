<?php
/**
 * Title of the thank-you page. WooCommerce prints it as a paragraph and the page has no heading.
 *
 * @package SakwySzuter
 * @version 8.8.0
 *
 * @var WC_Order|false $order Order.
 */

defined( 'ABSPATH' ) || exit;

$szuter_message = __( 'Tego zamówienia już nie ma. Zamówienia pokazowe kasujemy po dobie.', 'szuter' );

if ( $order instanceof WC_Order ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own filter, kept for plugins that use it.
	$szuter_message = apply_filters( 'woocommerce_thankyou_order_received_text', __( 'Dziękujemy. Mamy Twoje zamówienie.', 'szuter' ), $order );
}
?>
<h1 class="woocommerce-thankyou-order-received"><?php echo wp_kses_post( $szuter_message ); ?></h1>
