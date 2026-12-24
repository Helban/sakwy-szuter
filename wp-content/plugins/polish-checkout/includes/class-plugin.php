<?php
/**
 * Wires the plugin's parts to WooCommerce hooks.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

/**
 * Entry point of the plugin.
 */
final class Plugin {

	/**
	 * Remembers the main file, which asset addresses are counted from.
	 *
	 * @param string $plugin_file Absolute path of the main plugin file.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/**
	 * Hooks every part of the plugin.
	 */
	public function register(): void {
		add_filter( 'woocommerce_shipping_methods', self::add_shipping_methods( ... ) );

		( new Form_Fields() )->register();
		( new Delivery_Section() )->register();
		( new Point_Picker( $this->plugin_file, self::points() ) )->register();
		( new Order_Point( self::points() ) )->register();
	}

	/**
	 * The points a customer can choose from.
	 */
	public static function points(): Points {
		return new Points( dirname( __DIR__ ) . '/data/points.json' );
	}

	/**
	 * Adds both deliveries to the methods the owner can put in a shipping zone.
	 *
	 * @param array<string, string> $methods Method identifiers and class names.
	 * @return array<string, string>
	 */
	private static function add_shipping_methods( array $methods ): array {
		$methods[ Locker_Shipping::ID ]  = Locker_Shipping::class;
		$methods[ Courier_Shipping::ID ] = Courier_Shipping::class;

		return $methods;
	}
}
