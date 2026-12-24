<?php
/**
 * Limits and data protection of the public demo.
 *
 * @package SakwySzuter
 */

use BlikSandbox\Gateway;
use DemoShop\Data_Retention;
use DemoShop\Mail_Trap;
use DemoShop\Order_Limit;

/**
 * Strangers can order here, so nothing may leave and nothing may stay.
 */
final class Test_Demo_Limits extends Shop_Test_Case {

	/**
	 * Sends correct order forms from one address.
	 *
	 * @param int    $how_many Number of forms.
	 * @param string $address  Address of the connection.
	 * @return bool Whether the last one was accepted.
	 */
	private function send_forms( int $how_many, string $address = '203.0.113.5' ): bool {
		$_SERVER['REMOTE_ADDR'] = $address;
		$errors                 = new WP_Error();

		for ( $sent = 0; $sent < $how_many; $sent++ ) {
			$errors = $this->validate( array(), new WP_Error() );
		}

		return ! $errors->has_errors();
	}

	public function test_orders_up_to_the_limit_are_accepted(): void {
		$this->assertTrue( $this->send_forms( Order_Limit::MOST_PER_CONNECTION ) );
	}

	public function test_order_over_the_limit_is_refused(): void {
		$this->assertFalse( $this->send_forms( Order_Limit::MOST_PER_CONNECTION + 1 ) );
	}

	public function test_limit_of_one_connection_does_not_stop_another(): void {
		$this->send_forms( Order_Limit::MOST_PER_CONNECTION + 1 );

		$this->assertTrue( $this->send_forms( 1, '203.0.113.6' ) );
	}

	public function test_device_changing_its_ipv6_address_is_still_one_connection(): void {
		$this->send_forms( Order_Limit::MOST_PER_CONNECTION, '2001:db8:1:2::1' );

		$this->assertFalse( $this->send_forms( 1, '2001:db8:1:2:ffff::9' ) );
	}

	public function test_everybody_together_has_a_limit_too(): void {
		for ( $visitor = 0; $visitor < Order_Limit::MOST_FROM_EVERYBODY; $visitor++ ) {
			$this->send_forms( 1, "198.51.100.$visitor" );
		}

		$this->assertFalse( $this->send_forms( 1, '203.0.113.6' ) );
	}

	public function test_form_with_a_mistake_does_not_use_up_the_limit(): void {
		for ( $attempt = 0; $attempt <= Order_Limit::MOST_PER_CONNECTION; $attempt++ ) {
			$this->validate( array(), new WP_Error( 'billing_email', 'Brak adresu.' ) );
		}

		$this->assertTrue( $this->send_forms( 1 ) );
	}

	/**
	 * Sends the form for paying again until the limit would be over, then once more.
	 *
	 * @dataProvider repeated_payments
	 *
	 * @param array<string, string> $form     Values sent by the browser.
	 * @param int                   $refusals Expected refusals.
	 */
	public function test_only_correct_repeated_payments_use_up_the_limit( array $form, int $refusals ): void {
		add_filter( 'woocommerce_available_payment_gateways', static fn (): array => array( 'blik_sandbox' => new Gateway() ) );
		$_POST = $form;

		for ( $sent = 0; $sent <= Order_Limit::MOST_PER_CONNECTION; $sent++ ) {
			do_action( 'woocommerce_before_pay_action', $this->create_order() );
		}

		$this->assertSame( $refusals, wc_notice_count( 'error' ) );
	}

	/**
	 * Forms for paying again.
	 *
	 * @return array<string, array{array<string, string>, int}>
	 */
	public static function repeated_payments(): array {
		$code = array(
			'payment_method' => 'blik_sandbox',
			'blik_code'      => '123456',
		);

		return array(
			'correct code'      => array( $code, 1 ),
			'mistyped code'     => array( array( 'blik_code' => '12' ) + $code, 0 ),
			'no consent'        => array( $code + array( 'terms-field' => '1' ), 0 ),
			'no payment chosen' => array( array(), 0 ),
		);
	}

