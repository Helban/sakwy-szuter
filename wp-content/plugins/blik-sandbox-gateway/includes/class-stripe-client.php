<?php
/**
 * Calls to the Stripe API.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

use SensitiveParameter;

/**
 * The two calls a BLIK payment needs. A live key is refused here, so no part of the plugin can
 * take real money, whatever ends up in wp-config.php.
 */
final class Stripe_Client {

	private const ADDRESS         = 'https://api.stripe.com/v1/payment_intents';
	private const API_VERSION     = '2026-09-30.endive';
	private const TIMEOUT_SECONDS = 15;

	/**
	 * Remembers the key.
	 *
	 * @param string $secret_key Secret key of a Stripe sandbox.
	 * @throws Stripe_Error When the key is not a test key.
	 */
	public function __construct( #[SensitiveParameter] private readonly string $secret_key ) {
		if ( ! self::is_test_key( $secret_key ) ) {
			throw new Stripe_Error( 'Only a Stripe test key is accepted.' );
		}
	}

	/**
	 * Whether the key belongs to a sandbox.
	 *
	 * @param string $secret_key Secret key.
	 */
	public static function is_test_key( #[SensitiveParameter] string $secret_key ): bool {
		return str_starts_with( $secret_key, 'sk_test_' ) || str_starts_with( $secret_key, 'rk_test_' );
	}

	/**
	 * Amount in the smallest unit, which is how Stripe counts.
	 *
	 * @param string|float $total Amount in zlotys.
	 */
	public static function in_grosze( string|float $total ): int {
		return (int) round( (float) $total * 100 );
	}

	/**
	 * Client using the key from wp-config.php.
	 */
	public static function from_config(): self {
		return new self( self::configured_key() );
	}

	/**
	 * Key from wp-config.php, empty when there is none.
	 */
	public static function configured_key(): string {
		return defined( 'BLIK_SANDBOX_STRIPE_KEY' ) ? (string) constant( 'BLIK_SANDBOX_STRIPE_KEY' ) : '';
	}

	/**
	 * Starts a payment. Stripe gets the amount and the order number, nothing about the customer.
	 *
	 * @param int    $amount    Amount in grosze.
	 * @param string $blik_code Six digits.
	 * @param int    $order_id  Order number.
	 * @param string $once_key  The same key sent twice starts one payment.
	 * @return array{id: string, status: string, amount: int, metadata: array<string, string>}
	 */
	public function start_payment( int $amount, string $blik_code, int $order_id, string $once_key ): array {
		return $this->call(
			self::ADDRESS,
			array(
				'method'  => 'POST',
				'headers' => array( 'Idempotency-Key' => $once_key ),
				'body'    => array(
					'amount'                    => $amount,
					'currency'                  => 'pln',
					'automatic_payment_methods' => array(
						'enabled'         => 'true',
						'allow_redirects' => 'never',
					),
					'payment_method_data'       => array( 'type' => 'blik' ),
					'payment_method_options'    => array( 'blik' => array( 'code' => $blik_code ) ),
					'confirm'                   => 'true',
					'metadata'                  => array( 'order_id' => $order_id ),
				),
			)
		);
	}

	/**
	 * Reads a payment.
	 *
	 * @param string $payment_id Identifier of the payment.
	 * @return array{id: string, status: string, amount: int, metadata: array<string, string>}
	 */
	public function read_payment( string $payment_id ): array {
		return $this->call( self::ADDRESS . '/' . rawurlencode( $payment_id ), array( 'method' => 'GET' ) );
	}

	/**
	 * Sends a request and reads the payment from the answer.
	 *
	 * @param string               $address Full address.
	 * @param array<string, mixed> $request Request arguments of the WordPress HTTP API.
	 * @return array{id: string, status: string, amount: int, metadata: array<string, string>}
	 * @throws Stripe_Error When Stripe does not answer with a payment.
	 */
	private function call( string $address, array $request ): array {
		$request['timeout'] = self::TIMEOUT_SECONDS;
		$request['headers'] = ( $request['headers'] ?? array() ) + array(
			'Authorization'  => 'Bearer ' . $this->secret_key,
			'Stripe-Version' => self::API_VERSION,
		);

		$reply = wp_remote_request( $address, $request );

		if ( is_wp_error( $reply ) ) {
			throw new Stripe_Error( esc_html( $reply->get_error_message() ) );
		}

		$payment = json_decode( wp_remote_retrieve_body( $reply ), true );

		if ( 200 !== wp_remote_retrieve_response_code( $reply ) || ! isset( $payment['id'], $payment['status'], $payment['amount'] ) ) {
			throw new Stripe_Error( esc_html( $payment['error']['message'] ?? 'Unexpected answer from Stripe.' ) );
		}

		return $payment;
	}
}
