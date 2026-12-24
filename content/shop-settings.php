<?php
/**
 * Settings of the shop: country, prices, pages, delivery, payments.
 *
 * For a new shop. Run again, it brings back the settings, delivery prices, payment methods and the
 * three shop pages from this file, over whatever was changed in the dashboard.
 *
 * Run with: wp eval-file shop-settings.php --user=admin
 *
 * @package SakwySzuter
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once __DIR__ . '/media.php';

const SHOP_OPTIONS = array(
	'blogname'                                          => 'Sakwy Szuter',
	'blogdescription'                                   => 'Torby rowerowe na kierownicę, w ramę, pod siodło i na bagażnik',
	'woocommerce_default_country'                       => 'PL',
	'woocommerce_allowed_countries'                     => 'specific',
	'woocommerce_specific_allowed_countries'            => array( 'PL' ),
	'woocommerce_ship_to_countries'                     => '',
	'woocommerce_default_customer_address'              => 'base',
	'woocommerce_currency'                              => 'PLN',
	'woocommerce_currency_pos'                          => 'right_space',
	'woocommerce_price_thousand_sep'                    => ' ',
	'woocommerce_price_decimal_sep'                     => ',',
	'woocommerce_price_num_decimals'                    => '2',
	'woocommerce_calc_taxes'                            => 'yes',
	'woocommerce_prices_include_tax'                    => 'yes',
	'woocommerce_tax_display_shop'                      => 'incl',
	'woocommerce_tax_display_cart'                      => 'incl',
	'woocommerce_enable_guest_checkout'                 => 'yes',
	'woocommerce_enable_checkout_login_reminder'        => 'no',
	'woocommerce_enable_signup_and_login_from_checkout' => 'no',
	'woocommerce_enable_myaccount_registration'         => 'no',
	'woocommerce_checkout_phone_field'                  => 'required',
	'woocommerce_checkout_company_field'                => 'hidden',
	'woocommerce_checkout_address_2_field'              => 'hidden',
	'woocommerce_enable_order_comments'                 => 'no',
	'woocommerce_checkout_privacy_policy_text'          => 'Co robimy z danymi, opisuje [privacy_policy].',
	'woocommerce_checkout_terms_and_conditions_checkbox_text' => 'Znam i akceptuję [terms]',
	'woocommerce_enable_reviews'                        => 'no',
	'woocommerce_enable_coupons'                        => 'no',
	'woocommerce_ship_to_destination'                   => 'billing_only',
	'woocommerce_stock_format'                          => 'low_amount',
	'woocommerce_manage_stock'                          => 'yes',
	'woocommerce_hold_stock_minutes'                    => '60',
	'woocommerce_coming_soon'                           => 'no',
	'woocommerce_allow_tracking'                        => 'no',
	'woocommerce_show_marketplace_suggestions'          => 'no',
	'woocommerce_feature_order_attribution_enabled'     => 'no',
	'woocommerce_custom_orders_table_enabled'           => 'yes',
	'users_can_register'                                => '0',
	'default_comment_status'                            => 'closed',
	'default_ping_status'                               => 'closed',
	'timezone_string'                                   => 'Europe/Warsaw',
	'date_format'                                       => 'j F Y',
	'time_format'                                       => 'H:i',
	'permalink_structure'                               => '/%postname%/',
	'woocommerce_permalinks'                            => array(
		'product_base'  => 'produkt',
		'category_base' => 'kategoria',
	),
);

const SHOP_PAGES = array(
	'cart'     => array(
		'title'   => 'Koszyk',
		'content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
	),
	'checkout' => array(
		'title'   => 'Kasa',
		'content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
	),
	'shop'     => array(
		'title'   => 'Wszystkie torby',
		'slug'    => 'sklep',
		'excerpt' => 'Torby na kierownicę, w ramę, pod siodło i na bagażnik. Wybierz miejsce na rowerze, pojemność i kolor.',
		'content' => '',
	),
);

/**
 * Creates the pages WooCommerce sends customers to. The classic cart and checkout: they arrive
 * as ready HTML, which a phone shows sooner than the block versions.
 */
