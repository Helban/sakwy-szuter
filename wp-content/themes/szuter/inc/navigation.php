<?php
/**
 * Marks the current page in the menu.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

// WordPress marks only links tied to a post or a category by number, and numbers differ between
// the shop's copies. The menu here uses addresses, so the address is what gets compared.
add_filter(
	'render_block_core/navigation-link',
	static function ( string $link, array $block ): string {
		$address = (string) wp_parse_url( $block['attrs']['url'] ?? '', PHP_URL_PATH );
		$current = (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );

		if ( '' === $address || trailingslashit( $address ) !== trailingslashit( $current ) ) {
			return $link;
		}

		$tag = new WP_HTML_Tag_Processor( $link );
		$tag->next_tag( 'li' );
		$tag->add_class( 'current-menu-item' );
		$tag->next_tag( 'a' );
		$tag->set_attribute( 'aria-current', 'page' );

		return $tag->get_updated_html();
	},
	10,
	2
);
