<?php
/**
 * Shipping method: delivery to a parcel locker.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

/**
 * The customer chooses the locker in the order form.
 */
final class Locker_Shipping extends Gross_Price_Shipping {

	public const ID = 'parcel_locker';

	/**
	 * Describes the method to the dashboard.
	 *
	 * @param int $instance_id Identifier of the method inside a shipping zone.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = self::ID;
		$this->method_title       = __( 'Paczkomat', 'polish-checkout' );
		$this->method_description = __( 'Klient wybiera paczkomat w kasie i nie podaje adresu domowego.', 'polish-checkout' );

		parent::__construct( $instance_id );
	}

	/**
	 * Whether the customer sends the parcel to a locker.
	 *
	 * @param mixed $rate_ids Chosen rates, "parcel_locker:3". WooCommerce puts null or an empty string here when there are none.
	 */
	public static function is_among( mixed $rate_ids ): bool {
		foreach ( is_array( $rate_ids ) ? $rate_ids : array() as $rate_id ) {
			if ( is_string( $rate_id ) && self::ID === strtok( $rate_id, ':' ) ) {
				return true;
			}
		}

		return false;
	}
}
