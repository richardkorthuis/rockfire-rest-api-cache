<?php
/**
 * Tests for the Read_Only_Trait contract of __get, __isset, __set and __unset.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

/**
 * A value object the way the plugin builds them: private typed properties, assigned in the constructor only.
 *
 * @property-read string      $name    A string.
 * @property-read int         $count   An integer.
 * @property-read array       $arr     An array.
 * @property-read string|null $nothing A nullable property that holds null.
 */
final class Rfrac_Read_Only_Fixture {

	use Read_Only_Trait;

	/**
	 * A string.
	 *
	 * @var string
	 */
	private string $name;

	/**
	 * An integer.
	 *
	 * @var int
	 */
	private int $count;

	/**
	 * An array.
	 *
	 * @var array
	 */
	private array $arr;

	/**
	 * A nullable property that holds null.
	 *
	 * @var string|null
	 */
	private ?string $nothing;

	/**
	 * Assign every property, as a value object does in its constructor.
	 *
	 * @param string $name  A string.
	 * @param int    $count An integer.
	 * @param array  $arr   An array.
	 */
	public function __construct( string $name, int $count, array $arr ) {
		$this->name    = $name;
		$this->count   = $count;
		$this->arr     = $arr;
		$this->nothing = null;
	}
}

/**
 * @covers \Rockfire\Rest_Api_Cache\Read_Only_Trait
 */
class Test_Read_Only_Trait extends WP_UnitTestCase {

	/**
	 * The fixture every test reads.
	 *
	 * @return Rfrac_Read_Only_Fixture
	 */
	private function fixture(): Rfrac_Read_Only_Fixture {
		return new Rfrac_Read_Only_Fixture( 'value', 7, array( 'code' => 'x' ) );
	}

	/**
	 * Every declared name of the fixture and the value it holds.
	 *
	 * @return array<string,array{0:string,1:mixed}>
	 */
	public function declared_properties(): array {
		return array(
			'string'   => array( 'name', 'value' ),
			'int'      => array( 'count', 7 ),
			'array'    => array( 'arr', array( 'code' => 'x' ) ),
			'nullable' => array( 'nothing', null ),
		);
	}

	/**
	 * Names to read, assign or unset: every declared one, and one the class does not declare.
	 *
	 * @return array<string,array{0:string}>
	 */
	public function every_name(): array {
		return array(
			'string'     => array( 'name' ),
			'int'        => array( 'count' ),
			'array'      => array( 'arr' ),
			'nullable'   => array( 'nothing' ),
			'undeclared' => array( 'nope' ),
		);
	}

	/**
	 * AC-1: a declared private property is read like a public one.
	 *
	 * @dataProvider declared_properties
	 *
	 * @param string $name     Property name.
	 * @param mixed  $expected Value it holds.
	 */
	public function test_get_returns_the_value_of_a_declared_property( string $name, $expected ): void {
		$this->assertSame( $expected, $this->fixture()->$name );
	}

	/**
	 * AC-1: each type comes back as the type it was assigned, null included.
	 */
	public function test_get_keeps_the_type_of_every_property(): void {
		$o = $this->fixture();

		$this->assertSame( 'value', $o->name );
		$this->assertSame( 7, $o->count );
		$this->assertSame( array( 'code' => 'x' ), $o->arr );
		$this->assertNull( $o->nothing );
	}

	/**
	 * AC-2: reading an undeclared name throws, naming the class and the property.
	 */
	public function test_get_throws_for_an_undeclared_name(): void {
		$o = $this->fixture();

		$this->expectException( \Error::class );
		$this->expectExceptionMessage( 'Undefined property: Rfrac_Read_Only_Fixture::$nope' );
		$o->nope;
	}

	/**
	 * AC-3: a property that holds a value is set, and `??` gives the value.
	 */
	public function test_isset_and_coalesce_see_a_non_null_property(): void {
		$o = $this->fixture();

		$this->assertTrue( isset( $o->name ) );
		$this->assertSame( 'value', $o->name ?? 'd' );
		$this->assertTrue( isset( $o->count ) );
		$this->assertSame( 7, $o->count ?? 'd' );
		$this->assertTrue( isset( $o->arr ) );
		$this->assertSame( array( 'code' => 'x' ), $o->arr ?? 'd' );
	}

