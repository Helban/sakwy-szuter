<?php
/**
 * Parcel lockers the customer can choose from.
 *
 * @package PolishCheckout
 */

namespace PolishCheckout;

use RuntimeException;

/**
 * Reads the points from a JSON file. A shop with an InPost account would replace this class with
 * one that asks InPost: the rest of the plugin only needs a point found by its code.
 */
final class Points {

	/**
	 * Points by code, read at the first use.
	 *
	 * @var array<string, array{code: string, city: string, street: string, hint: string, postcode: string}>|null
	 */
	private ?array $by_code = null;

	/**
	 * Remembers the file.
	 *
	 * @param string $file Absolute path of the JSON file.
	 */
	public function __construct( private readonly string $file ) {}

	/**
	 * All points, in the order of the file.
	 *
	 * @return array<string, array{code: string, city: string, street: string, hint: string, postcode: string}>
	 * @throws RuntimeException When the file is missing or is not a list of points.
	 */
	public function all(): array {
		if ( null === $this->by_code ) {
			$points = wp_json_file_decode( $this->file, array( 'associative' => true ) );

			if ( ! is_array( $points ) || array() === $points ) {
				throw new RuntimeException( 'The list of parcel lockers cannot be read.' );
			}

			$this->by_code = array_column( $points, null, 'code' );
		}

		return $this->by_code;
	}

	/**
	 * Whether a locker with this code exists.
	 *
	 * @param string $code Code sent by the browser.
	 */
	public function has( string $code ): bool {
		return isset( $this->all()[ $code ] );
	}

	/**
	 * One line a customer and a courier both understand.
	 *
	 * @param string $code Code of an existing locker.
	 */
	public function describe( string $code ): string {
		$point = $this->all()[ $code ];

		return sprintf( '%s, %s, %s %s', $point['code'], $point['street'], $point['postcode'], $point['city'] );
	}
}
