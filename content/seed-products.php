<?php
/**
 * Creates the products from products.json. Safe to run again: products are found by their SKU.
 *
 * Run with: wp eval-file seed-products.php --user=admin
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';

const SZUTER_ATTRIBUTES = array(
	'kolor'        => 'Kolor',
	'rozmiar-ramy' => 'Rozmiar ramy',
	'pojemnosc'    => 'Pojemność',
);
// Enough for a day of orders within the limits of the demo.
const SZUTER_STOCK = 60;

/**
 * Creates the attributes customers filter by.
 */
function szuter_create_attributes(): void {
	foreach ( SZUTER_ATTRIBUTES as $slug => $name ) {
		if ( ! wc_attribute_taxonomy_id_by_name( $slug ) ) {
			$attribute_id = wc_create_attribute(
				array(
					'name'     => $name,
					'slug'     => $slug,
					'order_by' => 'menu_order',
				)
			);

			if ( is_wp_error( $attribute_id ) ) {
				WP_CLI::error( $attribute_id );
			}
		}

		// WooCommerce registers a new taxonomy only on the next request.
		register_taxonomy( wc_attribute_taxonomy_name( $slug ), 'product', array( 'hierarchical' => false ) );
	}
}

/**
 * Finds a term by name, creates it when missing.
 *
 * @param string               $name     Name.
 * @param string               $taxonomy Taxonomy.
 * @param array<string, mixed> $args     Slug and description.
 */
function szuter_term_id( string $name, string $taxonomy, array $args = array() ): int {
	$term = term_exists( $args['slug'] ?? $name, $taxonomy );
	$term = $term ? wp_update_term( (int) $term['term_id'], $taxonomy, $args + array( 'name' => $name ) ) : wp_insert_term( $name, $taxonomy, $args );

	if ( is_wp_error( $term ) ) {
		WP_CLI::error( $term );
	}

	return (int) $term['term_id'];
}

/**
 * Puts a photo in the media library once.
 *
 * @param string $name Name of the file without its extension.
 * @param string $alt  What the photo shows.
 */
