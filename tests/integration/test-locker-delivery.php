<?php
/**
 * Delivery to a parcel locker.
 *
 * @package SakwySzuter
 */

use PolishCheckout\Order_Point;

/**
 * The form asks for a locker, and the order remembers it.
 */
final class Test_Locker_Delivery extends Shop_Test_Case {

	private const TO_LOCKER  = array( 'shipping_method' => array( 'parcel_locker:3' ) );
	private const BY_COURIER = array( 'shipping_method' => array( 'home_courier:4' ) );

	public function test_order_to_locker_needs_a_chosen_locker(): void {
		$this->assertContains( 'parcel_locker_required', $this->validate( self::TO_LOCKER )->get_error_codes() );
	}

	public function test_locker_that_does_not_exist_is_refused(): void {
		$_POST['parcel_locker_point'] = 'WAW94A';

		$this->assertContains( 'parcel_locker_required', $this->validate( self::TO_LOCKER )->get_error_codes() );
	}

	public function test_chosen_locker_is_accepted(): void {
		$_POST['parcel_locker_point'] = 'DEMO-LOD01';

		$this->assertFalse( $this->validate( self::TO_LOCKER )->has_errors() );
	}

	public function test_delivery_woocommerce_would_replace_is_refused(): void {
		// Without a delivery to choose from, the cart says it needs none.
		$zone = new WC_Shipping_Zone();
		$zone->save();
		$zone->add_shipping_method( 'parcel_locker' );
		$this->remember_delivery( self::TO_LOCKER['shipping_method'] );
		$errors = new WP_Error();

		do_action( 'woocommerce_after_checkout_validation', array( 'shipping_method' => array( 'x' ) ), $errors );

		$this->assertContains( 'delivery_not_available', $errors->get_error_codes() );
	}

	public function test_form_without_a_delivery_does_not_crash(): void {
		$order_form = array( 'shipping_method' => '' );

		$this->assertSame( $order_form, apply_filters( 'woocommerce_checkout_posted_data', $order_form ) );
	}

	/**
	 * Checks from which amount the delivery is free. The cart holds 100 zł without VAT, 123 with it.
	 *
	 * @dataProvider thresholds
	 *
	 * @param string $free_from Amount set by the owner.
	 * @param bool   $is_free   Whether the customer pays nothing.
	 */
	public function test_delivery_is_free_from_an_amount_with_vat( string $free_from, bool $is_free ): void {
		update_option(
			'woocommerce_home_courier_7_settings',
			array(
				'cost'      => '13.99',
				'free_from' => $free_from,
			)
		);

		$rate = current(
			( new PolishCheckout\Courier_Shipping( 7 ) )->get_rates_for_package(
				array(
					'contents_cost' => 100,
					'contents'      => array(
						array(
							'data'     => new WC_Product_Simple(),
							'quantity' => 1,
							'line_tax' => 23,
						),
					),
				)
			)
		);

		$this->assertSame( $is_free, 0.0 === (float) $rate->get_cost() );
	}

	/**
	 * Thresholds around the value of the cart.
	 *
	 * @return array<string, array{string, bool}>
	 */
	public static function thresholds(): array {
		return array(
			'reached with VAT only' => array( '123', true ),
			'one grosz short'       => array( '123.01', false ),
			'not set'               => array( '', false ),
		);
	}

	public function test_courier_needs_no_locker(): void {
		$this->assertFalse( $this->validate( self::BY_COURIER )->has_errors() );
	}

	public function test_order_remembers_the_locker(): void {
		$_POST['parcel_locker_point'] = 'DEMO-LOD01';
		$order                        = $this->create_order();

		do_action( 'woocommerce_checkout_create_order', $order, self::TO_LOCKER );

		$this->assertSame( 'DEMO-LOD01, ul. Przykładowa 120, 90-001 Łódź', $order->get_meta( Order_Point::META_KEY ) );
	}

