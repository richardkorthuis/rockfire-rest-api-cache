<?php
/**
 * Tests for the reads of the value objects that site code receives on the public hooks: the route info of
 * `rfrac/route_rules`, the compiled routes of `rfrac/compiled` and the result of `rfrac/maintenance_completed`.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Config\Compiled_Config;
use Rockfire\Rest_Api_Cache\Config\Compiled_Route;
use Rockfire\Rest_Api_Cache\Config\Config;
use Rockfire\Rest_Api_Cache\Config\Config_Compiler;
use Rockfire\Rest_Api_Cache\Config\Effective_Rule;
use Rockfire\Rest_Api_Cache\Config\Route_Info;
use Rockfire\Rest_Api_Cache\Config\Route_Rule;
use Rockfire\Rest_Api_Cache\Hooks;
use Rockfire\Rest_Api_Cache\Maintenance\Lock;
use Rockfire\Rest_Api_Cache\Maintenance\Maintenance;
use Rockfire\Rest_Api_Cache\Maintenance\Maintenance_Result;
use Rockfire\Rest_Api_Cache\Storage\Database_Store;
use Rockfire\Rest_Api_Cache\Storage\Repository;

/**
 * @covers \Rockfire\Rest_Api_Cache\Config\Compiled_Route
 * @covers \Rockfire\Rest_Api_Cache\Config\Effective_Rule
 * @covers \Rockfire\Rest_Api_Cache\Config\Route_Info
 * @covers \Rockfire\Rest_Api_Cache\Config\Route_Rule
 * @covers \Rockfire\Rest_Api_Cache\Maintenance\Maintenance_Result
 */
class Test_Value_Object_Reads extends Rfrac_Test_Case {

	public function set_up() {
		parent::set_up();
		delete_option( Lock::OPTION );
		delete_option( Maintenance::LAST_RUN_OPTION );
	}

	public function tear_down() {
		delete_option( Lock::OPTION );
		delete_option( Maintenance::LAST_RUN_OPTION );
		wp_cache_flush_group( 'rfrac' );
		parent::tear_down();
	}

	/**
	 * A REST server with one extra route that has a GET and a POST handler.
	 *
	 * @return WP_REST_Server
	 */
	private function server(): WP_REST_Server {
		return $this->new_rest_server(
			static function () {
				register_rest_route(
					'rfrac-test/v1',
					'/things',
					array(
						array(
							'methods'             => 'GET',
							'callback'            => '__return_true',
							'permission_callback' => '__return_true',
							'args'                => array( 'color' => array() ),
						),
						array(
							'methods'             => 'POST',
							'callback'            => '__return_true',
							'permission_callback' => '__return_true',
							'args'                => array( 'size' => array() ),
						),
					)
				);
			}
		);
	}

	/**
	 * Assert that a write or an unset throws the `\Error` of a read-only property.
	 *
	 * @param callable $write The write.
	 */
	private function assert_throws_error( callable $write ): void {
		try {
			$write();
		} catch ( \Error $e ) {
			$this->assertStringContainsString( 'readonly', $e->getMessage() );
			return;
		}
		$this->fail( 'Expected an Error.' );
	}

	/**
	 * A compiled snapshot of the server above, as the compiler saves it.
	 *
	 * @return Compiled_Config
	 */
	private function compiled(): Compiled_Config {
		( new Config_Compiler() )->compile( $this->server() );
		$config = Compiled_Config::load();
		$this->assertInstanceOf( Compiled_Config::class, $config );
		return $config;
	}

	/**
	 * AC-1: a callback on `rfrac/route_rules` reads the route info as before.
	 */
	public function test_route_rules_callback_reads_the_route_info(): void {
		$seen = array();
		add_filter(
			Hooks::ROUTE_RULES,
			static function ( $rules, $sources, $routes ) use ( &$seen ) {
				$seen = $routes;
				return $rules;
			},
			10,
			3
		);

		( new Config() )->route_rules( $this->server() );

		$this->assertArrayHasKey( '/rfrac-test/v1/things', $seen );
		$info = $seen['/rfrac-test/v1/things'];
		$this->assertInstanceOf( Route_Info::class, $info );
		$this->assertSame( '/rfrac-test/v1/things', $info->route );
		$this->assertSame( 'rfrac-test/v1', $info->namespace );
		$this->assertTrue( $info->readable );
		$this->assertSame( array( 'color' ), $info->get_args );
		$this->assertFalse( $info->denied );
		$this->assertFalse( $info->is_default );
		$this->assertSame( array( 'GET', 'POST' ), $info->methods );
		$this->assertSame( array(), $info->custom_access );
		$this->assertSame( array( 'size' ), $info->method_args['POST'] ?? array() );
		$this->assertSame( array(), $info->method_args['PUT'] ?? array() );
		$this->assertTrue( isset( $info->route ) );
		$this->assertTrue( isset( $info->method_args['POST'] ) );
		$this->assertFalse( isset( $info->method_args['PUT'] ) );
		$this->assertTrue( $info->registers( 'post' ) );
	}

