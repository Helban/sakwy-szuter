<?php
/**
 * Finds out whether a BLIK payment went through.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

use WC_Order;

/**
 * Asks Stripe and moves the order on. The thank-you page asks every few seconds, and a scheduled
 * check covers a customer who closed it. A shop taking real money would add a Stripe webhook,
 * which needs no asking and does not depend on the site having visitors.
 */
final class Confirmation {

	public const PAID    = 'paid';
	public const WAITING = 'waiting';
	public const FAILED  = 'failed';

	private const LATER_HOOK    = 'blik_sandbox_check_payment';
	private const LATER_SECONDS = 90;
	private const LOCK_SECONDS  = 5;
	// Stripe gives the customer a minute; past this the payment will not come.
	private const LONGEST_WAIT = 5 * MINUTE_IN_SECONDS;

	/**
	 * Hooks into the task scheduler.
	 */
	public function register(): void {
		add_action( self::LATER_HOOK, $this->check_scheduled( ... ) );
	}

	/**
	 * Plans a check for a customer who does not wait on the thank-you page.
	 *
	 * @param WC_Order $order Order with a started payment.
	 */
	public static function check_later( WC_Order $order ): void {
		as_schedule_single_action( time() + self::LATER_SECONDS, self::LATER_HOOK, array( $order->get_id() ), 'blik-sandbox-gateway' );
	}

	/**
	 * Runs the planned check, and plans another one while the bank is silent.
	 *
	 * @param int $order_id Order number.
	 */
	private function check_scheduled( int $order_id ): void {
		$order = wc_get_order( $order_id );

		if ( $order instanceof WC_Order && self::WAITING === $this->check( $order ) ) {
			self::check_later( $order );
		}
	}

	/**
	 * Checks the payment and updates the order. Two checks at once would finish the order twice
	 * and send two confirmations, so the second one waits for the first and reads its result.
	 *
	 * @param WC_Order $order Order.
	 * @return string PAID, WAITING or FAILED.
	 */
	public function check( WC_Order $order ): string {
		global $wpdb;

		$lock = 'blik_sandbox_' . $order->get_id();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- WordPress has no lock of its own.
		if ( '1' !== $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK( %s, %d )', $lock, self::LOCK_SECONDS ) ) ) {
			return self::WAITING;
		}

		try {
			$order->get_data_store()->read( $order );

			return $this->settle( $order );
		} finally {
			$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK( %s )', $lock ) );
		}
		// phpcs:enable
	}

	/**
	 * Asks Stripe, with no other check of this order in the way.
	 *
	 * @param WC_Order $order Fresh copy of the order.
	 */
	private function settle( WC_Order $order ): string {
		if ( $order->is_paid() ) {
			return self::PAID;
		}

		if ( ! $order->has_status( 'pending' ) ) {
			return self::FAILED;
		}

		try {
			$payment = Stripe_Client::from_config()->read_payment( (string) $order->get_meta( Gateway::PAYMENT_META ) );
		} catch ( Stripe_Error $error ) {
			wc_get_logger()->error( $error->getMessage(), array( 'source' => 'blik-sandbox-gateway' ) );

			// The payment may well have gone through: only an answer can settle the order.
			return self::WAITING;
		}

		if ( ! self::belongs_to( $payment, $order ) ) {
			return $this->fail( $order );
		}

		if ( 'succeeded' === $payment['status'] ) {
			$order->payment_complete( $payment['id'] );

			return self::PAID;
		}

		return in_array( $payment['status'], array( 'requires_action', 'processing' ), true )
			? $this->wait_or_give_up( $order )
			: $this->fail( $order );
	}

	/**
	 * Whether the payment is for this order and for all of it.
	 *
	 * @param array{amount: int, metadata?: array<string, string>} $payment Payment from Stripe.
	 * @param WC_Order                                             $order   Order.
	 */
	private static function belongs_to( array $payment, WC_Order $order ): bool {
		return Stripe_Client::in_grosze( $order->get_total() ) === (int) $payment['amount']
			&& (string) $order->get_id() === (string) ( $payment['metadata']['order_id'] ?? '' );
	}

	/**
	 * Waits as long as the bank can still answer.
	 *
	 * @param WC_Order $order Order.
	 */
	private function wait_or_give_up( WC_Order $order ): string {
		$waiting_since = $order->get_date_modified() ?? $order->get_date_created();

		return time() - $waiting_since->getTimestamp() < self::LONGEST_WAIT ? self::WAITING : $this->fail( $order );
	}

	/**
	 * Marks the payment as failed. The customer can pay again from the thank-you page.
	 *
	 * @param WC_Order $order Order.
	 */
	private function fail( WC_Order $order ): string {
		$order->update_status( 'failed', __( 'Bank nie potwierdził płatności BLIK.', 'blik-sandbox-gateway' ) );

		return self::FAILED;
	}
}
