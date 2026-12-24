<?php
/**
 * The bike on the front page: bags on a photo, with their prices.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/*
 * Where each bag's price stands on the photo, in percent from the left and from the top. The
 * wide photo and the tall one for phones show the same bike in different places.
 */
const SZUTER_BAGS_ON_BIKE = array(
	'SZ-MIEDZA'   => array(
		'wide' => array( 66, 51 ),
		'tall' => array( 49, 58.5 ),
	),
	'SZ-POLONINA' => array(
		'wide' => array( 51.5, 47 ),
		'tall' => array( 26, 57 ),
	),
	'SZ-KLADKA'   => array(
		'wide' => array( 61, 29.5 ),
		'tall' => array( 42, 48 ),
	),
	'SZ-GRAN'     => array(
		'wide' => array( 81, 24.5 ),
		'tall' => array( 71, 46.5 ),
	),
	'SZ-DOLINA'   => array(
		'wide' => array( 86, 52 ),
		'tall' => array( 80, 60 ),
	),
);

/**
 * Bags from the photo that are in the shop now.
 *
 * @return array<string, WC_Product>
 */
function szuter_bags_on_bike(): array {
	$bags = array();

	foreach ( array_keys( SZUTER_BAGS_ON_BIKE ) as $sku ) {
		$bag = wc_get_product( wc_get_product_id_by_sku( $sku ) );

		if ( $bag instanceof WC_Product && 'publish' === $bag->get_status() ) {
			$bags[ $sku ] = $bag;
		}
	}

	return $bags;
}

/**
 * Draws the photo, the prices and a card for each bag. Prices are links, so without the script
 * they simply lead to the product.
 */
function szuter_render_packed_bike(): string {
	$bags = szuter_bags_on_bike();

	ob_start();
	?>
	<section class="packed-bike alignfull">
		<div class="packed-bike__photo">
			<div class="packed-bike__frame">
				<picture>
					<source media="(max-width: 899px)" type="image/avif" srcset="<?php echo esc_attr( szuter_hero_sources( 'tall', array( 640, 780, 1000, 1300 ) ) ); ?>" sizes="108vw">
					<source type="image/avif" srcset="<?php echo esc_attr( szuter_hero_sources( 'wide', array( 1280, 1920, 2720 ) ) ); ?>" sizes="100vw">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/hero/wide-1280.webp' ) ); ?>" width="1280" height="720" fetchpriority="high"
						alt="<?php esc_attr_e( 'Rower z pięcioma pomarańczowymi torbami przy drewnianym płocie na mokrej szutrowej drodze', 'szuter' ); ?>">
				</picture>
				<?php foreach ( $bags as $sku => $bag ) : ?>
					<?php $place = SZUTER_BAGS_ON_BIKE[ $sku ]; ?>
					<a class="packed-bike__price" href="<?php echo esc_url( $bag->get_permalink() ); ?>" data-bag="<?php echo esc_attr( $sku ); ?>"
						style="<?php echo esc_attr( sprintf( '--wide-x:%s%%;--wide-y:%s%%;--tall-x:%s%%;--tall-y:%s%%', ...$place['wide'], ...$place['tall'] ) ); ?>">
						<span class="screen-reader-text"><?php echo esc_html( $bag->get_name() ); ?></span>
						<?php echo esc_html( szuter_round_price( $bag ) ); ?>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="packed-bike__words">
				<h1><?php esc_html_e( 'Spakuj rower na trzy dni', 'szuter' ); ?></h1>
				<p><?php esc_html_e( 'Wybierz cenę na zdjęciu, a pokażemy torbę.', 'szuter' ); ?></p>
			</div>
		</div>
		<div class="packed-bike__cards" aria-live="polite">
			<?php array_map( 'szuter_render_bag_card', $bags, array_keys( $bags ), range( 0, max( 0, count( $bags ) - 1 ) ) ); ?>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Addresses of one photo in several widths.
 *
 * @param string          $shape  "wide" or "tall".
 * @param array<int, int> $widths Widths of the files.
 */
function szuter_hero_sources( string $shape, array $widths ): string {
	return implode(
		', ',
		array_map(
			static fn ( int $width ): string => get_theme_file_uri( "assets/hero/$shape-$width.avif" ) . " {$width}w",
			$widths
		)
	);
}

/**
 * Price without ",00", short enough for a label on a photo.
 *
 * @param WC_Product $bag Bag.
 */
function szuter_round_price( WC_Product $bag ): string {
	$price = (float) wc_get_price_to_display( $bag );

	return number_format_i18n( $price, floor( $price ) === $price ? 0 : 2 ) . "\u{a0}zł";
}

/**
 * Draws the card of one bag. The first one is open.
 *
 * @param WC_Product $bag   Bag.
 * @param string     $sku   Its symbol.
 * @param int        $index Place on the list.
 */
function szuter_render_bag_card( WC_Product $bag, string $sku, int $index ): void {
	?>
	<article class="bag-card" data-bag="<?php echo esc_attr( $sku ); ?>"<?php echo 0 === $index ? '' : ' hidden'; ?>>
		<h2><a href="<?php echo esc_url( $bag->get_permalink() ); ?>"><?php echo esc_html( $bag->get_name() ); ?></a></h2>
		<p><?php echo esc_html( wp_strip_all_tags( $bag->get_short_description() ) ); ?></p>
		<form method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<?php szuter_render_bag_choice( $bag ); ?>
			<p class="bag-card__hint" role="alert" hidden><?php esc_html_e( 'Najpierw wybierz rozmiar ramy.', 'szuter' ); ?></p>
			<strong class="bag-card__price"><?php echo esc_html( szuter_round_price( $bag ) ); ?></strong>
			<button type="submit" class="button" name="add-to-cart" value="<?php echo esc_attr( (string) $bag->get_id() ); ?>"><?php esc_html_e( 'Do koszyka', 'szuter' ); ?></button>
		</form>
	</article>
	<?php
}

/**
 * Variations in the colour from the photo.
 *
 * @param WC_Product_Variable $bag Bag.
 * @return array<int, WC_Product_Variation>
 */
function szuter_variations_on_photo( WC_Product_Variable $bag ): array {
	$colour = $bag->get_default_attributes()['pa_kolor'] ?? '';

	return array_values(
		array_filter(
			$bag->get_available_variations( 'objects' ),
			static fn ( WC_Product_Variation $variation ): bool => $colour === $variation->get_attributes()['pa_kolor']
		)
	);
}

/**
 * Draws what has to be chosen before buying: the size, when the bag comes in sizes.
 *
 * @param WC_Product $bag Bag.
 */
function szuter_render_bag_choice( WC_Product $bag ): void {
	if ( ! $bag instanceof WC_Product_Variable ) {
		return;
	}

	$variations = szuter_variations_on_photo( $bag );

	if ( 1 === count( $variations ) ) {
		printf( '<input type="hidden" name="variation_id" value="%d">', (int) $variations[0]->get_id() );
		return;
	}
	?>
	<fieldset class="bag-card__sizes">
		<legend><?php esc_html_e( 'Rozmiar ramy', 'szuter' ); ?></legend>
		<?php foreach ( $variations as $variation ) : ?>
			<label>
				<input type="radio" name="variation_id" value="<?php echo (int) $variation->get_id(); ?>" required<?php disabled( ! $variation->is_in_stock() ); ?>>
				<span><?php echo esc_html( $variation->get_attribute( 'pa_rozmiar-ramy' ) ); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<?php
}