	/**
	 * AC-1: assigning or unsetting a property of the route info throws.
	 */
	public function test_route_info_properties_cannot_be_written(): void {
		$info = new Route_Info( '/x', 'x', true, array(), false, false );

		$this->assert_throws_error(
			static function () use ( $info ) {
				$info->route = '/y';
			}
		);
		$this->assert_throws_error(
			static function () use ( $info ) {
				unset( $info->route );
			}
		);
		$this->assert_throws_error(
			static function () use ( $info ) {
				$info->nope = 'x';
			}
		);
		$this->assertSame( '/x', $info->route );
		$this->assertSame( array(), $info->method_args );
	}

	/**
	 * AC-1: the effective rules of the same filter keep their rule and source reads.
	 */
	public function test_effective_rule_reads_and_writes(): void {
		$rules = ( new Config() )->route_rules( $this->server() );

		$this->assertArrayHasKey( '/wp/v2/posts', $rules );
		$effective = $rules['/wp/v2/posts'];
		$this->assertInstanceOf( Effective_Rule::class, $effective );
		$this->assertSame( Effective_Rule::SOURCE_DEFAULT, $effective->source );
		$this->assertInstanceOf( Route_Rule::class, $effective->rule );
		$this->assertSame( Route_Rule::STATUS_ENABLED, $effective->rule->status );
		$this->assertTrue( isset( $effective->rule ) );

		$this->assert_throws_error(
			static function () use ( $effective ) {
				$effective->source = 'filter';
			}
		);
		$this->assertSame( Effective_Rule::SOURCE_DEFAULT, $effective->source );
	}

	/**
	 * AC-2: site code that iterates `$config->routes()` reads every property as before.
	 */
	public function test_compiled_routes_read_as_before(): void {
		$config = $this->compiled();
		foreach ( $config->routes() as $route ) {
			$this->assertInstanceOf( Compiled_Route::class, $route );
			$this->assertIsString( $route->regex );
			$this->assertIsString( $route->key );
			$this->assertIsInt( $route->ttl );
			$this->assertIsArray( $route->methods );
			$this->assertFalse( $route->vary_invalid );
			$this->assertSame( 'none', $route->vary_cause ?? 'none' );
		}

		$posts = null;
		foreach ( $config->routes() as $route ) {
			if ( '/wp/v2/posts' === $route->key ) {
				$posts = $route;
			}
		}
		$this->assertInstanceOf( Compiled_Route::class, $posts );
		$this->assertSame( array( 'GET' ), $posts->methods );
		$this->assertSame( 1, preg_match( $posts->regex, '/wp/v2/posts' ) );
		$this->assertTrue( $posts->enabled );
		$this->assertFalse( $posts->visitor_varies );
		$this->assertSame( array(), $posts->vary_cookies );
		$this->assertTrue( isset( $posts->regex ) );
		$this->assertFalse( isset( $posts->vary_cause ) );
	}

	/**
	 * AC-2: the `rfrac/compiled` action hands site code the same routes.
	 */
	public function test_compiled_action_routes_read_as_before(): void {
		$seen = null;
		add_action(
			Hooks::COMPILED,
			static function ( $config ) use ( &$seen ) {
				$seen = $config;
			}
		);

		$saved = $this->compiled();

		$this->assertInstanceOf( Compiled_Config::class, $seen );
		$keys = array_map(
			static function ( $route ) {
				return $route->key;
			},
			$seen->routes()
		);
		$this->assertSame(
			array_map(
				static function ( $route ) {
					return $route->key;
				},
				$saved->routes()
			),
			$keys
		);
		$this->assertContains( '/wp/v2/posts', $keys );
	}

