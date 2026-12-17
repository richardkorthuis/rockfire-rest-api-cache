<?php
/**
 * Tests for the Mu_Status flyweight value class.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Install\Mu_Status;

/**
 * @covers \Rockfire\Rest_Api_Cache\Install\Mu_Status
 */
class Test_Mu_Status extends WP_UnitTestCase {

	/**
	 * Every state: its stored string and the instance its factory hands out.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public static function states(): array {
		return array(
			'disabled' => array( 'DISABLED', 'disabled' ),
			'missing'  => array( 'MISSING', 'missing' ),
			'current'  => array( 'CURRENT', 'current' ),
			'outdated' => array( 'OUTDATED', 'outdated' ),
		);
	}

	/**
	 * @dataProvider states
	 */
	public function test_factory_carries_its_stored_string_and_is_shared( string $factory, string $value ): void {
		$first = Mu_Status::$factory();

		$this->assertInstanceOf( Mu_Status::class, $first );
		$this->assertSame( $value, $first->value );
		$this->assertSame( $first, Mu_Status::$factory() );
	}

	public function test_factories_give_distinct_instances(): void {
		$this->assertNotSame( Mu_Status::CURRENT(), Mu_Status::OUTDATED() );
		$this->assertNotSame( Mu_Status::DISABLED(), Mu_Status::MISSING() );
		$this->assertNotEquals( Mu_Status::CURRENT(), Mu_Status::MISSING() );
	}

	public function test_cases_returns_the_four_shared_instances_in_declaration_order(): void {
		$this->assertSame(
			array( Mu_Status::DISABLED(), Mu_Status::MISSING(), Mu_Status::CURRENT(), Mu_Status::OUTDATED() ),
			Mu_Status::cases()
		);
	}

	/**
	 * @dataProvider states
	 */
	public function test_from_returns_the_shared_instance( string $factory, string $value ): void {
		$this->assertSame( Mu_Status::$factory(), Mu_Status::from( $value ) );
	}

	public function test_from_throws_an_invalid_argument_exception_for_an_unknown_value(): void {
		$this->expectException( \InvalidArgumentException::class );

		Mu_Status::from( 'x' );
	}

	public function test_try_from_returns_the_shared_instance_or_null(): void {
		$this->assertSame( Mu_Status::CURRENT(), Mu_Status::try_from( 'current' ) );
		$this->assertNull( Mu_Status::try_from( 'x' ) );
		$this->assertNull( Mu_Status::try_from( '' ) );
		$this->assertNull( Mu_Status::try_from( 'CURRENT' ) );
	}

	public function test_value_is_readable_through_isset(): void {
		$this->assertTrue( isset( Mu_Status::MISSING()->value ) );
		$this->assertFalse( isset( Mu_Status::MISSING()->nope ) );
	}

	public function test_cloning_is_refused(): void {
		$status = Mu_Status::CURRENT();

		$this->expectException( \Error::class );

		$this->assertNotSame( $status, clone $status );
	}

	public function test_constructing_from_outside_is_refused(): void {
		$this->expectException( \Error::class );

		new Mu_Status( 'current' );
	}

	public function test_writing_a_property_is_refused(): void {
		$status = Mu_Status::CURRENT();

		try {
			$status->value = 'missing';
			$this->fail( 'Writing the value must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'current', $status->value );
		}

		$this->expectException( \Error::class );

		$status->other = 'x';
	}

	public function test_unsetting_a_property_is_refused(): void {
		$status = Mu_Status::CURRENT();

		$this->expectException( \Error::class );

		unset( $status->value );
	}
}