	public function test_courier_order_ignores_a_locker_left_in_the_form(): void {
		$_POST['parcel_locker_point'] = 'DEMO-LOD01';
		$order                        = $this->create_order();

		do_action( 'woocommerce_checkout_create_order', $order, self::BY_COURIER );

		$this->assertSame( '', $order->get_meta( Order_Point::META_KEY ) );
	}

	public function test_summary_shows_the_locker_right_after_the_delivery(): void {
		$order    = $this->create_order();
		$shipping = new WC_Order_Item_Shipping();
		$shipping->set_props(
			array(
				'method_title' => 'Paczkomat',
				'total'        => '13.99',
			)
		);
		$order->add_item( $shipping );
		$order->update_meta_data( Order_Point::META_KEY, 'DEMO-LOD01, ul. Przykładowa 120, 90-001 Łódź' );
		$order->calculate_totals();

		$rows = array_keys( $order->get_order_item_totals() );

		$this->assertSame( array_search( 'shipping', $rows, true ) + 1, array_search( 'parcel_locker', $rows, true ) );
	}

	public function test_customer_pays_the_price_the_owner_typed(): void {
		update_option( 'woocommerce_calc_taxes', 'yes' );
		WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => '',
				'tax_rate'          => '23',
				'tax_rate_shipping' => 1,
			)
		);
		update_option( 'woocommerce_home_courier_7_settings', array( 'cost' => '13.99' ) );

		$rate = current(
			( new PolishCheckout\Courier_Shipping( 7 ) )->get_rates_for_package(
				array(
					'contents_cost' => 100,
					'contents'      => array(),
				)
			)
		);

		$this->assertSame( 13.99, round( $rate->get_cost() + array_sum( $rate->get_taxes() ), 2 ) );
	}

	/**
	 * Checks which fields the form demands with a delivery.
	 *
	 * @dataProvider deliveries
	 *
	 * @param array<int, string> $rates            Chosen delivery.
	 * @param bool               $needs_an_address Whether the street has to be typed.
	 */
	public function test_street_is_required_only_for_a_courier( array $rates, bool $needs_an_address ): void {
		$_POST['shipping_method'] = $rates;
		$fields                   = ( new WC_Checkout() )->get_checkout_fields( 'billing' );

		$this->assertSame( $needs_an_address, $fields['billing_address_1']['required'] );
	}

	/**
	 * Deliveries and whether they need an address.
	 *
	 * @return array<string, array{array<int, string>, bool}>
	 */
	public static function deliveries(): array {
		return array(
			'locker'  => array( self::TO_LOCKER['shipping_method'], false ),
			'courier' => array( self::BY_COURIER['shipping_method'], true ),
		);
	}

	public function test_address_typed_before_choosing_a_locker_is_dropped(): void {
		$address = array(
			'billing_address_1'  => 'ul. Prawdziwa 1',
			'billing_postcode'   => '90-001',
			'billing_city'       => 'Łódź',
			'shipping_address_1' => 'ul. Prawdziwa 1',
			'shipping_postcode'  => '90-001',
			'shipping_city'      => 'Łódź',
		);

		$order_form = apply_filters( 'woocommerce_checkout_posted_data', self::TO_LOCKER + $address );

		$this->assertSame( '', implode( '', array_intersect_key( $order_form, $address ) ) );
	}

	/**
	 * Checks a phone number.
	 *
	 * @dataProvider phones
	 *
	 * @param string $phone      Typed number.
	 * @param bool   $is_correct Whether the form takes it.
	 */
	public function test_phone_has_nine_digits( string $phone, bool $is_correct ): void {
		$errors = $this->validate( self::BY_COURIER + array( 'billing_phone' => $phone ) );

		$this->assertSame( $is_correct, ! $errors->has_errors() );
	}

	/**
	 * Numbers people type.
	 *
	 * @return array<string, array{string, bool}>
	 */
	public static function phones(): array {
		return array(
			'plain'          => array( '500000000', true ),
			'spaces'         => array( '500 000 000', true ),
			'country code'   => array( '+48 500-000-000', true ),
			'digit missing'  => array( '50000000', false ),
			'digit too many' => array( '5000000001', false ),
			'letters'        => array( '500 000 abc', false ),
		);
	}
}