	public function test_wrong_blik_code_does_not_use_up_the_limit(): void {
		wc_add_notice( 'Kod BLIK ma sześć cyfr.', 'error' );
		$this->send_forms( Order_Limit::MOST_PER_CONNECTION + 1 );
		wc_clear_notices();

		$this->assertTrue( $this->send_forms( 1 ) );
	}

	/**
	 * Checks the number of pieces in the cart.
	 *
	 * @dataProvider quantities
	 *
	 * @param int $pieces   Pieces of one product.
	 * @param int $mistakes Expected number of messages.
	 */
	public function test_nobody_can_empty_the_shelf( int $pieces, int $mistakes ): void {
		$product = current( $this->create_order()->get_items() )->get_product();
		WC()->cart->add_to_cart( $product->get_id(), $pieces );
		wc_clear_notices();

		do_action( 'woocommerce_check_cart_items' );

		$this->assertSame( $mistakes, wc_notice_count( 'error' ) );
	}

	/**
	 * Numbers around the limit.
	 *
	 * @return array<string, array{int, int}>
	 */
	public static function quantities(): array {
		return array(
			'most allowed' => array( Order_Limit::MOST_PIECES, 0 ),
			'one too many' => array( Order_Limit::MOST_PIECES + 1, 1 ),
		);
	}

	public function test_colours_of_one_bag_count_together(): void {
		$product = current( $this->create_order()->get_items() )->get_product();
		WC()->cart->add_to_cart( $product->get_id(), 3, 0, array(), array( 'colour' => 'orange' ) );
		WC()->cart->add_to_cart( $product->get_id(), 3, 0, array(), array( 'colour' => 'olive' ) );
		wc_clear_notices();

		do_action( 'woocommerce_check_cart_items' );

		$this->assertSame( 1, wc_notice_count( 'error' ) );
	}

	public function test_shared_link_carries_no_price(): void {
		$tags = apply_filters(
			'woocommerce_open_graph_tags',
			array(
				array( 'og:title' => 'Torba' ),
				array(
					'product:price:amount'   => '219',
					'product:price:currency' => 'PLN',
				),
			),
			null
		);

		$this->assertSame( array( array( 'og:title' => 'Torba' ), array() ), $tags );
	}

	public function test_comments_are_closed_also_where_the_page_allows_them(): void {
		$post_id = self::factory()->post->create( array( 'comment_status' => 'open' ) );

		$this->assertFalse( comments_open( $post_id ) );
	}

	public function test_visitors_cannot_list_accounts(): void {
		wp_set_current_user( 0 );

		$this->assertSame( 401, rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/users' ) )->get_status() );
	}

	public function test_made_up_products_are_not_offered_to_search_engines(): void {
		$product = current( $this->create_order()->get_items() )->get_product();

		WC()->structured_data->generate_product_data( $product );

		$this->assertNotContains( 'Product', array_column( WC()->structured_data->get_data(), '@type' ) );
	}

	public function test_abandoned_form_disappears_after_a_day(): void {
		global $wpdb;

		$row = array(
			'session_key'   => 'guest',
			'session_value' => 'a:0:{}',
		);
		$wpdb->insert( "{$wpdb->prefix}woocommerce_sessions", $row + array( 'session_expiry' => time() - 60 ) );

		do_action( Data_Retention::HOOK );

		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}woocommerce_sessions WHERE session_key = 'guest'" ) );
		$this->assertSame( Data_Retention::KEEP_FOR, apply_filters( 'wc_session_expiration', 0 ) );
	}

	/**
	 * Checks an address of the API.
	 *
	 * @dataProvider api_addresses
	 *
	 * @param string $route     Address.
	 * @param bool   $is_closed Whether the demo closes it.
	 */
	public function test_api_takes_no_orders( string $route, bool $is_closed ): void {
		$status = rest_do_request( new WP_REST_Request( 'POST', $route ) )->get_status();

		$this->assertSame( $is_closed, 403 === $status );
	}

