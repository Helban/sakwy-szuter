<?php
/**
 * The list of parcel lockers in the order form.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

/**
 * Draws the list and refuses an order to a locker nobody chose.
 */
final class Point_Picker {

	public const FIELD = 'parcel_locker_point';

	/**
	 * Works on one list of points.
	 *
	 * @param string $plugin_file Absolute path of the main plugin file.
	 * @param Points $points      Lockers to choose from.
	 */
	public function __construct( private readonly string $plugin_file, private readonly Points $points ) {}

	/**
	 * Hooks into the order form. A theme decides where the list stands by calling the
	 * `polish_checkout_point_picker` action; without that it stands above the order summary.
	 */
	public function register(): void {
		add_action( 'polish_checkout_point_picker', $this->render( ... ) );
		add_action( 'woocommerce_checkout_before_order_review_heading', $this->render_unless_placed( ... ) );
		add_action( 'woocommerce_after_checkout_validation', $this->check( ... ), 10, 2 );
		add_action( 'wp_enqueue_scripts', $this->enqueue( ... ) );
	}

	/**
	 * Draws the list in its default place.
	 */
	private function render_unless_placed(): void {
		if ( ! did_action( 'polish_checkout_point_picker' ) ) {
			do_action( 'polish_checkout_point_picker' );
		}
	}

	/**
	 * Draws the list. Radio buttons, so it works with a keyboard and before the script arrives.
	 */
	private function render(): void {
		$is_needed = Locker_Shipping::is_among( WC()->session?->get( 'chosen_shipping_methods' ) );
		?>
		<fieldset class="locker-picker" id="locker-picker"<?php echo $is_needed ? '' : ' hidden'; ?>>
			<legend><?php esc_html_e( 'Wybierz paczkomat', 'polish-checkout' ); ?></legend>
			<p class="locker-picker__note">
				<?php esc_html_e( 'Te punkty są wymyślone na potrzeby pokazu. W prawdziwym sklepie jest tu mapa InPostu.', 'polish-checkout' ); ?>
			</p>
			<label class="locker-picker__search">
				<?php esc_html_e( 'Miasto, ulica albo kod paczkomatu', 'polish-checkout' ); ?>
				<input type="search" class="input-text" autocomplete="off" enterkeyhint="search" aria-controls="locker-list">
			</label>
			<ul class="locker-picker__list" id="locker-list">
				<?php array_map( $this->render_point( ... ), $this->points->all() ); ?>
			</ul>
			<p class="locker-picker__empty" role="status" hidden><?php esc_html_e( 'Nie ma takiego paczkomatu. Spróbuj wpisać samo miasto.', 'polish-checkout' ); ?></p>
		</fieldset>
		<?php
	}

	/**
	 * Draws one locker.
	 *
	 * @param array{code: string, city: string, street: string, hint: string, postcode: string} $point Locker.
	 */
	private function render_point( array $point ): void {
		?>
		<li>
			<label class="locker">
				<input type="radio" name="<?php echo esc_attr( self::FIELD ); ?>" value="<?php echo esc_attr( $point['code'] ); ?>">
				<span class="locker__place"><?php echo esc_html( "{$point['city']}, {$point['street']}" ); ?></span>
				<span class="locker__hint"><?php echo esc_html( "{$point['code']}, {$point['hint']}" ); ?></span>
			</label>
		</li>
		<?php
	}

	/**
	 * Refuses an order to a locker that was not chosen or does not exist.
	 *
	 * WooCommerce quietly replaces a delivery it does not know with the one chosen before. The
	 * rest of the plugin reads the sent form, so the two have to agree first.
	 *
	 * @param array<string, mixed> $order_form Values sent by the browser.
	 * @param \WP_Error            $errors     Mistakes shown above the form.
	 */
	private function check( array $order_form, \WP_Error $errors ): void {
		$sent_delivery = $order_form['shipping_method'] ?? '';

		if ( WC()->cart->needs_shipping() && WC()->session->get( 'chosen_shipping_methods' ) !== $sent_delivery ) {
			$errors->add( 'delivery_not_available', __( 'Wybierz sposób dostawy jeszcze raz.', 'polish-checkout' ) );
		} elseif ( Locker_Shipping::is_among( $sent_delivery ) && ! $this->points->has( self::posted_code() ) ) {
			$errors->add( 'parcel_locker_required', __( 'Wybierz paczkomat z listy.', 'polish-checkout' ), array( 'id' => 'locker-picker' ) );
		}
	}

	/**
	 * Code of the locker sent with the order form.
	 */
	public static function posted_code(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce checks the nonce of the form before its validation hooks run.
		return sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ?? '' ) );
	}

	/**
	 * Loads the script and the styles where the list can appear.
	 */
	private function enqueue(): void {
		if ( ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}

		$assets = plugin_dir_path( $this->plugin_file ) . 'assets/';
		$url    = plugins_url( 'assets/', $this->plugin_file );

		wp_enqueue_style( 'polish-checkout', $url . 'checkout.css', array(), (string) filemtime( $assets . 'checkout.css' ) );
		wp_enqueue_script(
			'polish-checkout',
			$url . 'checkout.js',
			array( 'wc-checkout' ),
			(string) filemtime( $assets . 'checkout.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
