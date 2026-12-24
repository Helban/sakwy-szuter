<?php
/**
 * Blocks of this theme, all drawn on the server.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/bag-card.php';
require_once __DIR__ . '/bags.php';
require_once __DIR__ . '/packed-bike.php';
require_once __DIR__ . '/product-facts.php';
require_once __DIR__ . '/see-also.php';
require_once __DIR__ . '/trips.php';

const SZUTER_BLOCKS = array(
	'delivery-prices' => array( 'Ceny dostawy', 'szuter_render_delivery_prices' ),
	'packed-bike'     => array( 'Rower z torbami', 'szuter_render_packed_bike' ),
	'product-facts'   => array( 'Wymiary i materiał', 'szuter_render_product_facts' ),
	'see-also'        => array( 'Zobacz też', 'szuter_render_see_also' ),
	'trips'           => array( 'Zestawy na wyjazd', 'szuter_render_trips' ),
);

/**
 * Draws the delivery prices, when the plugin that knows them is on.
 */
function szuter_render_delivery_prices(): string {
	$sentence = class_exists( PolishCheckout\Delivery_Prices::class ) ? PolishCheckout\Delivery_Prices::sentence() : '';

	return '' === $sentence ? '' : '<p class="delivery-prices">' . esc_html( $sentence ) . '</p>';
}

add_action(
	'init',
	static function (): void {
		wp_register_script(
			'szuter-blocks',
			get_theme_file_uri( 'assets/js/blocks-in-editor.js' ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-element', 'wp-server-side-render' ),
			(string) filemtime( get_theme_file_path( 'assets/js/blocks-in-editor.js' ) ),
			array( 'in_footer' => true )
		);
		wp_add_inline_script( 'szuter-blocks', 'window.szuterBlocks = ' . wp_json_encode( array_map( 'current', SZUTER_BLOCKS ) ) . ';', 'before' );

		foreach ( SZUTER_BLOCKS as $name => list( $title, $render ) ) {
			register_block_type(
				"szuter/$name",
				array(
					'api_version'           => 3,
					'title'                 => $title,
					'category'              => 'theme',
					'supports'              => array( 'align' => array( 'full' ) ),
					'editor_script_handles' => array( 'szuter-blocks' ),
					'render_callback'       => static fn (): string => $render(),
				)
			);
		}
	}
);
