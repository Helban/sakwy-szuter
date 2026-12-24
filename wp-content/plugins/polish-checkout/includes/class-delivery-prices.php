<?php
/**
 * Delivery prices in a sentence.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

use WC_Shipping_Zones;

/**
 * Reads the prices the owner typed in the shipping zone, so pages never show old ones.
 */
final class Delivery_Prices {

	/**
	 * For example: "Paczkomat 13,99 zł, kurier 17,99 zł. Od 300 zł dostawa za darmo."
	 *
	 * @return string Empty when no delivery is set up.
	 */
	public static function sentence(): string {
		$methods = array_filter( self::methods(), static fn ( $method ): bool => $method instanceof Gross_Price_Shipping );

		if ( ! $methods ) {
			return '';
		}

		$prices = array_map(
			static fn ( Gross_Price_Shipping $method ): string => mb_strtolower( $method->title ) . ' ' . self::price( $method->get_option( 'cost' ) ),
			$methods
		);
		$list   = implode( ', ', $prices );

		$sentence   = mb_strtoupper( mb_substr( $list, 0, 1 ) ) . mb_substr( $list, 1 ) . '.';
		$thresholds = array_unique( array_map( static fn ( Gross_Price_Shipping $method ): string => (string) $method->get_option( 'free_from' ), $methods ) );

		// One sentence cannot name two thresholds; the cart shows each of them.
		if ( 1 === count( $thresholds ) && '' !== $thresholds[ array_key_first( $thresholds ) ] ) {
			/* translators: %s: amount. */
			$sentence .= ' ' . sprintf( __( 'Od %s dostawa za darmo.', 'polish-checkout' ), self::price( current( $thresholds ) ) );
		}

		return $sentence;
	}

	/**
	 * Enabled deliveries in Poland.
	 *
	 * @return array<int, \WC_Shipping_Method>
	 */
	private static function methods(): array {
		$zone = WC_Shipping_Zones::get_zone_matching_package(
			array(
				'destination' => array(
					'country'  => 'PL',
					'state'    => '',
					'postcode' => '',
				),
			)
		);

		return array_values( $zone->get_shipping_methods( true ) );
	}

	/**
	 * Amount without ",00".
	 *
	 * @param string $amount Amount typed by the owner.
	 */
	private static function price( string $amount ): string {
		$price = (float) wc_format_decimal( $amount );

		return number_format_i18n( $price, floor( $price ) === $price ? 0 : 2 ) . "\u{a0}zł";
	}
}
