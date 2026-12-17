<?php
/**
 * State of the must-use early-cache file.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Install;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Whether the must-use file is installed and up to date.
 *
 * A flyweight value class: one shared instance per state, handed out by the static factory of that name, so
 * two reads of one state are `===`. It stands in for the backed enum this was before PHP 7.4 became the minimum.
 *
 * @since 1.0.0
 *
 * @property-read string $value Stored string of the state: `disabled`, `missing`, `current` or `outdated`.
 */
final class Mu_Status {

	use Read_Only_Trait;

	/**
	 * Stored string of the state.
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Create the one instance of a state; only {@see self::of()} calls this.
	 *
	 * @param string $value Stored string of the state.
	 */
	private function __construct( string $value ) {
		$this->value = $value;
	}

	/**
	 * Refuse cloning, so a state never has a second instance.
	 *
	 * @return void
	 */
	private function __clone() {}

	// phpcs:disable WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Named exactly like the cases of the former enum.

	/**
	 * Installing the file is disabled by `RFRAC_DISABLE_MU_INSTALL`.
	 *
	 * @return self
	 */
	public static function DISABLED(): self {
		return self::of( 'disabled' );
	}

	/**
	 * The file does not exist.
	 *
	 * @return self
	 */
	public static function MISSING(): self {
		return self::of( 'missing' );
	}

	/**
	 * The file exists and equals the desired content.
	 *
	 * @return self
	 */
	public static function CURRENT(): self {
		return self::of( 'current' );
	}

	/**
	 * The file exists but differs from the desired content.
	 *
	 * @return self
	 */
	public static function OUTDATED(): self {
		return self::of( 'outdated' );
	}

	// phpcs:enable WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid

	/**
	 * Every state, in declaration order.
	 *
	 * @return self[]
	 */
	public static function cases(): array {
		return array( self::DISABLED(), self::MISSING(), self::CURRENT(), self::OUTDATED() );
	}

	/**
	 * The state with a stored string.
	 *
	 * @param string $value Stored string of the state.
	 *
	 * @return self
	 *
	 * @throws \InvalidArgumentException When no state has the string.
	 */
	public static function from( string $value ): self {
		$case = self::try_from( $value );
		if ( null === $case ) {
			throw new \InvalidArgumentException( sprintf( '"%1$s" is not a valid value for %2$s', esc_html( $value ), self::class ) );
		}

		return $case;
	}

	/**
	 * The state with a stored string, or null when no state has the string.
	 *
	 * @param string $value Stored string of the state.
	 *
	 * @return self|null
	 */
	public static function try_from( string $value ): ?self {
		foreach ( self::cases() as $case ) {
			if ( $case->value === $value ) {
				return $case;
			}
		}

		return null;
	}

	/**
	 * The shared instance of a state, created on first use.
	 *
	 * @param string $value Stored string of the state.
	 *
	 * @return self
	 */
	private static function of( string $value ): self {
		static $instances = array();

		if ( ! isset( $instances[ $value ] ) ) {
			$instances[ $value ] = new self( $value );
		}

		return $instances[ $value ];
	}
}
