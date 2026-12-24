<?php
/**
 * Delivery in the summary of the cart and of the order form.
 *
 * @package PolishCheckout
 *
 * @var array<string, WC_Shipping_Rate> $available_methods Deliveries.
 * @var string                          $chosen_method     Identifier of the chosen one.
 */

defined( 'ABSPATH' ) || exit;

$polish_checkout_rate = $available_methods[ $chosen_method ] ?? null;
?>
<tr class="woocommerce-shipping-totals shipping">
	<th><?php esc_html_e( 'Dostawa', 'polish-checkout' ); ?></th>
	<td>
		<?php if ( $polish_checkout_rate instanceof WC_Shipping_Rate ) : ?>
			<?php echo wp_kses_post( PolishCheckout\Delivery_Section::price( $polish_checkout_rate ) ); ?>
			<small><?php echo esc_html( $polish_checkout_rate->get_label() ); ?></small>
		<?php else : ?>
			<?php esc_html_e( 'wybierzesz w kasie', 'polish-checkout' ); ?>
		<?php endif; ?>
	</td>
</tr>
