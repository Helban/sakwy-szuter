<?php
/**
 * BLIK in the Stripe sandbox.
 *
 * @package SklepWooCommerce
 */

use BlikSandbox\Confirmation;
use BlikSandbox\Gateway;
use BlikSandbox\Stripe_Client;
use BlikSandbox\Stripe_Error;

/**
 * Stripe is replaced here with prepared answers.
 */
final class Test_Blik_Payment extends Shop_Test_Case {

	/**
	 * Requests that would have gone to Stripe.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $requests = array();

	/**
	 * Order the prepared answers are about.
	 *
	 * @var int
	 */
	private int $order_id = 0;

	/**
	 * Makes Stripe answer with one status.
	 *
	 * @param string $status      Status of the payment.
	 * @param int    $http_status Status of the answer.
	 * @param array  $details     Other parts of the payment.
	 */
	private function stripe_answers( string $status, int $http_status = 200, array $details = array() ): void {
		add_filter(
			'pre_http_request',
			function ( $reply, array $request ) use ( $status, $http_status, $details ): array {
				$this->requests[] = $request;

				return array(
					'response' => array( 'code' => $http_status ),
					'body'     => wp_json_encode(
						$details + array(
							'id'       => 'pi_1',
							'status'   => $status,
							'amount'   => 20000,
							'metadata' => array( 'order_id' => $this->order_id ),
						)
					),
				);
			},
			10,
			2
		);
	}

	/**
	 * Order waiting for the bank.
	 */
	private function create_waiting_order(): WC_Order {
		$order = $this->create_order( array( 'payment_method' => Gateway::ID ) );
		$order->update_meta_data( Gateway::PAYMENT_META, 'pi_1' );
		$order->save();
		$this->order_id = $order->get_id();

		return $order;
	}

	/**
	 * Checks a payment that does not match the order.
	 *
	 * @dataProvider foreign_payments
	 *
	 * @param array<string, mixed> $details What differs.
	 */
	public function test_payment_for_something_else_does_not_finish_the_order( array $details ): void {
		$order = $this->create_waiting_order();
		$this->stripe_answers( 'succeeded', 200, $details );

		$this->assertSame( Confirmation::FAILED, ( new Confirmation() )->check( $order ) );
	}

	/**
	 * Payments of somebody else.
	 *
	 * @return array<string, array{array<string, mixed>}>
	 */
	public static function foreign_payments(): array {
		return array(
			'smaller amount' => array( array( 'amount' => 100 ) ),
			'other order'    => array( array( 'metadata' => array( 'order_id' => 1 ) ) ),
		);
	}

	public function test_silence_of_stripe_never_fails_a_payment(): void {
		$order = $this->create_waiting_order();
		$order->set_date_modified( time() - HOUR_IN_SECONDS );
		$order->save();
		$this->stripe_answers( '', 500 );

		$this->assertSame( Confirmation::WAITING, ( new Confirmation() )->check( $order ) );
	}

	public function test_paying_again_starts_a_new_payment(): void {
		$_POST['blik_code'] = '123456';
		$order              = $this->create_order();
		$this->stripe_answers( 'requires_action' );

		( new Gateway() )->process_payment( $order->get_id() );
		wc_get_order( $order->get_id() )->update_status( 'failed' );
		( new Gateway() )->process_payment( $order->get_id() );

		$once_keys = array_column( array_column( $this->requests, 'headers' ), 'Idempotency-Key' );
		$this->assertCount( 2, array_unique( $once_keys ) );
		$this->assertSame( 'pending', wc_get_order( $order->get_id() )->get_status() );
	}

	public function test_live_key_is_refused(): void {
		$this->expectException( Stripe_Error::class );

		new Stripe_Client( 'sk_live_anything' );
	}

	public function test_code_of_five_digits_is_refused(): void {
		$_POST['blik_code'] = '12345';

		$this->assertFalse( ( new Gateway() )->validate_fields() );
	}

