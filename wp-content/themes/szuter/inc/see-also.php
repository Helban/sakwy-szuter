<?php
/**
 * Other bags for the same place on the bike.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

const SZUTER_SEE_ALSO = 4;

/**
 * Draws up to four bags from the same category that can be bought now.
 */
function szuter_render_see_also(): string {
	$related = array_filter(
		array_map( 'wc_get_product', wc_get_related_products( (int) get_the_ID(), SZUTER_SEE_ALSO * 2 ) ),
		static fn ( $bag ): bool => $bag instanceof WC_Product && $bag->is_in_stock()
	);

	if ( ! $related ) {
		return '';
	}

	ob_start();
	?>
	<section class="see-also">
		<h2><?php esc_html_e( 'Zobacz też', 'szuter' ); ?></h2>
		<ul>
			<?php foreach ( array_slice( $related, 0, SZUTER_SEE_ALSO ) as $bag ) : ?>
				<li>
					<a href="<?php echo esc_url( $bag->get_permalink() ); ?>">
						<?php echo wp_kses_post( $bag->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ) ); ?>
						<strong><?php echo esc_html( $bag->get_name() ); ?></strong>
						<?php echo wp_kses_post( $bag->get_price_html() ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
	<?php
	return (string) ob_get_clean();
}
