<?php
/**
 * Tests that the request and storage value objects can be read but not written from outside.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Config\Compiled_Route;
use Rockfire\Rest_Api_Cache\Request\Policy_Decision;
use Rockfire\Rest_Api_Cache\Request\Request_Context;
use Rockfire\Rest_Api_Cache\Storage\Cached_Response;
use Rockfire\Rest_Api_Cache\Storage\Entry_Data;
use Rockfire\Rest_Api_Cache\Storage\Entry_Query;
use Rockfire\Rest_Api_Cache\Storage\Entry_Row;
use Rockfire\Rest_Api_Cache\Storage\Stats;

/**
 * @covers \Rockfire\Rest_Api_Cache\Request\Request_Context
 * @covers \Rockfire\Rest_Api_Cache\Request\Policy_Decision
 * @covers \Rockfire\Rest_Api_Cache\Storage\Cached_Response
 * @covers \Rockfire\Rest_Api_Cache\Storage\Entry_Data
 * @covers \Rockfire\Rest_Api_Cache\Storage\Entry_Query
 * @covers \Rockfire\Rest_Api_Cache\Storage\Entry_Row
 * @covers \Rockfire\Rest_Api_Cache\Storage\Stats
 */
class Test_Value_Objects_Read_Only extends WP_UnitTestCase {

	/**
	 * Each converted class: a builder of one object and every property it holds with its value.
	 *
	 * @return array<string,array{0:Closure,1:array<string,mixed>}>
	 */
	public function value_objects(): array {
		return array(
			'Request_Context' => array(
				static function (): Request_Context {
					return Request_Context::from_parts(
						array(
							'REQUEST_METHOD' => 'GET',
							'REQUEST_URI'    => '/wp-json/wp/v2/posts?page=2',
							'HTTP_HOST'      => 'example.org',
							'HTTP_ORIGIN'    => 'https://a.test',
						),
						array( 'page' => '2' ),
						array(),
						array( 'c' => 'v' ),
						'wp-json',
						'',
						true,
						1,
						true,
						array( 'c' )
					);
				},
				array(
					'method'          => 'GET',
					'is_rest'         => true,
					'route'           => '/wp/v2/posts',
					'route_source'    => Request_Context::SOURCE_PATH,
					'params'          => array( 'page' => '2' ),
					'headers'         => array(
						'host'   => 'example.org',
						'origin' => 'https://a.test',
					),
					'read_headers'    => null,
					'cookie_names'    => array( 'c' ),
					'vary_cookies'    => array( 'c' => 'v' ),
					'signals'         => array(),
					'blog_id'         => 1,
					'scheme'          => 'https',
					'origin'          => 'https://a.test',
					'query_length'    => 6,
					'content_class'   => null,
					'body_error'      => null,
					'body_params'     => array(),
					'method_override' => false,
					'has_body'        => false,
					'host'            => 'example.org',
				),
			),
			'Policy_Decision' => array(
				static function (): Policy_Decision {
					return Policy_Decision::cache( Compiled_Route::negative( '/x', '@^/x$@i' ), array( 'page' => '2' ), array( 'accept-language' => 'nl' ), 'json', 'abc', 'example.org' );
				},
				array(
					'cacheable'  => true,
					'reason'     => null,
					'rule'       => Compiled_Route::negative( '/x', '@^/x$@i' ),
					'key_params' => array( 'page' => '2' ),
					'vary'       => array( 'accept-language' => 'nl' ),
					'body_class' => 'json',
					'body_hash'  => 'abc',
					'host'       => 'example.org',
				),
			),
			'Cached_Response' => array(
				static function (): Cached_Response {
					return new Cached_Response( 7, 'key', '{"a":1}', array( 'X-Test' => 'yes' ), 100, 200 );
				},
				array(
					'entry_id'   => 7,
					'cache_key'  => 'key',
					'payload'    => '{"a":1}',
					'headers'    => array( 'X-Test' => 'yes' ),
					'created_at' => 100,
					'expires_at' => 200,
				),
			),
			'Entry_Data'      => array(
				static function (): Entry_Data {
					return new Entry_Data( 'key', 'hash', '/wp/v2/posts', '/wp/v2/posts', array( 'route' => '/wp/v2/posts' ), 'GET', '{}', array( 'X-Test' => 'yes' ), 3600, array( 'post:1' ) );
				},
				array(
					'cache_key' => 'key',
					'url_hash'  => 'hash',
					'route'     => '/wp/v2/posts',
					'rule_key'  => '/wp/v2/posts',
					'request'   => array( 'route' => '/wp/v2/posts' ),
					'method'    => 'GET',
					'payload'   => '{}',
					'headers'   => array( 'X-Test' => 'yes' ),
					'ttl'       => 3600,
					'tags'      => array( 'post:1' ),
				),
			),
			'Entry_Row'       => array(
				static function (): Entry_Row {
					return new Entry_Row( 5, 'key', 'hash', '/wp/v2/posts', '/wp/v2/posts', '{}', 'GET', Entry_Row::STATE_ACTIVE, 12, 3, '2026-01-01 00:00:00', '2026-01-02 00:00:00', '2026-01-01 01:00:00', null );
				},
				array(
					'id'          => 5,
					'cache_key'   => 'key',
					'url_hash'    => 'hash',
					'route'       => '/wp/v2/posts',
					'rule_key'    => '/wp/v2/posts',
					'request'     => '{}',
					'method'      => 'GET',
					'state'       => Entry_Row::STATE_ACTIVE,
					'size'        => 12,
					'hits'        => 3,
					'created_at'  => '2026-01-01 00:00:00',
					'expires_at'  => '2026-01-02 00:00:00',
					'last_hit_at' => '2026-01-01 01:00:00',
					'flushed_at'  => null,
				),
			),
			'Entry_Query'     => array(
				static function (): Entry_Query {
					return new Entry_Query( 'term', 'active', '/wp/v2', '/wp/v2/posts', 'post:1', 'hits', 'asc', 100000, 0 );
				},
				array(
					'search'       => 'term',
					'state'        => 'active',
					'route_prefix' => '/wp/v2',
					'rule_key'     => '/wp/v2/posts',
					'tag'          => 'post:1',
					'orderby'      => 'hits',
					'order'        => 'asc',
					'per_page'     => Entry_Query::MAX_PER_PAGE,
					'page'         => 1,
				),
			),
			'Stats'           => array(
				static function (): Stats {
					return new Stats( 1, 2, 3, 6, 4096, 9 );
				},
				array(
					'active'      => 1,
					'flushed'     => 2,
					'expired'     => 3,
					'total'       => 6,
					'total_bytes' => 4096,
					'tag_rows'    => 9,
				),
			),
		);
	}

