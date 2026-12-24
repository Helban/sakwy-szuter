<?php
/**
 * Closes comments.
 *
 * @package DemoShop
 */

namespace DemoShop;

/**
 * A comment keeps the name, the address and the IP of its author for good, and the demo needs
 * none. Closed here, because the WordPress setting covers only pages created later.
 */
final class Closed_Comments {

	/**
	 * Hooks into comments and into the old remote interface, which takes them too.
	 */
	public function register(): void {
		add_filter( 'comments_open', '__return_false', PHP_INT_MAX );
		add_filter( 'pings_open', '__return_false', PHP_INT_MAX );
		add_filter( 'xmlrpc_methods', '__return_empty_array', PHP_INT_MAX );
	}
}
