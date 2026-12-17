<?php
/**
 * Read-only property access for value objects that keep their properties private.
 *
 * @since 1.2.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Lets code outside a class read its private properties as `$object->property`, and nothing else.
 *
 * The contract of a class using this trait (in place of `readonly` properties, which PHP 7.4 lacks):
 *
 * - its properties are `private`, so `__get()` is the only way to reach them from outside;
 * - they are assigned only in the constructor, where the assignment is a plain write and no magic method runs;
 * - the class lists each of them as `@property-read` in its docblock, which is how static analysis sees them.
 *
 * Reads behave as on a public property: `$object->property`, `isset( $object->property )` and
 * `$object->property ?? $default` work, as does a dimension read such as `$object->list['key'] ?? ''`, because
 * PHP asks `__isset()` for the property and `__get()` for its value before it looks at the key. A write or an
 * unset from outside always throws, whether the name is declared or not.
 *
 * The trait runs on the cache-hit path: it keeps no cache, uses no reflection, registers no hook and does no I/O.
 * Only the messages of the errors it throws escape the property name with `esc_html()`.
 *
 * @since 1.2.0
 */
trait Read_Only_Trait {

	/**
	 * Read a property of this object from outside the class.
	 *
	 * @param string $name Property name.
	 *
	 * @return mixed The property's value.
	 *
	 * @throws \Error When the object has no such property, like reading an undefined property.
	 */
	public function __get( string $name ) {
		if ( ! property_exists( $this, $name ) ) {
			throw new \Error( sprintf( 'Undefined property: %1$s::$%2$s', static::class, esc_html( $name ) ) );
		}

		return $this->$name;
	}

	/**
	 * Whether a property of this object exists and holds a value other than null, as `isset()` and `??` ask.
	 *
	 * @param string $name Property name.
	 *
	 * @return bool
	 */
	public function __isset( string $name ): bool {
		return property_exists( $this, $name ) && null !== $this->$name;
	}

	/**
	 * Refuse every assignment from outside the class.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value Value that would be assigned.
	 *
	 * @return void
	 *
	 * @throws \Error Always.
	 */
	public function __set( string $name, $value ): void {
		unset( $value ); // PHP requires the parameter; the assignment is refused whatever the value.

		throw new \Error( sprintf( 'Cannot modify readonly property %1$s::$%2$s', static::class, esc_html( $name ) ) );
	}

	/**
	 * Refuse every unset from outside the class.
	 *
	 * @param string $name Property name.
	 *
	 * @return void
	 *
	 * @throws \Error Always.
	 */
	public function __unset( string $name ): void {
		throw new \Error( sprintf( 'Cannot modify readonly property %1$s::$%2$s', static::class, esc_html( $name ) ) );
	}
}
