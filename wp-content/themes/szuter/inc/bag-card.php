<?php
/**
 * Card of a bag chosen on the photo of the bike.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

// The bags on the photo are orange, whatever colour the owner sets as the default.
const SZUTER_COLOUR_ON_PHOTO = 'pomaranczowy';

/**
 * What the card can sell: the bag itself, or its variations in the colour from the photo.
 *
 * @param WC_Product $bag Bag.
 * @return array<int, WC_Product>
 */
function szuter_offers_on_photo( WC_Product $bag ): array {
	if ( ! $bag instanceof WC_Product_Variable ) {
		return array( $bag );
	}

	return array_values(
		array_filter(
			$bag->get_available_variations( 'objects' ),
			static fn ( WC_Product_Variation $variation ): bool => SZUTER_COLOUR_ON_PHOTO === ( $variation->get_attributes()['pa_kolor'] ?? '' )
		)
	);
}

/**
 * Price for the label and the card: that of the bag from the photo, not the cheapest colour.
 *
 * @param WC_Product $bag Bag.
 */
function szuter_photo_price( WC_Product $bag ): string {
	$offers = szuter_offers_on_photo( $bag );
	$prices = array_map( static fn ( WC_Product $offer ): float => (float) wc_get_price_to_display( $offer ), $offers ? $offers : array( $bag ) );

	return count( array_unique( $prices ) ) > 1
		/* translators: %s: the lowest price. */
		? sprintf( __( 'od %s', 'szuter' ), szuter_short_price( min( $prices ) ) )
		: szuter_short_price( $prices[0] );
}

/**
 * Draws the card of one bag.
 *
 * @param WC_Product $bag     Bag.
 * @param string     $sku     Its symbol.
 * @param bool       $is_open Whether visitors see it before choosing any.
 */
function szuter_render_bag_card( WC_Product $bag, string $sku, bool $is_open ): void {
	$offers  = array_filter( szuter_offers_on_photo( $bag ), static fn ( WC_Product $offer ): bool => $offer->is_purchasable() );
	$can_buy = array() !== array_filter( $offers, static fn ( WC_Product $offer ): bool => $offer->is_in_stock() );
	?>
	<article class="bag-card" data-bag="<?php echo esc_attr( $sku ); ?>"<?php echo $is_open ? '' : ' hidden'; ?>>
		<h2><a href="<?php echo esc_url( $bag->get_permalink() ); ?>"><?php echo esc_html( $bag->get_name() ); ?></a></h2>
		<p><?php echo esc_html( wp_strip_all_tags( $bag->get_short_description() ) ); ?></p>
		<?php if ( $can_buy ) : ?>
			<form method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<?php szuter_render_bag_choice( $bag, array_values( $offers ) ); ?>
				<strong class="bag-card__price"><?php echo esc_html( szuter_photo_price( $bag ) ); ?></strong>
				<button type="submit" class="button" name="add-to-cart" value="<?php echo esc_attr( (string) $bag->get_id() ); ?>"><?php esc_html_e( 'Do koszyka', 'szuter' ); ?></button>
			</form>
		<?php else : ?>
			<p class="bag-card__row">
				<strong><?php esc_html_e( 'W tym kolorze chwilowo brak', 'szuter' ); ?></strong>
				<a class="button" href="<?php echo esc_url( $bag->get_permalink() ); ?>"><?php esc_html_e( 'Zobacz torbę', 'szuter' ); ?></a>
			</p>
		<?php endif; ?>
	</article>
	<?php
}

/**
 * Draws what goes with the order: the only variation, or a choice of sizes.
 *
 * @param WC_Product             $bag    Bag.
 * @param array<int, WC_Product> $offers What the card can sell.
 */
function szuter_render_bag_choice( WC_Product $bag, array $offers ): void {
	if ( ! $bag instanceof WC_Product_Variable ) {
		return;
	}

	if ( 1 === count( $offers ) ) {
		printf( '<input type="hidden" name="variation_id" value="%d">', (int) $offers[0]->get_id() );
		return;
	}
	?>
	<fieldset class="bag-card__sizes">
		<legend><?php esc_html_e( 'Rozmiar ramy', 'szuter' ); ?></legend>
		<?php foreach ( $offers as $offer ) : ?>
			<label>
				<input type="radio" name="variation_id" value="<?php echo (int) $offer->get_id(); ?>" required<?php disabled( ! $offer->is_in_stock() ); ?>>
				<span><?php echo esc_html( $offer->get_attribute( 'pa_rozmiar-ramy' ) ); ?></span>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<p class="bag-card__hint" role="alert" hidden><?php esc_html_e( 'Najpierw wybierz rozmiar ramy.', 'szuter' ); ?></p>
	<?php
}
