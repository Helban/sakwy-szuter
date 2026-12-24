<?php
/**
 * Choice of delivery at the top of the order form.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

use WC_Shipping_Rate;

/**
 * WooCommerce asks for the delivery inside the order summary, below the address. Here it comes
 * first, because it decides whether an address is needed at all. The summary only repeats it.
 */
final class Delivery_Section {

	/**
	 * Hooks into the order form and into the summary.
	 */
	public function register(): void {
		add_action( 'woocommerce_checkout_before_customer_details', $this->render( ... ), 20 );
		add_action( 'woocommerce_review_order_before_payment', $this->render_payment_title( ... ) );
		add_filter( 'wc_get_template', $this->replace_summary_row( ... ), 10, 2 );
	}

	/**
	 * Draws the choice. It is not refreshed while the form is being filled in: prices here depend
	 * on the cart only, and the server checks the choice again when the order is sent.
	 */
	private function render(): void {
		if ( ! WC()->cart->needs_shipping() ) {
			return;
		}

		$rates  = current( WC()->shipping()->get_packages() )['rates'] ?? array();
		$chosen = (string) current( (array) WC()->session->get( 'chosen_shipping_methods' ) );
		?>
		<section class="deliveries">
			<h2 id="deliveries-title"><?php esc_html_e( 'Dostawa', 'polish-checkout' ); ?></h2>
			<div class="deliveries__list" role="radiogroup" aria-labelledby="deliveries-title">
				<?php foreach ( $rates as $rate ) : ?>
						<label class="delivery">
							<input type="radio" class="shipping_method" name="shipping_method[0]" data-index="0"
								value="<?php echo esc_attr( $rate->get_id() ); ?>" <?php checked( $rate->get_id(), $chosen ); ?>>
							<span class="delivery__name"><?php echo esc_html( $rate->get_label() ); ?></span>
							<span class="delivery__price"><?php echo wp_kses_post( self::price( $rate ) ); ?></span>
						</label>
				<?php endforeach; ?>
			</div>
			<?php
			/**
			 * Runs under the list of deliveries, for what one of them has to ask about.
			 */
			do_action( 'polish_checkout_after_deliveries' );
			?>
		</section>
		<?php
	}

	/**
	 * Draws the heading WooCommerce leaves out.
	 */
	private function render_payment_title(): void {
		printf( '<h2 class="payment-title">%s</h2>', esc_html__( 'Płatność', 'polish-checkout' ) );
	}

	/**
	 * Uses the plugin's own row in the summary of the cart and of the order form.
	 *
	 * @param string $file Path of the template WooCommerce wants to use.
	 * @param string $name Name of the template.
	 */
	private function replace_summary_row( string $file, string $name ): string {
		return 'cart/cart-shipping.php' === $name ? dirname( __DIR__ ) . '/templates/summary-row.php' : $file;
	}

	/**
	 * Price with VAT, or the words for a free delivery.
	 *
	 * @param WC_Shipping_Rate $rate Delivery.
	 */
	public static function price( WC_Shipping_Rate $rate ): string {
		$price = $rate->get_cost() + $rate->get_shipping_tax();

		return $price > 0 ? wc_price( $price ) : esc_html__( 'za darmo', 'polish-checkout' );
	}
}
