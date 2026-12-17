<?php
/**
 * Tests for Bypass_Reason as a flyweight value class: one shared instance per value.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Install\Mu_Status;
use Rockfire\Rest_Api_Cache\Request\Bypass_Reason;

/**
 * @covers \Rockfire\Rest_Api_Cache\Request\Bypass_Reason
 */
class Test_Bypass_Reason extends WP_UnitTestCase {

	/**
	 * Every factory name and the backing string of the former enum case, in declaration order.
	 *
	 * @return array<string,string>
	 */
	private static function table(): array {
		return array(
			'DISABLED'          => 'disabled',
			'COEXISTENCE'       => 'coexistence',
			'NOT_REST'          => 'not_rest',
			'METHOD_OVERRIDE'   => 'method_override',
			'CREDENTIALS'       => 'credentials',
			'CONTEXT'           => 'context',
			'STATUS_PARAM'      => 'status_param',
			'ROUTE_TOO_LONG'    => 'route_too_long',
			'DENIED_ROUTE'      => 'denied_route',
			'ROUTE_NOT_ENABLED' => 'route_not_enabled',
			'VISITOR_VARIES'    => 'visitor_varies',
			'METHOD'            => 'method',
			'BODY'              => 'body',
			'FORMAT_PARAM'      => 'format_param',
			'SKIP_CACHE'        => 'skip_cache',
			'BYPASS_PARAM'      => 'bypass_param',
			'UNKNOWN_PARAM'     => 'unknown_param',
			'TOO_MANY_PARAMS'   => 'too_many_params',
			'QUERY_TOO_LONG'    => 'query_too_long',
			'INVALID_ENCODING'  => 'invalid_encoding',
			'VARY_COOKIE'       => 'vary_cookie',
			'USER'              => 'user',
			'STATUS'            => 'status',
			'TOO_LARGE'         => 'too_large',
			'EMPTY'             => 'empty',
			'SET_COOKIE'        => 'set_cookie',
			'PRIVATE'           => 'private',
			'TOO_MANY_TAGS'     => 'too_many_tags',
			'ENTRY_CEILING'     => 'entry_ceiling',
			'FILTERED'          => 'filtered',
			'FLUSHED'           => 'flushed',
			'PARAMS_CHANGED'    => 'params_changed',
			'NO_LOOKUP'         => 'no_lookup',
			'ERROR'             => 'error',
		);
	}

	/**
	 * Every factory name with its backing string.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function factories(): array {
		$rows = array();
		foreach ( self::table() as $name => $value ) {
			$rows[ $name ] = array( $name, $value );
		}

		return $rows;
	}

	/**
	 * The result of the factory with this name.
	 *
	 * @param string $name Factory name, e.g. `USER`.
	 *
	 * @return Bypass_Reason
	 */
	private static function call( string $name ): Bypass_Reason {
		return Bypass_Reason::$name();
	}

	public function test_the_table_lists_34_reasons(): void {
		$this->assertCount( 34, self::table() );
		$this->assertCount( 34, array_unique( self::table() ) );
	}

	/**
	 * AC-1: a factory returns the same instance every time.
	 *
	 * @dataProvider factories
	 *
	 * @param string $name Factory name.
	 */
	public function test_a_factory_called_twice_returns_the_same_instance( string $name ): void {
		$first  = self::call( $name );
		$second = self::call( $name );

		$this->assertInstanceOf( Bypass_Reason::class, $first );
		$this->assertInstanceOf( Bypass_Reason::class, $second );
		$this->assertSame( $first, $second );
		$this->assertTrue( $first === $second );
	}

	/**
	 * AC-1: two different factories return different instances.
	 *
	 * @dataProvider factories
	 *
	 * @param string $name Factory name.
	 */
	public function test_different_factories_return_different_instances( string $name ): void {
		$reason = self::call( $name );
		foreach ( array_keys( self::table() ) as $other ) {
			if ( $other !== $name ) {
				$this->assertNotSame( self::call( $other ), $reason, "{$name}() and {$other}()" );
				$this->assertTrue( self::call( $other ) !== $reason );
			}
		}
	}

	public function test_the_examples_of_the_adr_compare_as_before(): void {
		$this->assertSame( Bypass_Reason::CREDENTIALS(), Bypass_Reason::CREDENTIALS() );
		$this->assertSame( Bypass_Reason::EMPTY(), Bypass_Reason::EMPTY() );
		$this->assertSame( Bypass_Reason::PRIVATE(), Bypass_Reason::PRIVATE() );
		$this->assertNotSame( Bypass_Reason::EMPTY(), Bypass_Reason::PRIVATE() );
		$this->assertNotSame( Bypass_Reason::STATUS(), Bypass_Reason::STATUS_PARAM() );
	}

	/**
	 * AC-2: the value of every factory is the backing string of the former case.
	 *
	 * @dataProvider factories
	 *
	 * @param string $name  Factory name.
	 * @param string $value Backing string of the former case.
	 */
	public function test_the_value_is_the_former_backing_string( string $name, string $value ): void {
		$reason = self::call( $name );

		$this->assertSame( $value, $reason->value );
		$this->assertTrue( isset( $reason->value ) );
	}

