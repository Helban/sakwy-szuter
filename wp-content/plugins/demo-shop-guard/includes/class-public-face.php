<?php
/**
 * What the demo tells search engines and strangers about itself.
 *
 * @package DemoShop
 */

namespace DemoShop;

use WP_Error;
use WP_REST_Request;

/**
 * Keeps made-up products out of shopping results and account names out of sight.
 */
final class Public_Face {

	/**
	 * Hooks into structured data, the sitemap, author pages and the API.
	 */
	public function register(): void {
		// Search engines show products with a price to people who want to buy, and nobody can buy here.
		add_filter( 'woocommerce_structured_data_product', '__return_empty_array', PHP_INT_MAX );
		add_filter( 'wp_sitemaps_add_provider', static fn ( $provider, string $name ) => 'users' === $name ? false : $provider, 10, 2 );
		add_action( 'template_redirect', $this->hide_author_pages( ... ), 0 );
		add_filter( 'rest_pre_dispatch', $this->hide_accounts( ... ), 10, 3 );
	}

	/**
	 * Answers author pages as if they did not exist: their address is the login name.
	 */
	private function hide_author_pages(): void {
		if ( is_author() ) {
			global $wp_query;

			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			remove_action( 'template_redirect', 'redirect_canonical' );
		}
	}

	/**
	 * Closes the list of accounts to visitors.
	 *
	 * @param mixed           $reply   Answer prepared by somebody else, or null.
	 * @param \WP_REST_Server $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	private function hide_accounts( mixed $reply, \WP_REST_Server $server, WP_REST_Request $request ): mixed {
		if ( is_user_logged_in() || ! str_starts_with( strtolower( $request->get_route() ), '/wp/v2/users' ) ) {
			return $reply;
		}

		return rest_convert_error_to_response( new WP_Error( 'demo_shop_closed', __( 'Lista kont jest zamknięta.', 'demo-shop-guard' ), array( 'status' => 401 ) ) );
	}
}