	/**
	 * AC-2: a compiled route refuses every write and unset, a vary cause included.
	 */
	public function test_compiled_route_properties_cannot_be_written(): void {
		$route = Compiled_Route::from_array(
			array(
				'key'   => '/wp/v2/posts',
				'regex' => '#^/wp/v2/posts$#',
				'ttl'   => 600,
			)
		);
		$this->assertInstanceOf( Compiled_Route::class, $route );

		foreach ( array( 'regex', 'key', 'ttl', 'methods', 'vary_invalid', 'vary_cause', 'nope' ) as $name ) {
			$this->assert_throws_error(
				static function () use ( $route, $name ) {
					$route->$name = 'x';
				}
			);
			$this->assert_throws_error(
				static function () use ( $route, $name ) {
					unset( $route->$name );
				}
			);
		}
		$this->assertSame( '#^/wp/v2/posts$#', $route->regex );
		$this->assertSame( 600, $route->ttl );
		$this->assertSame( 'none', $route->vary_cause ?? 'none' );
	}

	/**
	 * AC-2: an invalid vary declaration reads as a cause and as `vary_invalid`.
	 */
	public function test_compiled_route_with_an_invalid_vary_declaration_reads_its_cause(): void {
		$route = Compiled_Route::from_array(
			array(
				'key'          => '/wp/v2/posts',
				'regex'        => '#^/wp/v2/posts$#',
				'vary_invalid' => true,
			)
		);

		$this->assertInstanceOf( Compiled_Route::class, $route );
		$this->assertTrue( $route->vary_invalid );
		$this->assertSame( Compiled_Route::VARY_COOKIES, $route->vary_cause ?? 'none' );
		$this->assertTrue( isset( $route->vary_cause ) );
		$this->assertTrue( $route->visitor_varies );
	}

	/**
	 * AC-4: `regex()` returns the same string as the property.
	 */
	public function test_regex_accessor_returns_the_property(): void {
		foreach ( $this->compiled()->routes() as $route ) {
			$this->assertSame( $route->regex, $route->regex() );
		}
		$negative = Compiled_Route::negative( '/wp/v2/users', '#^/wp/v2/users$#' );
		$this->assertSame( '#^/wp/v2/users$#', $negative->regex() );
		$this->assertSame( $negative->regex, $negative->regex() );
		$this->assertFalse( $negative->enabled );
	}

	/**
	 * AC-7: a stored route round-trips byte for byte.
	 */
	public function test_compiled_route_round_trips_through_arrays(): void {
		$stored = array(
			'key'            => '/wp/v2/posts',
			'regex'          => '#^/wp/v2/posts$#',
			'ttl'            => 600,
			'param_mode'     => 'registered',
			'allowed_params' => array( 'page' ),
			'ignore_params'  => array( '_locale' ),
			'bypass_params'  => array( 'preview' ),
			'vary_headers'   => array( 'accept-language' ),
			'visitor_varies' => true,
			'vary_cookies'   => array( 'currency' => array( 'EUR', 'USD' ) ),
			'methods'        => array( 'GET', 'POST' ),
		);

		$route = Compiled_Route::from_array( $stored );

		$this->assertInstanceOf( Compiled_Route::class, $route );
		$this->assertSame( $stored, $route->to_array() );
		$this->assertSame( serialize( $stored ), serialize( Compiled_Route::from_array( $route->to_array() )->to_array() ) );

		$invalid = Compiled_Route::from_array(
			array(
				'key'        => '/wp/v2/posts',
				'regex'      => '#^/wp/v2/posts$#',
				'vary_cause' => Compiled_Route::VARY_GLOBAL_HEADERS,
			)
		);
		$this->assertSame(
			array(
				'key'            => '/wp/v2/posts',
				'regex'          => '#^/wp/v2/posts$#',
				'ttl'            => 0,
				'param_mode'     => 'registered',
				'allowed_params' => array(),
				'ignore_params'  => array(),
				'bypass_params'  => array(),
				'vary_headers'   => array(),
				'visitor_varies' => true,
				'vary_invalid'   => true,
				'vary_cause'     => Compiled_Route::VARY_GLOBAL_HEADERS,
			),
			$invalid->to_array()
		);
	}