	/**
	 * AC-3: cases() gives every reason once, in declaration order, as the shared instances.
	 */
	public function test_cases_returns_the_34_shared_instances_in_declaration_order(): void {
		$cases = Bypass_Reason::cases();

		$this->assertCount( 34, $cases );
		$this->assertSame( array_keys( $cases ), range( 0, 33 ) );
		$this->assertSame(
			array_values( self::table() ),
			array_map(
				static function ( Bypass_Reason $reason ): string {
					return $reason->value;
				},
				$cases
			)
		);

		$index = 0;
		foreach ( array_keys( self::table() ) as $name ) {
			$this->assertSame( self::call( $name ), $cases[ $index ], "Case {$index} is {$name}()." );
			++$index;
		}

		$this->assertSame( $cases, Bypass_Reason::cases(), 'A second call gives the same instances.' );
	}

	/**
	 * AC-4: from() gives the shared instance of a known value.
	 */
	public function test_from_returns_the_shared_instance(): void {
		$this->assertSame( Bypass_Reason::USER(), Bypass_Reason::from( 'user' ) );
	}

	/**
	 * AC-4: from() throws for an unknown value.
	 */
	public function test_from_throws_for_an_unknown_value(): void {
		$this->expectException( \InvalidArgumentException::class );
		$this->expectExceptionMessage( '"nope" is not a valid value of Rockfire\Rest_Api_Cache\Request\Bypass_Reason' );

		Bypass_Reason::from( 'nope' );
	}

	/**
	 * AC-4: try_from() gives the shared instance of a known value and null for an unknown one.
	 */
	public function test_try_from_returns_the_shared_instance_or_null(): void {
		$this->assertSame( Bypass_Reason::USER(), Bypass_Reason::try_from( 'user' ) );
		$this->assertNull( Bypass_Reason::try_from( 'nope' ) );
		$this->assertNull( Bypass_Reason::try_from( '' ) );
		$this->assertNull( Bypass_Reason::try_from( 'USER' ), 'A name is not a value.' );
	}

	/**
	 * AC-4: from() and try_from() find every value.
	 *
	 * @dataProvider factories
	 *
	 * @param string $name  Factory name.
	 * @param string $value Backing string of the former case.
	 */
	public function test_from_and_try_from_find_every_value( string $name, string $value ): void {
		$this->assertSame( self::call( $name ), Bypass_Reason::from( $value ) );
		$this->assertSame( self::call( $name ), Bypass_Reason::try_from( $value ) );
	}

	/**
	 * AC-5: an instance cannot be cloned.
	 */
	public function test_cloning_throws(): void {
		$reason = Bypass_Reason::USER();

		$this->expectException( \Error::class );
		$copy = clone $reason;
		unset( $copy );
	}

	/**
	 * AC-5: the value cannot be assigned, and stays what it was.
	 */
	public function test_assigning_the_value_throws_and_keeps_it(): void {
		$reason = Bypass_Reason::USER();

		try {
			$reason->value = 'changed';
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property Rockfire\Rest_Api_Cache\Request\Bypass_Reason::$value', $e->getMessage() );
		}

		$this->assertSame( 'user', $reason->value );
		$this->assertSame( 'user', Bypass_Reason::USER()->value );
	}

	public function test_unsetting_the_value_throws(): void {
		$reason = Bypass_Reason::USER();

		$this->expectException( \Error::class );
		unset( $reason->value );
	}

	/**
	 * Each flyweight class that keeps its instance cache inside its factory, with a factory that makes one instance.
	 *
	 * @return array<string,array{0:class-string,1:string}>
	 */
	public static function flyweights(): array {
		return array(
			'Bypass_Reason' => array( Bypass_Reason::class, 'USER' ),
			'Mu_Status'     => array( Mu_Status::class, 'CURRENT' ),
		);
	}

	/**
	 * An unknown name read from outside throws like an undefined property, and the instance cache is not a
	 * property of the object: no static property is reachable as `$reason->instances`.
	 *
	 * @dataProvider flyweights
	 *
	 * @param class-string $class_name Flyweight class.
	 * @param string       $factory    Name of a factory of the class.
	 */
	public function test_reading_the_instance_cache_from_outside_throws_like_an_undefined_property( string $class_name, string $factory ): void {
		$reason = $class_name::$factory();

		try {
			$cache = $reason->instances;
			unset( $cache );
			$this->fail( 'Reading the instance cache from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( "Undefined property: {$class_name}::\$instances", $e->getMessage() );
		}
	}

	/**
	 * `isset()` and `??` on the instance cache are plain false and the default, without a notice.
	 *
	 * @dataProvider flyweights
	 *
	 * @param class-string $class_name Flyweight class.
	 * @param string       $factory    Name of a factory of the class.
	 */
	public function test_the_instance_cache_is_not_set_from_outside( string $class_name, string $factory ): void {
		$reason = $class_name::$factory();

		$this->assertFalse( isset( $reason->instances ) );
		$this->assertSame( 'default', $reason->instances ?? 'default' );
	}

	/**
	 * The instance cache is not a static property of the class, so the read-only trait cannot reach it.
	 */
	public function test_bypass_reason_has_no_static_property(): void {
		$this->assertSame( array(), ( new ReflectionClass( Bypass_Reason::class ) )->getStaticProperties() );
	}

	public function test_the_class_is_final_and_its_constructor_and_clone_are_private(): void {
		$constructor = new ReflectionMethod( Bypass_Reason::class, '__construct' );
		$this->assertTrue( $constructor->isPrivate() );

		$clone = new ReflectionMethod( Bypass_Reason::class, '__clone' );
		$this->assertTrue( $clone->isPrivate() );

		$this->assertTrue( ( new ReflectionClass( Bypass_Reason::class ) )->isFinal() );
	}

	public function test_constructing_from_outside_throws(): void {
		$this->expectException( \Error::class );
		$reason = new Bypass_Reason( 'user' );
		unset( $reason );
	}
}
