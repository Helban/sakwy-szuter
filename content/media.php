<?php
/**
 * Pictures for the seed scripts.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

/**
 * Puts a photo in the media library once.
 *
 * @param string $name Name of the file without its extension.
 * @param string $alt  What the photo shows.
 * @param string $dir  Folder next to this file.
 * @param string $type Extension of the file.
 */
function szuter_photo_id( string $name, string $alt, string $dir = 'photos', string $type = 'webp' ): int {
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
	$photo  = file_get_contents( __DIR__ . "/$dir/$name.$type" );
	$upload = wp_upload_bits( "$name.$type", null, $photo );

	if ( $upload['error'] ) {
		WP_CLI::error( "$name: {$upload['error']}" );
	}

	$photo_id = wp_insert_attachment(
		array(
			'post_title'     => $name,
			'post_mime_type' => "image/$type",
		),
		$upload['file']
	);

	wp_update_attachment_metadata( $photo_id, wp_generate_attachment_metadata( $photo_id, $upload['file'] ) );
	update_post_meta( $photo_id, '_wp_attachment_image_alt', $alt );

	return $photo_id;
}
