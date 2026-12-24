<?php
/**
 * Wires the plugin's parts to WooCommerce hooks.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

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
		add_filter( 'woocommerce_payment_gateways', self::add_gateway( ... ) );

		$confirmation = new Confirmation();
		$confirmation->register();
		( new Status_Page( $this->plugin_file, $confirmation ) )->register();
	}

	/**
	 * Adds BLIK to the payment methods.
	 *
	 * @param array<int, string|object> $gateways Payment methods.
	 * @return array<int, string|object>
	 */
	private static function add_gateway( array $gateways ): array {
		$gateways[] = Gateway::class;

		return $gateways;
	}
}
