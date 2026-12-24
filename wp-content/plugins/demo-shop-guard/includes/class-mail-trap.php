<?php
/**
 * Stops all mail.
 *
 * @package DemoShop
 */

namespace DemoShop;

use WC_Email;
use WC_Order;

/**
 * Anybody can type anybody's address in the order form, so the demo shop never sends mail. The
 * message a customer would get is kept with the order and shown on the thank-you page.
 */
final class Mail_Trap {

	public const META_KEY = '_demo_customer_mail';

	/**
	 * Hooks in front of the WordPress mailer.
	 */
	public function register(): void {
		add_filter( 'woocommerce_mail_callback', $this->keep_instead_of_sending( ... ), PHP_INT_MAX, 2 );
		add_filter( 'pre_wp_mail', '__return_true', PHP_INT_MAX );
		// The customer may open the message right after paying, so it cannot wait in a queue.
		add_filter( 'woocommerce_defer_transactional_emails', '__return_false' );
	}

	/**
	 * Replaces the function WooCommerce sends its mail with.
	 *
	 * @param callable $mailer Function that sends mail.
	 * @param WC_Email $email  Message being sent.
	 * @return callable
	 */
	private function keep_instead_of_sending( callable $mailer, WC_Email $email ): callable {
		$order = $email->object;

		if ( ! $email->is_customer_email() || ! $order instanceof WC_Order ) {
			return $mailer;
		}

		return static function ( string $recipient, string $subject, string $body ) use ( $order ): bool {
			$order->update_meta_data(
				self::META_KEY,
				array(
					'subject' => $subject,
					'body'    => $body,
				)
			);
			$order->save_meta_data();

			return true;
		};
	}
}
