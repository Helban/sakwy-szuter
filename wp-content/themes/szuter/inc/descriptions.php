<?php
/**
 * Descriptions for search engines, taken from what the owner writes anyway.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text that introduces the current page: the product's short description, the description of
 * the category or the page's excerpt.
 */
function szuter_page_description(): string {
	$text = match ( true ) {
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