	/**
	 * AC-6: `with_ttl()` and `with_methods()` return a new rule and leave the original alone.
	 */
	public function test_route_rule_copies_leave_the_original_unchanged(): void {
		$rule = new Route_Rule( Route_Rule::STATUS_ENABLED, Route_Rule::MATCH_REGISTERED, 300 );

		$with_ttl = $rule->with_ttl( 900 );
		$this->assertNotSame( $rule, $with_ttl );
		$this->assertSame( 300, $rule->ttl );
		$this->assertSame( 900, $with_ttl->ttl );
		$this->assertSame( $rule->status, $with_ttl->status );
		$this->assertSame( $rule->match, $with_ttl->match );

		$with_methods = $rule->with_methods( array( 'post', 'get' ) );
		$this->assertNotSame( $rule, $with_methods );
		$this->assertSame( Route_Rule::DEFAULT_METHODS, $rule->methods );
		$this->assertSame( array( 'GET', 'POST' ), $with_methods->methods );
		$this->assertSame( 300, $with_methods->ttl );

		$this->assert_throws_error(
			static function () use ( $rule ) {
				$rule->ttl = 1;
			}
		);
		$this->assert_throws_error(
			static function () use ( $rule ) {
				$rule->match = 'wildcard';
			}
		);
		$this->assertSame( 300, $rule->ttl );
		$this->assertSame( Route_Rule::MATCH_REGISTERED, $rule->match );
	}

	/**
	 * AC-3: a callback on `rfrac/maintenance_completed` reads every property of the result as before.
	 */
	public function test_maintenance_completed_callback_reads_the_result(): void {
		Rfrac_Entry_Fixtures::insert_entry(
			array(
				'state'      => 2,
				'flushed_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'a:1' )
		);
		$seen = null;
		add_action(
			Hooks::MAINTENANCE_COMPLETED,
			static function ( $result ) use ( &$seen ) {
				$seen = $result;
			}
		);

		$repository = new Repository();
		$returned   = ( new Maintenance( $repository, new Database_Store( $repository, 0 ), Config::instance(), new Lock() ) )->run( array(), 'cli' );

		$this->assertInstanceOf( Maintenance_Result::class, $seen );
		$this->assertSame( $returned, $seen );
		$this->assertSame( 'cli', $seen->context );
		$this->assertFalse( $seen->skipped );
		$this->assertSame( 1, $seen->deleted_stale );
		$this->assertSame( 0, $seen->evicted );
		$this->assertSame( 0, $seen->backlog_remaining );
		$this->assertSame( 0, $seen->entries_after );
		$this->assertTrue( $seen->complete );
		$this->assertIsInt( $seen->duration_ms );
		$this->assertIsInt( $seen->finished_at );
		$this->assertFalse( $seen->stalled );

		$this->assertSame( 'cli', $seen->context ?? 'none' );
		$this->assertSame( 1, $seen->deleted_stale ?? -1 );
		$this->assertFalse( $seen->stalled ?? true );
		$this->assertTrue( isset( $seen->finished_at ) );
		$this->assertSame( $seen->to_array(), get_option( Maintenance::LAST_RUN_OPTION ) );
	}

	/**
	 * AC-3: every property of the result refuses a write and an unset.
	 */
	public function test_maintenance_result_properties_cannot_be_written(): void {
		$result = new Maintenance_Result( 'cron', false, 3, 2, 1, 10, true, 12, 1700000000 );

		foreach ( array( 'context', 'skipped', 'deleted_stale', 'evicted', 'backlog_remaining', 'entries_after', 'complete', 'duration_ms', 'finished_at', 'stalled' ) as $name ) {
			$this->assert_throws_error(
				static function () use ( $result, $name ) {
					$result->$name = 'x';
				}
			);
			$this->assert_throws_error(
				static function () use ( $result, $name ) {
					unset( $result->$name );
				}
			);
		}
		$this->assertSame(
			array(
				'context'           => 'cron',
				'skipped'           => false,
				'deleted_stale'     => 3,
				'evicted'           => 2,
				'backlog_remaining' => 1,
				'entries_after'     => 10,
				'complete'          => true,
				'duration_ms'       => 12,
				'finished_at'       => 1700000000,
				'stalled'           => false,
			),
			$result->to_array()
		);
	}
}
