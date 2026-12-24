<?php
/**
 * Sets of bags for a trip of some length.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

const SZUTER_TRIPS = array(
	'Jeden dzień' => array( 'SZ-KLADKA', 'SZ-KAMYK' ),
	'Weekend'     => array( 'SZ-KLADKA', 'SZ-MIEDZA', 'SZ-GRAN' ),
	'Tydzień'     => array( 'SZ-DOLINA-2', 'SZ-TOBOL', 'SZ-PRZELECZ' ),
);

/**
 * Capacity in litres, read from the text the owner sees, "4,5 l".
 *
 * @param WC_Product $bag Bag.
 */
function szuter_litres( WC_Product $bag ): float {
	// The first attribute with this name is the exact one; the range for filters is a taxonomy.
	$capacity = $bag->get_attributes()['pojemnosc'] ?? null;

	return $capacity instanceof WC_Product_Attribute ? (float) str_replace( ',', '.', $capacity->get_options()[0] ?? '' ) : 0.0;
}

/**
 * Draws the sets, each with its capacity and price counted from the products. A set with a bag
 * missing from the shop is left out.
 */
function szuter_render_trips(): string {
	ob_start();
	?>
	<section class="trips">
		<h2><?php esc_html_e( 'Na jak długo jedziesz?', 'szuter' ); ?></h2>
		<ul>
			<?php
			foreach ( SZUTER_TRIPS as $length => $skus ) {
				$bags = array_filter( array_map( static fn ( string $sku ) => wc_get_product( wc_get_product_id_by_sku( $sku ) ), $skus ) );

				if ( count( $bags ) === count( $skus ) ) {
					szuter_render_trip( $length, $bags );
				}
			}
			?>
		</ul>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Draws one set.
 *
 * @param string                 $length Length of the trip.
 * @param array<int, WC_Product> $bags   Bags in the set.
 */
function szuter_render_trip( string $length, array $bags ): void {
	$links = array_map(
		static fn ( WC_Product $bag ): string => sprintf( '<a href="%s">%s</a>', esc_url( $bag->get_permalink() ), esc_html( $bag->get_name() ) ),
		$bags
	);
	?>
	<li class="trip">
		<h3><?php echo esc_html( $length ); ?></h3>
		<p><?php echo wp_kses_post( implode( ', ', $links ) ); ?></p>
		<p class="trip__sum">
			<?php
			printf(
				/* translators: 1: litres, 2: price. */
				esc_html__( '%1$s l, razem %2$s', 'szuter' ),
				esc_html( rtrim( rtrim( number_format_i18n( array_sum( array_map( 'szuter_litres', $bags ) ), 1 ), '0' ), ',' ) ),
				wp_kses_post( wc_price( array_sum( array_map( 'wc_get_price_to_display', $bags ) ), array( 'decimals' => 0 ) ) )
			);
			?>
		</p>
	</li>
	<?php
}