	public function test_code_with_a_space_is_accepted(): void {
		$_POST['blik_code'] = '123 456';

		$this->assertTrue( ( new Gateway() )->validate_fields() );
	}

	public function test_payment_starts_with_the_order_total_in_grosze(): void {
		$_POST['blik_code'] = '123456';
		$this->stripe_answers( 'requires_action' );

		( new Gateway() )->process_payment( $this->create_order()->get_id() );

		$this->assertSame( 20000, $this->requests[0]['body']['amount'] );
	}

	public function test_stripe_learns_nothing_about_the_customer(): void {
		$_POST['blik_code'] = '123456';
		$this->stripe_answers( 'requires_action' );
		$customer = array(
			'billing_first_name' => 'Janisława',
			'billing_last_name'  => 'Testowa',
			'billing_phone'      => '500600700',
			'billing_address_1'  => 'Zmyślona',
			'billing_email'      => 'janislawa@example.com',
		);
		$order    = $this->create_order( $customer );

		( new Gateway() )->process_payment( $order->get_id() );

		$sent = wp_json_encode( $this->requests, JSON_UNESCAPED_UNICODE );
		foreach ( array( ...array_values( $customer ), $order->get_order_key() ) as $secret ) {
			$this->assertStringNotContainsString( $secret, $sent );
		}
	}

	public function test_customer_goes_to_the_thank_you_page_before_the_bank_answers(): void {
		$_POST['blik_code'] = '123456';
		$this->stripe_answers( 'requires_action' );
		$order = $this->create_order();

		$outcome = ( new Gateway() )->process_payment( $order->get_id() );

		$this->assertSame( 'success', $outcome['result'] );
		$this->assertSame( 'pending', wc_get_order( $order->get_id() )->get_status() );
	}

	public function test_customer_stays_in_the_checkout_when_stripe_refuses(): void {
		$_POST['blik_code'] = '123456';
		$this->stripe_answers( '', 500 );

		$outcome = ( new Gateway() )->process_payment( $this->create_order()->get_id() );

		$this->assertSame( 'failure', $outcome['result'] );
		$this->assertSame( 1, wc_notice_count( 'error' ) );
	}

	/**
	 * Checks what happens to the order after an answer from Stripe.
	 *
	 * @dataProvider answers
	 *
	 * @param string $payment_status Status from Stripe.
	 * @param string $state          State shown to the customer.
	 * @param string $order_status   Status of the order.
	 */
	public function test_order_follows_the_payment( string $payment_status, string $state, string $order_status ): void {
		$order = $this->create_waiting_order();
		$this->stripe_answers( $payment_status );

		$this->assertSame( $state, ( new Confirmation() )->check( $order ) );
		$this->assertSame( $order_status, wc_get_order( $order->get_id() )->get_status() );
	}

	/**
	 * Statuses from Stripe and their effects.
	 *
	 * @return array<string, array{string, string, string}>
	 */
	public static function answers(): array {
		return array(
			'paid'             => array( 'succeeded', Confirmation::PAID, 'processing' ),
			'bank still asked' => array( 'requires_action', Confirmation::WAITING, 'pending' ),
			'declined'         => array( 'requires_payment_method', Confirmation::FAILED, 'failed' ),
		);
	}

	public function test_order_is_finished_once_however_often_it_is_checked(): void {
		$order    = $this->create_waiting_order();
		$finished = did_action( 'woocommerce_payment_complete' );
		$this->stripe_answers( 'succeeded' );

		( new Confirmation() )->check( wc_get_order( $order->get_id() ) );
		( new Confirmation() )->check( $order );

		$this->assertSame( $finished + 1, did_action( 'woocommerce_payment_complete' ) );
	}

	public function test_silent_bank_fails_the_payment_after_five_minutes(): void {
		$order = $this->create_waiting_order();
		$order->set_date_modified( time() - 6 * MINUTE_IN_SECONDS );
		$order->save();
		$this->stripe_answers( 'requires_action' );

		$this->assertSame( Confirmation::FAILED, ( new Confirmation() )->check( $order ) );
	}
}
