<?php
/**
 * Shows the customer the mail that was not sent.
 *
 * @package DemoShop
 */

namespace DemoShop;

use WC_Order;

/**
 * A link on the thank-you page and the address it leads to.
 */
final class Mail_Preview {

	private const QUERY_VAR = 'demo-mail';

	/**
	 * Hooks into the thank-you page and the front of the site.
	 */
	public function register(): void {
		add_action( 'woocommerce_thankyou', $this->render_link( ... ), 5 );
		add_action( 'template_redirect', $this->show( ... ), 0 );
	}

	/**
	 * Draws the link. The message of a paid order arrives after the payment, so the link does not
	 * promise that it is there already.
	 *
	 * @param int $order_id Order number.
	 */
	private function render_link( int $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order || $order->has_status( 'failed' ) ) {
			return;
		}

		printf(
			'<p class="demo-mail">%s <a href="%s" target="_blank" rel="noopener">%s</a></p>',
			esc_html__( 'Prawdziwy sklep wysłałby teraz maila z potwierdzeniem. Ten nie wysyła żadnej poczty, ale wiadomość możesz zobaczyć.', 'demo-shop-guard' ),
			esc_url( self::address( $order ) ),
			esc_html__( 'Pokaż maila', 'demo-shop-guard' )
		);
	}

	/**
	 * Address of the message. The order key works like a password: only the customer has it.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function address( WC_Order $order ): string {
		return add_query_arg(
			array(
				self::QUERY_VAR => $order->get_id(),
				'key'           => $order->get_order_key(),
			),
			home_url( '/' )
		);
	}

	/**
	 * Shows the message instead of a page of the shop.
	 */
	private function show(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Reading only; the secret order key authorises it.
		if ( ! isset( $_GET[ self::QUERY_VAR ] ) ) {
			return;
		}

		$order = wc_get_order( absint( $_GET[ self::QUERY_VAR ] ) );
		$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		// phpcs:enable

		if ( ! $order instanceof WC_Order || ! $order->key_is_valid( $key ) ) {
			wp_die( esc_html__( 'Nie ma takiego zamówienia. Zamówienia pokazowe kasujemy po dobie.', 'demo-shop-guard' ), '', array( 'response' => 404 ) );
		}

		$mail = $order->get_meta( Mail_Trap::META_KEY );

		if ( ! is_array( $mail ) ) {
			wp_die( esc_html__( 'Mail powstanie, gdy płatność zostanie potwierdzona. Odśwież tę stronę za pół minuty.', 'demo-shop-guard' ), '', array( 'response' => 200 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( "Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'" );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- A whole HTML message built and escaped by WooCommerce templates; the policy above blocks scripts.
		echo $mail['body'];
		exit;
	}
}
