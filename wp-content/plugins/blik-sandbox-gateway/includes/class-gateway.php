<?php
/**
 * Payment method: BLIK.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

use WC_Order;
use WC_Payment_Gateway;

/**
 * Takes the six digits in the order form and hands them to Stripe.
 */
final class Gateway extends WC_Payment_Gateway {

	public const ID            = 'blik_sandbox';
	public const PAYMENT_META  = '_blik_payment_id';
	private const CODE_FIELD   = 'blik_code';
	private const ATTEMPT_META = '_blik_attempt';

	/**
	 * Describes the method to the dashboard and to the order form.
	 */
	public function __construct() {
		$this->id                 = self::ID;
		$this->has_fields         = true;
		$this->method_title       = __( 'BLIK (tryb testowy)', 'blik-sandbox-gateway' );
		$this->method_description = __( 'Klient wpisuje kod w kasie. Działa tylko z testowym kluczem Stripe z pliku wp-config.php.', 'blik-sandbox-gateway' );

		$this->form_fields = array(
			'enabled' => array(
				'title'   => __( 'Włączony', 'blik-sandbox-gateway' ),
				'type'    => 'checkbox',
				'label'   => __( 'Pokazuj BLIK w kasie', 'blik-sandbox-gateway' ),
				'default' => 'yes',
			),
			'title'   => array(
				'title'   => __( 'Nazwa w kasie', 'blik-sandbox-gateway' ),
				'type'    => 'text',
				'default' => __( 'BLIK', 'blik-sandbox-gateway' ),
			),
		);

		$this->init_settings();
		$this->title = $this->get_option( 'title' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * BLIK works in zlotys only, and here with a test key only.
	 */
	public function is_available(): bool {
		return parent::is_available()
			&& 'PLN' === get_woocommerce_currency()
			&& Stripe_Client::is_test_key( Stripe_Client::configured_key() );
	}

	/**
	 * Draws the code field with the instruction what to type.
	 */
	public function payment_fields(): void {
		?>
		<p class="blik-instruction">
			<?php esc_html_e( 'To płatność testowa. Wpisz dowolne sześć cyfr, na przykład 123456. Nie otwieraj aplikacji banku, z konta nic nie zniknie.', 'blik-sandbox-gateway' ); ?>
		</p>
		<p class="form-row form-row-wide blik-code">
			<label for="blik-code"><?php esc_html_e( 'Kod BLIK', 'blik-sandbox-gateway' ); ?></label>
			<input type="text" class="input-text" id="blik-code" name="<?php echo esc_attr( self::CODE_FIELD ); ?>"
				inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="123 456">
		</p>
		<?php
	}

	/**
	 * Refuses anything but six digits. A space in the middle is how banking apps show the code.
	 */
	public function validate_fields(): bool {
		if ( preg_match( '/^\d{6}$/', self::posted_code() ) ) {
			return true;
		}

		wc_add_notice( __( 'Kod BLIK ma sześć cyfr. Tu może być dowolny, na przykład 123456.', 'blik-sandbox-gateway' ), 'error', array( 'id' => 'blik-code' ) );

		return false;
	}

	/**
	 * Starts the payment. The bank confirms it later, so the customer goes straight to the
	 * thank-you page and `Confirmation` finishes the order.
	 *
	 * @param int $order_id Order number.
	 * @return array{result: string, redirect?: string}
	 */
	public function process_payment( $order_id ): array {
		$order   = wc_get_order( $order_id );
		$attempt = (int) $order->get_meta( self::ATTEMPT_META ) + 1;

		$order->update_meta_data( self::ATTEMPT_META, $attempt );
		$order->save();

		try {
			$payment = Stripe_Client::from_config()->start_payment(
				self::in_grosze( $order ),
				self::posted_code(),
				$order->get_id(),
				$order->get_order_key() . '-' . $attempt
			);
		} catch ( Stripe_Error $error ) {
			wc_get_logger()->error( $error->getMessage(), array( 'source' => 'blik-sandbox-gateway' ) );
			wc_add_notice( __( 'Testowy BLIK chwilowo nie odpowiada. Spróbuj jeszcze raz albo wybierz płatność przy odbiorze.', 'blik-sandbox-gateway' ), 'error' );

			return array( 'result' => 'failure' );
		}

		$order->update_meta_data( self::PAYMENT_META, $payment['id'] );
		$order->update_status( 'pending', __( 'Kod BLIK przyjęty, czekamy na potwierdzenie z banku (płatność testowa).', 'blik-sandbox-gateway' ) );

		Confirmation::check_later( $order );
		WC()->cart?->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Order total in the smallest unit, which is how Stripe counts.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function in_grosze( WC_Order $order ): int {
		return (int) round( (float) $order->get_total() * 100 );
	}

	/**
	 * Digits typed by the customer.
	 */
	private static function posted_code(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce of the form before it calls the payment method.
		return preg_replace( '/\s+/', '', sanitize_text_field( wp_unslash( $_POST[ self::CODE_FIELD ] ?? '' ) ) );
	}
}
