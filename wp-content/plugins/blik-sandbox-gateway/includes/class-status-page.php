<?php
/**
 * State of the payment on the thank-you page.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

use WC_Order;

/**
 * Tells the customer whether the payment went through, without reloading the page.
 */
final class Status_Page {

	private const ACTION = 'blik_sandbox_status';
	// The page asks every three seconds; asking faster does not reach Stripe.
	private const ASK_STRIPE_EVERY = 2;

	/**
	 * Works with one checker of payments.
	 *
	 * @param string       $plugin_file  Absolute path of the main plugin file.
	 * @param Confirmation $confirmation Checker of payments.
	 */
	public function __construct( private readonly string $plugin_file, private readonly Confirmation $confirmation ) {}

	/**
	 * Hooks into the thank-you page and the address its script asks.
	 */
	public function register(): void {
		add_action( 'woocommerce_thankyou_' . Gateway::ID, $this->render( ... ), 5 );
		add_action( 'wc_ajax_' . self::ACTION, $this->answer( ... ) );
		add_filter( 'woocommerce_my_account_my_orders_actions', $this->hide_order_buttons( ... ), 10, 2 );
	}

	/**
	 * Draws the current state and, while the bank is silent, starts asking.
	 *
	 * @param int $order_id Order number.
	 */
	private function render( int $order_id ): void {
		$order = wc_get_order( $order_id );
		$state = $this->state_in_order( $order );

		printf( '<p class="blik-status" role="status" data-state="%s">%s</p>', esc_attr( $state ), esc_html( self::message( $state ) ) );

		if ( Confirmation::WAITING === $state ) {
			$this->enqueue_script( $order );
		}
	}

	/**
	 * Takes the buttons from under the order. While the bank is being asked, the customer has just
	 * paid; after a failure the page already has its own button to pay again.
	 *
	 * @param array<string, array<string, string>> $buttons Buttons under the order.
	 * @param WC_Order                             $order   Order.
	 * @return array<string, array<string, string>>
	 */
	private function hide_order_buttons( array $buttons, WC_Order $order ): array {
		return is_order_received_page() && Gateway::ID === $order->get_payment_method() ? array() : $buttons;
	}

	/**
	 * Sends the state to the script. The order key works like a password: only the customer has it.
	 */
	private function answer(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The secret order key authorises the question; a nonce would expire on a cached page.
		$order = wc_get_order( absint( $_GET['order'] ?? 0 ) );
		$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		// phpcs:enable

		if ( ! $order instanceof WC_Order || ! $order->key_is_valid( $key ) || Gateway::ID !== $order->get_payment_method() ) {
			wp_send_json_error( null, 404 );
		}

		$recently_asked = 'blik_sandbox_asked_' . $order->get_id();

		if ( get_transient( $recently_asked ) ) {
			$state = $this->state_in_order( $order );
		} else {
			set_transient( $recently_asked, 1, self::ASK_STRIPE_EVERY );
			$state = $this->confirmation->check( $order );
		}

		wp_send_json_success(
			array(
				'state'   => $state,
				'message' => self::message( $state ),
				'payUrl'  => Confirmation::FAILED === $state ? $order->get_checkout_payment_url() : '',
			)
		);
	}

	/**
	 * State the order is in now, without asking Stripe.
	 *
	 * @param WC_Order $order Order.
	 */
	private function state_in_order( WC_Order $order ): string {
		if ( $order->is_paid() ) {
			return Confirmation::PAID;
		}

		return $order->has_status( 'pending' ) ? Confirmation::WAITING : Confirmation::FAILED;
	}

	/**
	 * Sentence for the customer.
	 *
	 * @param string $state PAID, WAITING or FAILED.
	 */
	private static function message( string $state ): string {
		return match ( $state ) {
			Confirmation::PAID    => __( 'Zapłacone. Testowa płatność BLIK została potwierdzona.', 'blik-sandbox-gateway' ),
			Confirmation::WAITING => __( 'Czekamy na potwierdzenie testowej płatności, zwykle trwa to około 20 sekund. Nie musisz nic robić.', 'blik-sandbox-gateway' ),
			Confirmation::FAILED  => __( 'Płatność nie doszła do skutku.', 'blik-sandbox-gateway' ),
		};
	}

	/**
	 * Loads the script that asks for the state.
	 *
	 * @param WC_Order $order Order.
	 */
	private function enqueue_script( WC_Order $order ): void {
		wp_enqueue_script(
			'blik-status',
			plugins_url( 'assets/status.js', $this->plugin_file ),
			array(),
			(string) filemtime( plugin_dir_path( $this->plugin_file ) . 'assets/status.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$address = add_query_arg(
			array(
				'order' => $order->get_id(),
				'key'   => $order->get_order_key(),
			),
			\WC_AJAX::get_endpoint( self::ACTION )
		);

		wp_add_inline_script(
			'blik-status',
			'window.blikStatus = ' . wp_json_encode(
				array(
					'address'  => $address,
					'payAgain' => __( 'Zapłać jeszcze raz', 'blik-sandbox-gateway' ),
				)
			) . ';',
			'before'
		);
	}
}
