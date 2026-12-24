<?php
/**
 * Styles, scripts and fonts: each page gets only what it uses.
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

// The classic cart and checkout are styled by the theme from scratch.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

// Room for all styles of one page: by default WordPress stops at 40 kB and links the rest.
add_filter( 'styles_inline_size_limit', static fn (): int => 120 * KB_IN_BYTES );

/**
 * Loads a stylesheet of the theme, printed inside the page instead of blocking the first paint.
 *
 * @param string $name File name without its extension.
 */
function szuter_enqueue_style( string $name ): void {
	$file = get_theme_file_path( "assets/css/$name.css" );

	wp_enqueue_style( "szuter-$name", get_theme_file_uri( "assets/css/$name.css" ), array(), (string) filemtime( $file ) );
	wp_style_add_data( "szuter-$name", 'path', $file );
}

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'szuter', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
		wp_style_add_data( 'szuter', 'path', get_theme_file_path( 'style.css' ) );
		array_map( 'szuter_enqueue_style', array( 'header-footer', 'mini-cart' ) );

		if ( is_front_page() ) {
			array_map( 'szuter_enqueue_style', array( 'front', 'packed-bike' ) );
			wp_enqueue_script_module(
				'szuter-packed-bike',
				get_theme_file_uri( 'assets/js/packed-bike.js' ),
				array(),
				(string) filemtime( get_theme_file_path( 'assets/js/packed-bike.js' ) )
			);
		}
		if ( is_front_page() || is_shop() || is_product_taxonomy() || is_search() ) {
			szuter_enqueue_style( 'list' );
		}
		if ( is_product() ) {
			array_map( 'szuter_enqueue_style', array( 'product', 'gallery' ) );
			wp_enqueue_script_module(
				'szuter-colour-photo',
				get_theme_file_uri( 'assets/js/colour-photo.js' ),
				array(),
				(string) filemtime( get_theme_file_path( 'assets/js/colour-photo.js' ) )
			);
		}
		if ( is_cart() ) {
			szuter_enqueue_style( 'cart' );
			wp_enqueue_script(
				'szuter-cart',
				get_theme_file_uri( 'assets/js/cart.js' ),
				array( 'wc-cart' ),
				(string) filemtime( get_theme_file_path( 'assets/js/cart.js' ) ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
		if ( is_page() || is_404() ) {
			szuter_enqueue_style( 'pages' );
		}
		if ( is_checkout() ) {
			array_map( 'szuter_enqueue_style', array( 'checkout-fields', 'checkout', 'order' ) );
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// A searchable list of countries, for a shop that sends to one.
		wp_dequeue_script( 'selectWoo' );
		wp_dequeue_style( 'select2' );
		// Styles of the classic pages, which the theme draws from scratch.
		wp_dequeue_style( 'woocommerce-blocktheme' );

		if ( ! is_cart() && ! is_checkout() ) {
			// Only the classic cart and checkout need them, and they bring jQuery along.
			array_map( 'wp_dequeue_script', array( 'woocommerce', 'wc-add-to-cart', 'wc-cart-fragments', 'wc-single-product' ) );
		}
	},
	100
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		// WooCommerce links a dozen small files. With a path set, WordPress prints them inside the
		// page, and a phone shows the photo without waiting for each of them.
		foreach ( wp_styles()->registered as $handle => $style ) {
			$in_plugin = strstr( (string) $style->src, '/plugins/woocommerce/assets/client/blocks/' );

			if ( false !== $in_plugin && ! wp_styles()->get_data( $handle, 'path' ) ) {
				wp_style_add_data( $handle, 'path', WP_CONTENT_DIR . strtok( $in_plugin, '?' ) );
			}
		}
	},
	PHP_INT_MAX
);

add_action(
	'wp_default_scripts',
	static function ( WP_Scripts $scripts ): void {
		// jQuery without the layer for scripts older than any used here.
		if ( ! is_admin() && isset( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
		}
	}
);

add_action(
	'init',
	static function (): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
	}
);

add_action(
	'wp_head',
	static function (): void {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/overpass.woff2' ) )
		);
		echo '<meta name="theme-color" content="#1d2b22">' . "\n";
	},
	1
);