	/**
	 * Addresses of the shop API.
	 *
	 * @return array<string, array{string, bool}>
	 */
	public static function api_addresses(): array {
		return array(
			'checkout'             => array( '/wc/store/v1/checkout', true ),
			'checkout, no version' => array( '/wc/store/checkout', true ),
			'paying for an order'  => array( '/wc/store/v1/checkout/12', true ),
			'for shopping agents'  => array( '/wc/ucp/v1/checkout-sessions', true ),
			'cart of an agent'     => array( '/wc/ucp/v1/carts', true ),
			'cart'                 => array( '/wc/store/v1/cart/add-item', false ),
		);
	}

	public function test_api_takes_no_orders_hidden_in_a_batch(): void {
		add_filter( 'woocommerce_store_api_disable_nonce_check', '__return_true' );
		$batch = new WP_REST_Request( 'POST', '/wc/store/v1/batch' );
		$batch->set_header( 'content-type', 'application/json' );
		$batch->set_body(
			wp_json_encode(
				array(
					'requests' => array(
						array(
							'method' => 'POST',
							'path'   => '/wc/store/v1/checkout',
						),
					),
				)
			)
		);

		$replies = rest_do_request( $batch )->get_data();

		$this->assertSame( 403, $replies['responses'][0]['status'] ?? $replies );
	}

	public function test_no_mail_leaves_the_site(): void {
		reset_phpmailer_instance();

		$this->assertTrue( wp_mail( 'ktos@example.org', 'Temat', 'Treść' ) );
		$this->assertFalse( tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_confirmation_is_kept_with_the_order(): void {
		$order = $this->create_order();

		WC()->mailer()->get_emails()['WC_Email_Customer_Processing_Order']->trigger( $order->get_id() );

		$mail = wc_get_order( $order->get_id() )->get_meta( Mail_Trap::META_KEY );

		$this->assertStringContainsString( '#' . $order->get_order_number(), $mail['body'] );
	}

	public function test_connection_is_not_written_down(): void {
		$order = $this->create_order(
			array(
				'customer_ip_address' => '203.0.113.5',
				'customer_user_agent' => 'Browser',
			)
		);

		do_action( 'woocommerce_checkout_create_order', $order, array() );

		$this->assertSame( '', $order->get_customer_ip_address() . $order->get_customer_user_agent() );
	}

	/**
	 * Order placed some time ago.
	 *
	 * @param int $age Seconds since the order.
	 */
	private function create_order_from_the_past( int $age ): WC_Order {
		$order = $this->create_order( array( 'date_created' => time() - $age ) );
		$order->update_status( 'processing' );

		return $order;
	}

	public function test_order_disappears_after_a_day(): void {
		$old   = $this->create_order_from_the_past( Data_Retention::KEEP_FOR + 60 );
		$fresh = $this->create_order_from_the_past( Data_Retention::KEEP_FOR - 60 );

		do_action( Data_Retention::HOOK );

		$this->assertFalse( wc_get_order( $old->get_id() ) );
		$this->assertInstanceOf( WC_Order::class, wc_get_order( $fresh->get_id() ) );
	}

	public function test_deleted_order_leaves_no_trace_of_the_customer(): void {
		global $wpdb;

		$order = $this->create_order_from_the_past( Data_Retention::KEEP_FOR + 60 );
		\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::sync_order( $order->get_id() );
		$this->assertSame( '1', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_customer_lookup WHERE email = 'jan@example.com'" ) );

		do_action( Data_Retention::HOOK );

		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_customer_lookup" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_order_addresses" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders_meta" ) );
		$this->assertSame( '0', $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_type = 'order_note'" ) );
	}

	public function test_products_return_once_after_an_hour(): void {
		$order   = $this->create_order_from_the_past( Data_Retention::BACK_ON_SHELF_AFTER + 60 );
		$product = current( $order->get_items() )->get_product();
		$this->assertSame( 8, wc_get_product( $product->get_id() )->get_stock_quantity() );

		do_action( Data_Retention::HOOK );
		do_action( Data_Retention::HOOK );

		$this->assertSame( 10, wc_get_product( $product->get_id() )->get_stock_quantity() );
	}
}
