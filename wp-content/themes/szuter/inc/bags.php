<?php
/**
 * What the front page needs to know about bags.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bag visitors can see, found by its symbol.
 *
 * @param string $sku Symbol.
 */
function szuter_find_bag( string $sku ): ?WC_Product {
	$bag = wc_get_product( wc_get_product_id_by_sku( $sku ) );

	return $bag instanceof WC_Product && $bag->is_visible() && 'publish' === $bag->get_status() ? $bag : null;
}

/**
 * Amount without ",00", short enough for a label on a photo.
 *
 * @param float $amount Amount in zlotys.
 */
function szuter_short_price( float $amount ): string {
	return number_format_i18n( $amount, floor( $amount ) === $amount ? 0 : 2 ) . "\u{a0}zł";
}

/**
 * Capacity in litres, read from the text the owner sees, "4,5 l".
 *
 * @param WC_Product $bag Bag.
 */
function szuter_litres( WC_Product $bag ): float {
	// The attribute with this plain name is the exact one; the range for filters is a taxonomy.
	$capacity = $bag->get_attributes()['pojemnosc'] ?? null;

	return $capacity instanceof WC_Product_Attribute ? (float) str_replace( ',', '.', $capacity->get_options()[0] ?? '' ) : 0.0;
}
