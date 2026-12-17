<?php
/**
 * Tests for the Route_View read model: its read-only fields.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Services\Route_View;

/**
 * @covers \Rockfire\Rest_Api_Cache\Services\Route_View
 */
class Test_Route_View extends WP_UnitTestCase {

	/**
	 * Every field of the view.
	 *
	 * @var string[]
	 */
	private const FIELDS = array(
		'id',
		'route',
		'namespace',
		'args',
		'is_registered',
		'is_denied',
		'is_default',
		'rule',
		'source',
		'locked',
		'enabled',
		'ttl',
		'invalid',
		'methods',
		'method_args',
		'custom_access',
		'cached_custom',
	);

	/**
	 * A view built positionally with a distinct value per field.
	 *
	 * @return Route_View
	 */
	private function view(): Route_View {
		return new Route_View(
			'abc123',
			'/partner/v1/items',
			'partner/v1',
			array( 'page', 'color' ),
			true,
			false,
			true,
			null,
			'settings',
			false,
			true,
			3600,
			'Bad rule.',
			array( 'GET', 'POST' ),
			array(
				'GET'  => array( 'page', 'color' ),
				'POST' => array( 'title' ),
			),
			array( 'POST' ),
			array( 'POST' )
		);
	}

	/**
	 * Every field name, one per data set.
	 *
	 * @return array<string,array{0:string}>
	 */
	public function fields(): array {
		$sets = array();
		foreach ( self::FIELDS as $field ) {
			$sets[ $field ] = array( $field );
		}
		return $sets;
	}

	public function test_fields_are_read_like_properties(): void {
		$view = $this->view();

		$this->assertSame( 'abc123', $view->id );
		$this->assertSame( '/partner/v1/items', $view->route );
		$this->assertSame( 'partner/v1', $view->namespace );
		$this->assertSame( array( 'page', 'color' ), $view->args );
		$this->assertTrue( $view->is_registered );
		$this->assertFalse( $view->is_denied );
		$this->assertTrue( $view->is_default );
		$this->assertNull( $view->rule );
		$this->assertSame( 'settings', $view->source );
		$this->assertFalse( $view->locked );
		$this->assertTrue( $view->enabled );
		$this->assertSame( 3600, $view->ttl );
		$this->assertSame( 'Bad rule.', $view->invalid );
		$this->assertSame( array( 'GET', 'POST' ), $view->methods );
		$this->assertSame( array( 'page', 'color' ), $view->method_args['GET'] );
		$this->assertSame( array( 'POST' ), $view->custom_access );
		$this->assertSame( array( 'POST' ), $view->cached_custom );
	}

	public function test_the_optional_fields_default_as_before(): void {
		$view = new Route_View( 'id', '/x', '', array(), false, false, false, null, 'default', false, false, 60 );

		$this->assertNull( $view->invalid );
		$this->assertSame( array( 'GET' ), $view->methods );
		$this->assertSame( array(), $view->method_args );
		$this->assertSame( array(), $view->custom_access );
		$this->assertSame( array(), $view->cached_custom );
	}

	public function test_a_dimension_of_an_array_field_reads_with_a_fallback(): void {
		$view = $this->view();

		$this->assertSame( array( 'title' ), $view->method_args['POST'] ?? array() );
		$this->assertSame( array(), $view->method_args['DELETE'] ?? array() );
		$this->assertFalse( isset( $view->rule ), 'A null field is not set.' );
		$this->assertTrue( isset( $view->invalid ) );
	}

	public function test_is_core_follows_the_namespace_or_the_route_prefix(): void {
		$core_namespace = new Route_View( 'id', '/other', 'wp/v2', array(), true, false, true, null, 'default', false, true, 60 );
		$core_route     = new Route_View( 'id', '/wp/v2/posts', '', array(), false, false, false, null, 'default', false, false, 60 );

		$this->assertTrue( $core_namespace->is_core() );
		$this->assertTrue( $core_route->is_core() );
		$this->assertFalse( $this->view()->is_core() );
	}

	/**
	 * AC-6: assigning a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider fields
	 *
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_assigned_from_outside( string $field ): void {
		$view   = $this->view();
		$before = $view->$field;

		try {
			$view->$field = 'changed';
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . Route_View::class . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $view->$field );
	}

	/**
	 * AC-6: unsetting a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider fields
	 *
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_unset_from_outside( string $field ): void {
		$view   = $this->view();
		$before = $view->$field;

		try {
			unset( $view->$field );
			$this->fail( 'An unset from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . Route_View::class . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $view->$field );
	}
}
