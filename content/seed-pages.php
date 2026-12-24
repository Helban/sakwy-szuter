<?php
/**
 * Creates the information pages from the files in pages/. Overwrites what was changed in the dashboard.
 *
 * Run with: wp eval-file seed-pages.php --user=admin
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once __DIR__ . '/media.php';

const SZUTER_PAGES = array(
	'dostawa-i-zwroty'     => array( 'Dostawa i zwroty', 'Ile kosztuje dostawa, kiedy wysyłamy i jak zwrócić torbę.' ),
	'regulamin'            => array( 'Regulamin', 'Zasady sklepu pokazowego: niczego nie sprzedajemy i nie wysyłamy.' ),
	'polityka-prywatnosci' => array( 'Polityka prywatności', 'Co zapisuje sklep pokazowy, po co i kiedy to kasuje.' ),
	'jak-dziala-panel'     => array( 'Panel sklepu od środka', 'Jak właściciel dodaje torbę, zmienia cenę i wysyła zamówienie.' ),
);

/**
 * Text of a page with the addresses of its pictures filled in.
 *
 * @param string $name Name of the file without its extension.
 */
function szuter_page_content( string $name ): string {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	$content = (string) file_get_contents( __DIR__ . "/pages/$name.html" );

	return preg_replace_callback(
		'/\[\[photo:([a-z-]+)\]\]/',
		static fn ( array $found ): string => (string) wp_get_attachment_url( szuter_photo_id( $found[1], '', 'panel' ) ),
		$content
	);
}

foreach ( SZUTER_PAGES as $szuter_slug => list( $szuter_title, $szuter_excerpt ) ) {
	$szuter_known   = get_page_by_path( $szuter_slug );
	$szuter_page_id = wp_insert_post(
		wp_slash(
			array(
				'ID'           => $szuter_known->ID ?? 0,
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $szuter_slug,
				'post_title'   => $szuter_title,
				'post_excerpt' => $szuter_excerpt,
				'post_content' => szuter_page_content( $szuter_slug ),
			)
		),
		true
	);

	if ( is_wp_error( $szuter_page_id ) ) {
		WP_CLI::error( $szuter_page_id );
	}
}

update_option( 'wp_page_for_privacy_policy', get_page_by_path( 'polityka-prywatnosci' )->ID );
update_option( 'woocommerce_terms_page_id', get_page_by_path( 'regulamin' )->ID );

WP_CLI::success( count( SZUTER_PAGES ) . ' pages saved.' );