	/**
	 * AC-4: a property that holds null, and a name the class does not declare, are not set.
	 */
	public function test_isset_and_coalesce_skip_a_null_property(): void {
		$o = $this->fixture();

		$this->assertFalse( isset( $o->nothing ) );
		$this->assertSame( 'd', $o->nothing ?? 'd' );
	}

	public function test_isset_and_coalesce_skip_an_undeclared_name(): void {
		$o = $this->fixture();

		$this->assertFalse( isset( $o->nope ) );
		$this->assertSame( 'd', $o->nope ?? 'd' );
	}

	public function test_isset_magic_method_answers_exactly_the_declared_and_non_null_rule(): void {
		$o = $this->fixture();

		$this->assertTrue( $o->__isset( 'name' ) );
		$this->assertFalse( $o->__isset( 'nothing' ) );
		$this->assertFalse( $o->__isset( 'nope' ) );
	}

	/**
	 * AC-5: a dimension of an array property reads like one of a public array property.
	 */
	public function test_dimension_reads_of_an_array_property_behave_like_a_public_property(): void {
		$o = $this->fixture();

		$this->assertSame( 'x', $o->arr['code'] ?? '' );
		$this->assertSame( '', $o->arr['missing'] ?? '' );
		$this->assertTrue( isset( $o->arr['code'] ) );
		$this->assertFalse( isset( $o->arr['missing'] ) );
	}

	public function test_dimension_read_of_a_null_property_falls_back(): void {
		$o = $this->fixture();

		$this->assertSame( '', $o->nothing['code'] ?? '' );
		$this->assertFalse( isset( $o->nothing['code'] ) );
	}

	/**
	 * AC-6: an assignment from outside throws and leaves the stored value unchanged.
	 *
	 * @dataProvider every_name
	 *
	 * @param string $name Property name, declared or not.
	 */
	public function test_set_throws_and_keeps_the_stored_values( string $name ): void {
		$o = $this->fixture();

		try {
			$o->$name = 'changed';
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property Rfrac_Read_Only_Fixture::$' . $name, $e->getMessage() );
		}

		$this->assertSame( 'value', $o->name );
		$this->assertSame( 7, $o->count );
		$this->assertSame( array( 'code' => 'x' ), $o->arr );
		$this->assertNull( $o->nothing );
		$this->assertFalse( isset( $o->nope ) );
	}

	/**
	 * AC-6: an unset from outside throws and leaves the stored value unchanged.
	 *
	 * @dataProvider every_name
	 *
	 * @param string $name Property name, declared or not.
	 */
	public function test_unset_throws_and_keeps_the_stored_values( string $name ): void {
		$o = $this->fixture();

		try {
			unset( $o->$name );
			$this->fail( 'An unset from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property Rfrac_Read_Only_Fixture::$' . $name, $e->getMessage() );
		}

		$this->assertSame( 'value', $o->name );
		$this->assertSame( 7, $o->count );
		$this->assertSame( array( 'code' => 'x' ), $o->arr );
		$this->assertNull( $o->nothing );
	}

	/**
	 * AC-6: a refused assignment of null does not turn a set property into an unset one.
	 */
	public function test_assigning_null_to_a_set_property_leaves_it_set(): void {
		$o = $this->fixture();

		try {
			$o->name = null;
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertTrue( isset( $o->name ) );
		}
	}

	/**
	 * AC-7: the class's own constructor assigns its private properties directly, so no magic method runs.
	 *
	 * Every magic method of the trait that takes a write throws, so a constructor that completes proves none ran.
	 */
	public function test_the_constructor_assigns_private_properties_without_a_magic_method(): void {
		$o = new Rfrac_Read_Only_Fixture( 'other', 9, array( 'k' => 'v' ) );

		$this->assertSame( 'other', $o->name );
		$this->assertSame( 9, $o->count );
		$this->assertSame( array( 'k' => 'v' ), $o->arr );
		$this->assertNull( $o->nothing );
	}
}
