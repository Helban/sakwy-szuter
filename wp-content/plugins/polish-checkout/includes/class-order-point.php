<?php
/**
 * The chosen parcel locker on an order.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

use WC_Order;

/**
 * Keeps the locker with the order and shows it to the customer, in mail and in the dashboard.
 */
final class Order_Point {

	public const META_KEY = '_parcel_locker';

	/**
	 * Works on one list of points.
	 *
	 * @param Points $points Lockers to choose from.
	 */
	public function __construct( private readonly Points $points ) {}

	/**
	 * Hooks into saving and showing orders.
	 */
	public function register(): void {
		add_action( 'woocommerce_checkout_create_order', $this->save( ... ), 10, 2 );
		add_filter( 'woocommerce_get_order_item_totals', $this->add_to_summary( ... ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', $this->show_in_dashboard( ... ) );
	}

	/**
	 * Saves the full description, not only the code: a locker may disappear from the list later.
	 *
	 * @param WC_Order             $order      New order.
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 */
	private function save( WC_Order $order, array $order_form ): void {
		$code = Point_Picker::posted_code();

		if ( Locker_Shipping::is_among( $order_form['shipping_method'] ?? null ) && $this->points->has( $code ) ) {
			$order->update_meta_data( self::META_KEY, $this->points->describe( $code ) );
		}
	}

	/**
	 * Adds a row under the delivery on the thank-you page and in mail.
	 *
	 * @param array<string, array{label: string, value: string}> $rows  Rows of the summary.
	 * @param WC_Order                                           $order Order.
	 * @return array<string, array{label: string, value: string}>
	 */
	private function add_to_summary( array $rows, WC_Order $order ): array {
		$locker = (string) $order->get_meta( self::META_KEY );

		if ( '' === $locker ) {
			return $rows;
		}

		$locker_row = array(
			'parcel_locker' => array(
				'label' => __( 'Punkt odbioru:', 'polish-checkout' ),
				'value' => esc_html( $locker ),
			),
		);
		$position   = array_search( 'shipping', array_keys( $rows ), true );
		$after      = false === $position ? count( $rows ) : $position + 1;

		return array_slice( $rows, 0, $after, true ) + $locker_row + array_slice( $rows, $after, null, true );
	}

	/**
	 * Shows the locker next to the delivery address in the dashboard.
	 *
	 * @param WC_Order $order Order.
	 */
	private function show_in_dashboard( WC_Order $order ): void {
		$locker = (string) $order->get_meta( self::META_KEY );

		if ( '' !== $locker ) {
			printf( '<p><strong>%s</strong> %s</p>', esc_html__( 'Paczkomat:', 'polish-checkout' ), esc_html( $locker ) );
		}
	}
}