function szuter_photo_id( string $name, string $alt ): int {
	$known = get_posts(
		array(
			'post_type'   => 'attachment',
			'title'       => $name,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	if ( $known ) {
		return $known[0];
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	$photo  = file_get_contents( __DIR__ . "/photos/$name.webp" );
	$upload = wp_upload_bits( "$name.webp", null, $photo );

	if ( $upload['error'] ) {
		WP_CLI::error( "$name: {$upload['error']}" );
	}

	$photo_id = wp_insert_attachment(
		array(
			'post_title'     => $name,
			'post_mime_type' => 'image/webp',
		),
		$upload['file']
	);

	wp_update_attachment_metadata( $photo_id, wp_generate_attachment_metadata( $photo_id, $upload['file'] ) );
	update_post_meta( $photo_id, '_wp_attachment_image_alt', $alt );

	return $photo_id;
}

/**
 * Attribute shared by many products.
 *
 * @param string             $slug             Attribute.
 * @param array<int, string> $names            Values of this product.
 * @param bool               $makes_variations Whether the customer chooses one of them.
 */
function szuter_shared_attribute( string $slug, array $names, bool $makes_variations ): WC_Product_Attribute {
	$taxonomy  = wc_attribute_taxonomy_name( $slug );
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $slug ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( array_map( static fn ( string $name ): int => szuter_term_id( $name, $taxonomy ), $names ) );
	// The exact capacity stands among the facts; the range is there for the filter.
	$attribute->set_visible( 'pojemnosc' !== $slug );
	$attribute->set_variation( $makes_variations );

	return $attribute;
}

/**
 * Attributes of a product: those for filters first, then plain facts for the table.
 *
 * @param array<string, mixed> $source Product from the file.
 * @return array<int, WC_Product_Attribute>
 */
function szuter_attributes( array $source ): array {
	$colours    = array_keys( $source['colours'] );
	$attributes = array( szuter_shared_attribute( 'kolor', $colours, count( $colours ) > 1 ) );

	if ( isset( $source['sizes'] ) ) {
		$attributes[] = szuter_shared_attribute( 'rozmiar-ramy', $source['sizes'], true );
	}
	if ( isset( $source['capacity_range'] ) ) {
		$attributes[] = szuter_shared_attribute( 'pojemnosc', array( $source['capacity_range'] ), false );
	}

	$facts = isset( $source['capacity'] ) ? array( 'Pojemność' => $source['capacity'] ) + $source['facts'] : $source['facts'];

	foreach ( $facts as $name => $fact ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( $name );
		$attribute->set_options( array( $fact ) );
		$attribute->set_visible( true );
		$attributes[] = $attribute;
	}

	return $attributes;
}

/**
 * Creates one variation for every colour and size.
 *
 * @param int                  $product_id Product.
 * @param array<string, mixed> $source     Product from the file.
 */
function szuter_save_variations( int $product_id, array $source ): void {
	foreach ( $source['colours'] as $colour => $photo ) {
		foreach ( $source['sizes'] ?? array( '' ) as $size ) {
			$sku       = strtoupper( trim( "{$source['sku']}-" . sanitize_title( $colour ) . "-$size", '-' ) );
			$variation = new WC_Product_Variation( wc_get_product_id_by_sku( $sku ) );
			$choice    = array( 'pa_kolor' => sanitize_title( $colour ) );

			if ( '' !== $size ) {
				$choice['pa_rozmiar-ramy'] = sanitize_title( $size );
			}

			$variation->set_props(
				array(
					'parent_id'      => $product_id,
					'sku'            => $sku,
					'regular_price'  => $source['price'],
					'attributes'     => $choice,
					'image_id'       => szuter_photo_id( $photo, "{$source['name']}, kolor $colour" ),
					'manage_stock'   => true,
					'stock_quantity' => in_array( trim( "$colour $size" ), $source['sold_out'] ?? array(), true ) ? 0 : SZUTER_STOCK,
				)
			);
			$variation->save();
		}
	}

	WC_Product_Variable::sync( $product_id );
}

/**
 * Creates or updates one product.
 *
 * @param array<string, mixed> $source   Product from the file.
 * @param int                  $position Place in the catalogue.
 */
function szuter_save_product( array $source, int $position ): void {
	$has_choices = count( $source['colours'] ) > 1 || isset( $source['sizes'] );
	$product_id  = wc_get_product_id_by_sku( $source['sku'] );
	$product     = $has_choices ? new WC_Product_Variable( $product_id ) : new WC_Product_Simple( $product_id );
	$photos      = array();

	foreach ( $source['colours'] as $colour => $photo ) {
		$photos[] = szuter_photo_id( $photo, "{$source['name']}, kolor $colour" );
	}
	foreach ( $source['gallery'] ?? array() as $photo ) {
		$photos[] = szuter_photo_id( $photo, "{$source['name']} na rowerze" );
	}

	$product->set_props(
		array(
			'name'               => $source['name'],
			'slug'               => sanitize_title( $source['name'] ),
			'sku'                => $source['sku'],
			'status'             => 'publish',
			'menu_order'         => $position,
			'category_ids'       => array( (int) get_term_by( 'slug', $source['category'], 'product_cat' )->term_id ),
			'short_description'  => $source['short'],
			'description'        => implode( "\n\n", array_map( static fn ( string $text ): string => "<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph -->", $source['long'] ) ),
			'image_id'           => array_shift( $photos ),
			'gallery_image_ids'  => $photos,
			'attributes'         => szuter_attributes( $source ),
			'reviews_allowed'    => false,
			'default_attributes' => $has_choices ? array( 'pa_kolor' => sanitize_title( array_key_first( $source['colours'] ) ) ) : array(),
		)
	);

	if ( ! $has_choices ) {
		$product->set_props(
			array(
				'regular_price'  => $source['price'],
				'manage_stock'   => true,
				'stock_quantity' => isset( $source['sold_out'] ) ? 0 : SZUTER_STOCK,
			)
		);
	}

	$product->save();

	if ( $has_choices ) {
		szuter_save_variations( $product->get_id(), $source );
	}
}

$szuter_catalogue = wp_json_file_decode( __DIR__ . '/products.json', array( 'associative' => true ) );

if ( ! is_array( $szuter_catalogue ) ) {
	WP_CLI::error( 'products.json cannot be read.' );
}

szuter_create_attributes();

foreach ( $szuter_catalogue['categories'] as $szuter_position => $szuter_category ) {
	$szuter_term_id = szuter_term_id(
		$szuter_category['name'],
		'product_cat',
		array(
			'slug'        => $szuter_category['slug'],
			'description' => $szuter_category['description'],
		)
	);
	update_term_meta( $szuter_term_id, 'order', $szuter_position );
}

foreach ( array( 'pomarańczowy', 'oliwkowy', 'grafitowy', 'czarny', 'szary' ) as $szuter_position => $szuter_colour ) {
	update_term_meta( szuter_term_id( $szuter_colour, 'pa_kolor' ), 'order', $szuter_position );
}
foreach ( array( 'S', 'M', 'L' ) as $szuter_position => $szuter_size ) {
	update_term_meta( szuter_term_id( $szuter_size, 'pa_rozmiar-ramy' ), 'order', $szuter_position );
}
foreach ( array( 'do 2,5 l', '3–9 l', '10 l i więcej' ) as $szuter_position => $szuter_range ) {
	update_term_meta( szuter_term_id( $szuter_range, 'pa_pojemnosc' ), 'order', $szuter_position );
}

array_map( 'szuter_save_product', $szuter_catalogue['products'], array_keys( $szuter_catalogue['products'] ) );

wc_delete_product_transients();
WP_CLI::success( count( $szuter_catalogue['products'] ) . ' products saved.' );
