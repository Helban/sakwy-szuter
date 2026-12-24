<?php
/**
 * Shipping method: delivery by courier.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

/**
 * Delivery to the address from the order form.
 */
final class Courier_Shipping extends Gross_Price_Shipping {

	public const ID = 'home_courier';

	/**
	 * Describes the method to the dashboard.
	 *
	 * @param int $instance_id Identifier of the method inside a shipping zone.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = self::ID;
		$this->method_title       = __( 'Kurier', 'polish-checkout' );
		$this->method_description = __( 'Dostawa pod adres z zamówienia.', 'polish-checkout' );

		parent::__construct( $instance_id );
	}
}
