<?php
/**
 * Wires the plugin's parts to WordPress and WooCommerce hooks.
 *
 * @package DemoShop
 */

namespace DemoShop;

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
		( new Order_Limit() )->register();
		( new Mail_Trap() )->register();
		( new Mail_Preview() )->register();
		( new Data_Retention() )->register();
		( new Closed_Comments() )->register();
		( new Public_Face() )->register();
		( new Notices( $this->plugin_file ) )->register();

		register_deactivation_hook( $this->plugin_file, Data_Retention::stop( ... ) );
	}
}
