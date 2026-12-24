<?php
/**
 * The order form, cut down to what a Polish shop needs.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

/**
 * Chooses the fields. A parcel locker needs no home address, so with that delivery the address
 * is neither asked for nor kept.
 */
final class Form_Fields {

	private const ADDRESS_FIELDS = array( 'billing_address_1', 'billing_postcode', 'billing_city' );

	/**
	 * Hooks into the order form.
	 */
	public function register(): void {
		// The script of the form copies names from here, over those set by the next filter.
		add_filter( 'woocommerce_default_address_fields', $this->shorten_address( ... ) );
		add_filter( 'woocommerce_checkout_fields', $this->arrange( ... ) );
		add_filter( 'woocommerce_checkout_posted_data', $this->forget_unused_address( ... ) );
		add_action( 'woocommerce_after_checkout_validation', $this->check_phone( ... ), 10, 2 );
		add_filter( 'woocommerce_order_button_text', static fn (): string => __( 'Zamawiam z obowiązkiem zapłaty', 'polish-checkout' ) );
		add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
		add_filter( 'gettext_woocommerce', $this->reword( ... ), 10, 2 );
		// Mistakes would name "Płatność E-mail" instead of the label the customer sees.
		add_filter( 'gettext_with_context_woocommerce', static fn ( string $translation, string $original ): string => 'Billing %s' === $original ? '%s' : $translation, 10, 2 );
	}

	/**
	 * Changes headings that make sense only where a bill is paid with a card.
	 *
	 * @param string $translation Polish text.
	 * @param string $original    English text.
	 */
	private function reword( string $translation, string $original ): string {
		if ( is_admin() ) {
			return $translation;
		}

		return match ( $original ) {
			'Billing details', 'Billing &amp; Shipping' => __( 'Twoje dane', 'polish-checkout' ),
			// The same words head the address in mail to the owner, where it is somebody else's.
			'Billing address' => did_action( 'woocommerce_order_details_after_order_table' ) ? __( 'Twoje dane', 'polish-checkout' ) : $translation,
			'terms and conditions' => __( 'regulamin', 'polish-checkout' ),
			'Filter products'     => __( 'Filtry', 'polish-checkout' ),
			'Shipping:'           => __( 'Dostawa:', 'polish-checkout' ),
			'Proceed to checkout' => __( 'Przejdź do kasy', 'polish-checkout' ),
			default               => $translation,
		};
	}

	/**
	 * Drops the parts of an address nobody in Poland fills in.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields of any address.
	 * @return array<string, array<string, mixed>>
	 */
	private function shorten_address( array $fields ): array {
		unset( $fields['company'], $fields['address_2'], $fields['state'] );

		$fields['address_1']['label']       = __( 'Ulica i numer', 'polish-checkout' );
		$fields['address_1']['placeholder'] = '';

		return $fields;
	}

	/**
	 * Order, labels and keyboard types of the fields.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $fields Fields by section.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function arrange( array $fields ): array {
		$billing = $fields['billing'];

		$billing['billing_email']                         = array_merge(
			$billing['billing_email'],
			array(
				'priority' => 5,
				'label'    => __( 'E-mail', 'polish-checkout' ),
			)
		);
		$billing['billing_phone']                         = array_merge(
			$billing['billing_phone'],
			array(
				'priority'          => 30,
				'required'          => true,
				'label'             => __( 'Numer telefonu', 'polish-checkout' ),
				'description'       => __( 'Kurier albo paczkomat wyśle na niego SMS.', 'polish-checkout' ),
				'custom_attributes' => array( 'inputmode' => 'tel' ),
			)
		);
		$billing['billing_postcode']['custom_attributes'] = array( 'inputmode' => 'numeric' );

		// The shop sells in Poland only: the country has to reach the server, but there is nothing to choose.
		$billing['billing_country']['class'][] = 'only-poland';

		foreach ( self::ADDRESS_FIELDS as $name ) {
			$billing[ $name ]['class'][] = 'only-courier';

			if ( $this->is_sent_to_locker() ) {
				$billing[ $name ]['required'] = false;
				$billing[ $name ]['validate'] = array();
			}
		}

		$fields['billing'] = $billing;

		return $fields;
	}

	/**
	 * Drops an address typed before the customer changed the delivery to a locker.
	 *
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 * @return array<string, mixed>
	 */
	private function forget_unused_address( array $order_form ): array {
		if ( Locker_Shipping::is_among( $order_form['shipping_method'] ?? null ) ) {
			foreach ( self::ADDRESS_FIELDS as $name ) {
				$order_form[ $name ] = '';
				// WooCommerce has already copied the address as the one to send to.
				$order_form[ str_replace( 'billing_', 'shipping_', $name ) ] = '';
			}
		}

		return $order_form;
	}

	/**
	 * Polish numbers have nine digits, with or without the country code.
	 *
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 * @param \WP_Error            $errors     Mistakes shown above the form.
	 */
	private function check_phone( array $order_form, \WP_Error $errors ): void {
		$phone = (string) ( $order_form['billing_phone'] ?? '' );

		if ( '' !== $phone && ! preg_match( '/^(\+?48)?\d{9}$/', preg_replace( '/[\s()-]+/', '', $phone ) ) ) {
			$errors->add( 'billing_phone_validation', __( 'Numer telefonu powinien mieć 9 cyfr.', 'polish-checkout' ), array( 'id' => 'billing_phone' ) );
		}
	}

	/**
	 * Whether this request carries an order to a locker. A form that is only being drawn keeps the
	 * address marked as required: the customer sees it only after choosing the courier.
	 */
	private function is_sent_to_locker(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Decides which fields are required; WooCommerce checks the nonce before it saves anything.
		$rates = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['shipping_method'] ?? array() ) );

		return Locker_Shipping::is_among( $rates );
	}
}
