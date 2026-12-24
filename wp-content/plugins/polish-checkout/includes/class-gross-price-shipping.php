<?php
/**
 * What both deliveries have in common.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

use WC_Shipping_Method;
use WC_Tax;

/**
 * Flat price, free from an amount. The owner types the price the customer pays: WooCommerce's own
 * flat rate wants a price without VAT, so 13,99 typed there shows up as 17,21 in the checkout.
 */
abstract class Gross_Price_Shipping extends WC_Shipping_Method {

	/**
	 * Fills in the settings. A child class sets its identifier and names first.
	 *
	 * @param int $instance_id Identifier of the method inside a shipping zone.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );

		$this->supports             = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title'     => array(
				'title'   => __( 'Nazwa w kasie', 'polish-checkout' ),
				'type'    => 'text',
				'default' => $this->method_title,
			),
			'cost'      => array(
				'title'       => __( 'Cena (zł)', 'polish-checkout' ),
				'type'        => 'price',
				'default'     => '',
				'description' => __( 'Z VAT, tyle zapłaci klient.', 'polish-checkout' ),
			),
			'free_from' => array(
				'title'       => __( 'Za darmo od (zł)', 'polish-checkout' ),
				'type'        => 'price',
				'default'     => '',
				'description' => __( 'Puste pole: dostawa zawsze płatna.', 'polish-checkout' ),
			),
		);

		$this->title = $this->get_option( 'title' );

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Adds the price to the cart.
	 *
	 * @param array<string, mixed> $package Products going to one address.
	 */
	public function calculate_shipping( $package = array() ): void {
		$free_from  = (float) wc_format_decimal( $this->get_option( 'free_from' ) );
		$cart_total = $package['contents_cost'] + array_sum( array_column( $package['contents'], 'line_tax' ) );
		$is_free    = $free_from > 0 && round( $cart_total, 2 ) >= $free_from;

		$this->add_rate(
			array(
				'id'      => $this->get_rate_id(),
				'label'   => $this->title,
				'cost'    => $is_free ? 0 : self::without_tax( (float) wc_format_decimal( $this->get_option( 'cost' ) ) ),
				'package' => $package,
			)
		);
	}

	/**
	 * Price WooCommerce will turn back into the typed one when it adds VAT.
	 *
	 * @param float $price Price with VAT.
	 */
	private static function without_tax( float $price ): float {
		return wc_tax_enabled()
			? $price - array_sum( WC_Tax::calc_inclusive_tax( $price, WC_Tax::get_shipping_tax_rates() ) )
			: $price;
	}
}