function szuter_set_up_pages(): void {
	foreach ( SHOP_PAGES as $name => $page ) {
		$page_id = wp_insert_post(
			array(
				'ID'           => (int) get_option( "woocommerce_{$name}_page_id" ),
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $page['title'],
				'post_name'    => $page['slug'] ?? sanitize_title( $page['title'] ),
				'post_content' => $page['content'],
				'post_excerpt' => $page['excerpt'] ?? '',
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			WP_CLI::error( $page_id );
		}

		update_option( "woocommerce_{$name}_page_id", $page_id );
	}
}

/**
 * One zone for Poland with a locker and a courier.
 */
function szuter_set_up_delivery(): void {
	foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
		WC_Shipping_Zones::delete_zone( $zone['zone_id'] );
	}

	$zone = new WC_Shipping_Zone();
	$zone->set_zone_name( 'Polska' );
	$zone->add_location( 'PL', 'country' );
	$zone->save();

	$locker_id  = $zone->add_shipping_method( 'parcel_locker' );
	$courier_id = $zone->add_shipping_method( 'home_courier' );

	update_option(
		"woocommerce_parcel_locker_{$locker_id}_settings",
		array(
			'title'     => 'Paczkomat',
			'cost'      => '13.99',
			'free_from' => '300',
		)
	);
	update_option(
		"woocommerce_home_courier_{$courier_id}_settings",
		array(
			'title'     => 'Kurier',
			'cost'      => '17.99',
			'free_from' => '300',
		)
	);
}

/**
 * Test BLIK, and cash on delivery as the way that works when Stripe does not answer.
 */
function szuter_set_up_payments(): void {
	update_option(
		'woocommerce_blik_sandbox_settings',
		array(
			'enabled' => 'yes',
			'title'   => 'BLIK',
		)
	);
	update_option(
		'woocommerce_cod_settings',
		array(
			'enabled'            => 'yes',
			'title'              => 'Płatność przy odbiorze',
			'description'        => 'Zapłacisz kurierowi albo w paczkomacie. Tu tylko na niby.',
			'instructions'       => '',
			'enable_for_methods' => array(),
			'enable_for_virtual' => 'no',
		)
	);
	update_option(
		'woocommerce_gateway_order',
		array(
			'blik_sandbox' => 0,
			'cod'          => 1,
		)
	);
}

/**
 * The basic Polish VAT rate, added once.
 */
function szuter_set_up_vat(): void {
	if ( ! WC_Tax::find_rates( array( 'country' => 'PL' ) ) ) {
		WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => 'PL',
				'tax_rate_state'    => '',
				'tax_rate'          => '23',
				'tax_rate_name'     => 'VAT',
				'tax_rate_priority' => 1,
				'tax_rate_compound' => 0,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 0,
				'tax_rate_class'    => '',
			)
		);
	}
}

array_map( 'update_option', array_keys( SHOP_OPTIONS ), SHOP_OPTIONS );

// WordPress and WooCommerce install an example post and pages this shop has its own versions of.
foreach ( array( 'hello-world', 'witaj-swiecie', 'sample-page', 'przykladowa-strona', 'privacy-policy', 'refund_returns', 'my-account' ) as $szuter_example ) {
	$szuter_posts = get_posts(
		array(
			'name'        => $szuter_example,
			'post_type'   => array( 'post', 'page' ),
			'post_status' => 'any',
		)
	);
	array_map( 'wp_delete_post', array_column( $szuter_posts, 'ID' ), array_fill( 0, count( $szuter_posts ), true ) );
}

wp_update_term(
	(int) get_option( 'default_product_cat' ),
	'product_cat',
	array(
		'name' => 'Bez kategorii',
		'slug' => 'bez-kategorii',
	)
);

update_option( 'site_icon', szuter_photo_id( 'site-icon', 'Sakwy Szuter', '.', 'png' ) );

szuter_set_up_pages();
szuter_set_up_delivery();
szuter_set_up_payments();
szuter_set_up_vat();
flush_rewrite_rules();

WP_CLI::success( 'Shop settings saved.' );
