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
 * Draws the photo, the prices and a card for each bag. Prices are links, so without the script
 * they simply lead to the product.
 */
function szuter_render_packed_bike(): string {
	$bags = array_filter( array_combine( array_keys( SZUTER_BAGS_ON_BIKE ), array_map( 'szuter_find_bag', array_keys( SZUTER_BAGS_ON_BIKE ) ) ) );

	ob_start();
	?>
	<section class="packed-bike alignfull">
		<div class="packed-bike__photo">
			<div class="packed-bike__frame">
				<picture>
					<source media="(max-width: 999px)" type="image/avif" srcset="<?php echo esc_attr( szuter_hero_sources( 'tall', array( 640, 780, 1000, 1300 ) ) ); ?>" sizes="108vw">
					<source type="image/avif" srcset="<?php echo esc_attr( szuter_hero_sources( 'wide', array( 1280, 1920, 2720 ) ) ); ?>" sizes="100vw">
					<img src="<?php echo esc_url( get_theme_file_uri( 'assets/hero/wide-1280.webp' ) ); ?>" width="1280" height="720" fetchpriority="high"
						alt="<?php esc_attr_e( 'Rower z pięcioma pomarańczowymi torbami przy drewnianym płocie na mokrej szutrowej drodze', 'szuter' ); ?>">
				</picture>
				<?php foreach ( $bags as $sku => $bag ) : ?>
					<?php $place = SZUTER_BAGS_ON_BIKE[ $sku ]; ?>
					<a class="packed-bike__price" href="<?php echo esc_url( $bag->get_permalink() ); ?>" data-bag="<?php echo esc_attr( $sku ); ?>"
						style="<?php echo esc_attr( sprintf( '--wide-x:%s%%;--wide-y:%s%%;--tall-x:%s%%;--tall-y:%s%%', ...$place['wide'], ...$place['tall'] ) ); ?>">
						<span class="screen-reader-text"><?php echo esc_html( $bag->get_name() ); ?></span>
						<?php echo esc_html( szuter_photo_price( $bag ) ); ?>
					</a>
				<?php endforeach; ?>
			</div>
			<div class="packed-bike__words">
				<h1><?php esc_html_e( 'Spakuj rower na trzy dni', 'szuter' ); ?></h1>
				<p><?php esc_html_e( 'Wybierz cenę na zdjęciu, a pokażemy torbę.', 'szuter' ); ?></p>
			</div>
		</div>
		<div class="packed-bike__cards" aria-live="polite">
			<?php
			foreach ( $bags as $sku => $bag ) {
				szuter_render_bag_card( $bag, $sku, array_key_first( $bags ) === $sku );
			}
			?>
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
