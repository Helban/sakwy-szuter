<?php
/**
 * Failure of a call to Stripe.
 *
 * @package BlikSandbox
 */

namespace BlikSandbox;

use RuntimeException;

/**
 * Stripe did not answer, or refused.
 */
final class Stripe_Error extends RuntimeException {}
