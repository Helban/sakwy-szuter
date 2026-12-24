<?php
/**
 * Deletes what visitors typed.
 *
 * @package DemoShop
 */

namespace DemoShop;

use WC_Order;
use WC_Session_Handler;

/**
 * Orders live for a day, an abandoned form a day from the last visit. The connection address and
 * the browser are never written down.
 */
final class Data_Retention {

	public const HOOK     = 'demo_shop_delete_old_data';
	public const KEEP_FOR = DAY_IN_SECONDS;
	// One visitor ordering everything must not close the shop for the others until tomorrow.
	public const BACK_ON_SHELF_AFTER = HOUR_IN_SECONDS;
	private const PER_ROUND          = 100;

	/**
	 * Hooks into saving orders and the hourly schedule.
	 */
	public function register(): void {
		add_action( 'woocommerce_checkout_create_order', $this->leave_out_connection( ... ) );
		add_filter( 'wc_session_expiration', static fn (): int => self::KEEP_FOR );
		// Every visit an hour or more after the last one starts the day anew.
		add_filter( 'wc_session_expiring', static fn (): int => HOUR_IN_SECONDS );
		add_action( 'init', $this->schedule( ... ) );
		add_action( self::HOOK, $this->delete_old_data( ... ) );
	}

	/**
	 * Clears what WooCommerce notes about the connection.
	 *
	 * @param WC_Order $order New order.
	 */
	private function leave_out_connection( WC_Order $order ): void {
		$order->set_customer_ip_address( '' );
		$order->set_customer_user_agent( '' );
	}

	/**
	 * Plans the cleaning. On `init`, so it comes back by itself if somebody clears the schedule.
	 */
	private function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), 'hourly', self::HOOK );
		}
	}

	/**
	 * Stops the cleaning together with the plugin.
	 */
	public static function stop(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Puts the products back on the shelf, then deletes what is old enough.
	 */
	private function delete_old_data(): void {
		array_map( 'wc_maybe_increase_stock_levels', self::orders_older_than( self::BACK_ON_SHELF_AFTER, -1 ) );

		foreach ( self::orders_older_than( self::KEEP_FOR, self::PER_ROUND ) as $order ) {
			$order->delete( true );
		}

		$this->delete_customer_names();
		// WooCommerce does this twice a day, which would keep a typed address half a day longer.
		( new WC_Session_Handler() )->cleanup_sessions();
		// The counters of orders are named after shortened connection addresses.
		delete_expired_transients( true );
	}

	/**
	 * Orders in any state, also those WooCommerce hides.
	 *
	 * @param int $age   Seconds since the order.
	 * @param int $limit Most orders to return, -1 for all.
	 * @return array<int, WC_Order>
	 */
	private static function orders_older_than( int $age, int $limit ): array {
		return wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => array_merge( array_keys( wc_get_order_statuses() ), array( 'trash', 'auto-draft', 'checkout-draft' ) ),
				'date_created' => '<' . ( time() - $age ),
				'limit'        => $limit,
			)
		);
	}

	/**
	 * Deletes the names WooCommerce copies to its reports, once no order needs them.
	 */
	private function delete_customer_names(): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WooCommerce has no function for guests without orders.
		$wpdb->query(
			"DELETE customers FROM {$wpdb->prefix}wc_customer_lookup AS customers
			LEFT JOIN {$wpdb->prefix}wc_order_stats AS orders ON orders.customer_id = customers.customer_id
			WHERE customers.user_id IS NULL AND orders.order_id IS NULL"
		);
	}
}
