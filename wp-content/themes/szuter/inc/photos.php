<?php
/**
 * Sizes and weight of product photos.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

// Customers see products from the side, so nothing important is lost at the top and the bottom.
add_filter(
	'woocommerce_get_image_size_thumbnail',
	static fn (): array => array(
		'width'  => 600,
		'height' => 690,
		'crop'   => 1,
	)
);

add_filter(
	'woocommerce_get_image_size_single',
	static fn (): array => array(
		'width'  => 1000,
		'height' => '',
		'crop'   => 0,
	)
);

// Grass and gravel are heavy to compress; the bag itself looks the same at this quality.
add_filter(
	'wp_editor_set_quality',
	static fn ( int $quality, string $mime_type ): int => 'image/webp' === $mime_type ? 62 : $quality,
	10,
	2
);

add_action( 'after_setup_theme', static fn () => add_image_size( 'szuter-small', 220, 253, true ) );

add_filter(
	'woocommerce_cart_item_thumbnail',
	static fn ( string $image, array $cart_item ): string => $cart_item['data']->get_image( 'szuter-small' ),
	10,
	2
);

add_filter(
	'wp_calculate_image_sizes',
	static function ( string $sizes, array $size ): string {
		// The big photo of a product: the whole phone, a bit over half of a wide window.
		return is_product() && $size[0] >= 768 ? '(max-width: 781px) 100vw, (max-width: 1400px) 52vw, 720px' : $sizes;
	},
	10,
	2
);
