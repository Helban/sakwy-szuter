<?php
/**
 * Descriptions for search engines, taken from what the owner writes anyway.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text that introduces the current page: the product's short description, the description of
 * the category, the page's excerpt or, on the front page, the tagline of the site.
 */
function szuter_page_description(): string {
	$text = match ( true ) {
		is_front_page()       => (string) get_bloginfo( 'description' ),
		is_shop()             => (string) get_post_field( 'post_excerpt', wc_get_page_id( 'shop' ) ),
		is_singular()         => (string) get_post_field( 'post_excerpt', get_queried_object_id() ),
		is_product_taxonomy() => term_description(),
		default               => '',
	};

	return trim( wp_strip_all_tags( $text, true ) );
}

add_action(
	'wp_head',
	static function (): void {
		$description = szuter_page_description();

		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
	},
	2
);
