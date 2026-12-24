<?php
/**
 * Tells visitors that the shop is not real.
 *
 * @package DemoShop
 */

namespace DemoShop;

/**
 * A strip on every page, a note over the order form with made-up details one tap away, and a
 * line in mail.
 */
final class Notices {

	/**
	 * Remembers the main file.
	 *
	 * @param string $plugin_file Absolute path of the main plugin file.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/**
	 * Hooks into pages and mail.
	 */
	public function register(): void {
		add_action( 'wp_body_open', $this->render_strip( ... ), 1 );
		add_action( 'woocommerce_checkout_before_customer_details', $this->render_form_note( ... ) );
		add_action( 'woocommerce_email_header', $this->render_mail_note( ... ), 20 );
		add_action( 'wp_enqueue_scripts', $this->enqueue( ... ) );
	}

	/**
	 * Draws the strip at the top of every page.
	 */
	private function render_strip(): void {
		printf( '<p class="demo-strip">%s</p>', esc_html__( 'Sklep pokazowy. Zamówienia są na niby, niczego nie wysyłamy.', 'demo-shop-guard' ) );
	}

	/**
	 * Draws the note over the order form. The button stays hidden until its script runs.
	 */
	private function render_form_note(): void {
		?>
		<div class="demo-form-note">
			<p><?php esc_html_e( 'Nie wpisuj tu prawdziwych danych. To, co wpiszesz, kasujemy po dobie.', 'demo-shop-guard' ); ?></p>
			<button type="button" class="demo-fill" hidden><?php esc_html_e( 'Wypełnij za mnie', 'demo-shop-guard' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Draws a line at the top of the mail shown on the thank-you page.
	 */
	private function render_mail_note(): void {
		printf( '<p>%s</p>', esc_html__( 'To wiadomość ze sklepu pokazowego. Zamówienie jest na niby, nic nie zostanie wysłane.', 'demo-shop-guard' ) );
	}

	/**
	 * Loads the script that fills in the order form.
	 */
	private function enqueue(): void {
		if ( ! is_checkout() || is_wc_endpoint_url() ) {
			return;
		}

		wp_enqueue_script(
			'demo-shop-fill',
			plugins_url( 'assets/fill.js', $this->plugin_file ),
			array( 'wc-checkout' ),
			(string) filemtime( plugin_dir_path( $this->plugin_file ) . 'assets/fill.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}
}
