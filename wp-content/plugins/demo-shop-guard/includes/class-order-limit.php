<?php
/**
 * Keeps strangers from flooding the demo shop with orders.
 *
 * @package DemoShop
 */

namespace DemoShop;

use WP_Error;
use WP_REST_Request;

/**
 * Counts orders from one connection and from everybody, by the clock hour.
 */
final class Order_Limit {

	public const MOST_PER_CONNECTION = 6;
	// Robots use many connections at once.
	public const MOST_FROM_EVERYBODY = 60;
	public const MOST_PIECES         = 5;

	private const LOCK         = 'demo_shop_order_limit';
	private const LOCK_SECONDS = 5;

	/**
	 * Hooks into every way of placing an order or paying for one.
	 */
	public function register(): void {
		// Last, so that a form with mistakes does not use up the limit.
		add_action( 'woocommerce_after_checkout_validation', $this->check_order_form( ... ), PHP_INT_MAX, 2 );
		add_action( 'woocommerce_before_pay_action', $this->check_repeated_payment( ... ) );
		add_action( 'woocommerce_check_cart_items', $this->check_quantities( ... ) );
		add_filter( 'rest_pre_dispatch', $this->close_api_checkout( ... ), 10, 3 );
	}

	/**
	 * Refuses an order over the limit.
	 *
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 * @param WP_Error             $errors     Mistakes shown above the form.
	 */
	private function check_order_form( array $order_form, WP_Error $errors ): void {
		if ( ! $errors->has_errors() && 0 === wc_notice_count( 'error' ) && ! $this->admit() ) {
			$errors->add( 'demo_shop_limit', self::refusal() );
		}
	}

	/**
	 * Paying again for the same order also reaches the payment company, so it counts too.
	 */
	private function check_repeated_payment(): void {
		if ( self::will_be_sent_back() ) {
			return;
		}

		if ( ! $this->admit() ) {
			wc_add_notice( self::refusal(), 'error' );
		}
	}

	/**
	 * Whether WooCommerce is about to refuse the form for paying again. It checks consent and the
	 * payment fields only after its last hook, and a mistyped code should not use up the limit.
	 */
	private static function will_be_sent_back(): bool {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce checked the nonce before its hook.
		$lacks_consent = ! empty( $_POST['terms-field'] ) && empty( $_POST['terms'] );
		$method        = sanitize_text_field( wp_unslash( $_POST['payment_method'] ?? '' ) );
		// phpcs:enable
		$gateway = WC()->payment_gateways()->get_available_payment_gateways()[ $method ] ?? null;

		if ( $lacks_consent || ! $gateway ) {
			return true;
		}

		// The payment method speaks through notices. WooCommerce will ask it again, so these go away.
		$notices = wc_get_notices();
		$gateway->validate_fields();
		$has_mistakes = wc_notice_count( 'error' ) > 0;
		wc_set_notices( $notices );

		return $has_mistakes;
	}

	/**
	 * Refuses a cart that would empty the shelf.
	 */
	private function check_quantities(): void {
		$pieces = array();

		foreach ( WC()->cart->get_cart() as $cart_item ) {
			// Colours and sizes of one bag count together.
			$pieces[ $cart_item['product_id'] ] = ( $pieces[ $cart_item['product_id'] ] ?? 0 ) + $cart_item['quantity'];
		}

		foreach ( $pieces as $product_id => $quantity ) {
			if ( $quantity > self::MOST_PIECES ) {
				/* translators: 1: most pieces allowed, 2: product name. */
				$refusal = __( 'W sklepie pokazowym można zamówić najwyżej %1$d szt. jednego produktu. Zmniejsz liczbę: %2$s.', 'demo-shop-guard' );
				wc_add_notice( sprintf( $refusal, self::MOST_PIECES, get_the_title( $product_id ) ), 'error' );
			}
		}
	}

	/**
	 * Lets visitors change nothing through the shop's APIs but the cart. WooCommerce has several
	 * checkouts there and adds new ones, none of which knows about the limit. Requests sent in a
	 * batch come through here one by one, so the batch itself stays open: the product page adds to
	 * the cart with it.
	 *
	 * @param mixed           $reply   Answer prepared by somebody else, or null.
	 * @param \WP_REST_Server $server  Server.
	 * @param WP_REST_Request $request Request.
	 * @return mixed
	 */
	private function close_api_checkout( mixed $reply, \WP_REST_Server $server, WP_REST_Request $request ): mixed {
		$route        = strtolower( $request->get_route() );
		$is_shop_api  = str_starts_with( $route, '/wc/' );
		$only_reads   = in_array( $request->get_method(), array( 'GET', 'HEAD', 'OPTIONS' ), true ) && ! str_contains( $route, '/checkout' );
		$changes_cart = 1 === preg_match( '#^/wc/store(/v\d+)?/(cart|batch)\b#', $route );

		if ( ! $is_shop_api || $only_reads || $changes_cart || current_user_can( 'edit_shop_orders' ) ) {
			return $reply;
		}

		$refusal = __( 'Zamówienie w sklepie pokazowym można złożyć tylko przez stronę kasy.', 'demo-shop-guard' );

		// A ready answer, because WordPress fails on an error object when the request came in a batch.
		return rest_convert_error_to_response( new WP_Error( 'demo_shop_closed', $refusal, array( 'status' => 403 ) ) );
	}

	/**
	 * Counts an order in, unless there were too many. One order at a time: otherwise forty sent
	 * at once would all read the counter before any of them raised it.
	 */
	private function admit(): bool {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no lock of its own.
		if ( '1' !== $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', self::LOCK, self::LOCK_SECONDS ) ) ) {
			return false;
		}

		try {
			return $this->count_in();
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', self::LOCK ) );
		}
		// phpcs:enable
	}

	/**
	 * Reads and raises both counters.
	 */
	private function count_in(): bool {
		// A key for each clock hour: a counter renewed with every order would never run out.
		$hour            = gmdate( 'YmdH' );
		$connection_key  = 'demo_shop_from_' . wp_hash( self::connection() . $hour );
		$everybody_key   = 'demo_shop_all_' . $hour;
		$from_connection = (int) get_transient( $connection_key );
		$from_everybody  = (int) get_transient( $everybody_key );

		if ( $from_connection >= self::MOST_PER_CONNECTION || $from_everybody >= self::MOST_FROM_EVERYBODY ) {
			return false;
		}

		set_transient( $connection_key, $from_connection + 1, HOUR_IN_SECONDS );
		set_transient( $everybody_key, $from_everybody + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * What one subscriber keeps: the whole IPv4 address, or the first half of an IPv6 one, whose
	 * other half a device changes at will.
	 */
	private static function connection(): string {
		// Only the address of the connection itself: headers such as X-Forwarded-For are typed by the sender.
		$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );

		return filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 )
			? bin2hex( substr( (string) inet_pton( $address ), 0, 8 ) )
			: $address;
	}

	/**
	 * Sentence for a visitor over the limit.
	 */
	private static function refusal(): string {
		return __( 'To sklep pokazowy i przyjmuje tylko kilka zamówień na godzinę. Spróbuj ponownie za godzinę.', 'demo-shop-guard' );
	}
}