	/**
	 * AC-1, AC-5: every property reads from outside as the value it was built with, a clamped one as its clamped value.
	 *
	 * @dataProvider value_objects
	 *
	 * @param Closure             $build      Builds one object.
	 * @param array<string,mixed> $properties Every property with its value.
	 */
	public function test_every_property_reads_from_outside( Closure $build, array $properties ): void {
		$object = $build();

		foreach ( $properties as $name => $expected ) {
			if ( is_object( $expected ) ) {
				$this->assertEquals( $expected, $object->$name, $name );
			} else {
				$this->assertSame( $expected, $object->$name, $name );
			}
			$this->assertSame( null !== $expected, isset( $object->$name ), $name );
		}
	}

	/**
	 * AC-2, AC-6: assigning any property from outside throws an `\Error`, and the property keeps its value.
	 *
	 * @dataProvider value_objects
	 *
	 * @param Closure             $build      Builds one object.
	 * @param array<string,mixed> $properties Every property with its value.
	 */
	public function test_assigning_a_property_from_outside_throws( Closure $build, array $properties ): void {
		$object = $build();

		foreach ( array_keys( $properties ) as $name ) {
			$before = $object->$name;
			try {
				$object->$name = 'changed';
				$this->fail( 'Assigning ' . $name . ' did not throw.' );
			} catch ( Error $error ) {
				$this->assertStringContainsString( $name, $error->getMessage() );
			}
			$this->assertSame( $before, $object->$name, $name );
		}
	}

	/**
	 * AC-6: unsetting a property and assigning one the class does not declare throw as well.
	 *
	 * @dataProvider value_objects
	 *
	 * @param Closure             $build      Builds one object.
	 * @param array<string,mixed> $properties Every property with its value.
	 */
	public function test_unsetting_and_adding_a_property_from_outside_throws( Closure $build, array $properties ): void {
		$object = $build();
		$name   = (string) array_key_first( $properties );

		try {
			unset( $object->$name );
			$this->fail( 'Unsetting ' . $name . ' did not throw.' );
		} catch ( Error $error ) {
			$this->assertStringContainsString( $name, $error->getMessage() );
		}

		$this->expectException( Error::class );
		$object->rfrac_undeclared = 'added';
	}

	/**
	 * AC-3: a decision without a reason reads as '' through the chained null-coalescing read the test support uses.
	 */
	public function test_a_decision_without_a_reason_reads_as_empty_through_a_chained_coalesce(): void {
		$decision = Policy_Decision::cache( Compiled_Route::negative( '/x', '@^/x$@i' ), array(), array() );

		// The chain asks `isset( $decision->reason )` first; a null reason stops it there.
		$this->assertSame( '', $decision->reason->value ?? '' );
		$this->assertNull( $decision->reason );
	}

	/**
	 * AC-5: the page size and the page number of a query built from out-of-range arguments read clamped.
	 */
	public function test_a_query_reads_its_clamped_page_size_and_page(): void {
		$low  = new Entry_Query( '', 'all', '', '', '', 'id', 'asc', 0, -5 );
		$high = Entry_Query::from_array(
			array(
				'per_page' => 100000,
				'page'     => PHP_INT_MAX,
			)
		);

		$this->assertSame( array( 1, 1 ), array( $low->per_page, $low->page ) );
		$this->assertSame( array( Entry_Query::MAX_PER_PAGE, Entry_Query::MAX_PAGE ), array( $high->per_page, $high->page ) );
		$this->assertSame( ( Entry_Query::MAX_PAGE - 1 ) * Entry_Query::MAX_PER_PAGE, $high->offset() );
	}
}
