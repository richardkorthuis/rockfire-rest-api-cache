<?php
/**
 * Facts about one registered REST route.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Config;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable description of a discovered REST route.
 *
 * Reaches site code as the third argument of `rfrac/route_rules`; the properties are private and read as
 * `$info->route` through {@see Read_Only_Trait}.
 *
 * @since 1.0.0
 *
 * @property-read string                     $route         Route as registered (a regex), e.g. `/wp/v2/posts/(?P<id>[\d]+)`.
 * @property-read string                     $namespace     Route namespace, e.g. `wp/v2` (empty when unknown).
 * @property-read bool                       $readable      Whether the route has a GET handler.
 * @property-read list<string>               $get_args      Sorted union of the argument names of the GET handlers.
 * @property-read bool                       $denied        Whether the hard deny-list blocks the route.
 * @property-read bool                       $is_default    Whether the route is cached by default.
 * @property-read list<string>               $methods       The methods of {@see Route_Rule::METHODS} the route has a handler for, in that order.
 * @property-read array<string,list<string>> $method_args   Method => sorted union of the argument names of that method's handlers.
 * @property-read list<string>               $custom_access The methods of `$methods` with a handler whose permission check is neither public nor core's own.
 */
final class Route_Info {

	use Read_Only_Trait;

	/**
	 * Route as registered (a regex), e.g. `/wp/v2/posts/(?P<id>[\d]+)`.
	 *
	 * @var string
	 */
	private string $route;

	/**
	 * Route namespace, e.g. `wp/v2` (empty when unknown).
	 *
	 * @var string
	 */
	private string $namespace;

	/**
	 * Whether the route has a GET handler.
	 *
	 * @var bool
	 */
	private bool $readable;

	/**
	 * Sorted union of the argument names of the GET handlers.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $get_args;

	/**
	 * Whether the hard deny-list blocks the route.
	 *
	 * @var bool
	 */
	private bool $denied;

	/**
	 * Whether the route is cached by default.
	 *
	 * @var bool
	 */
	private bool $is_default;

	/**
	 * The methods of {@see Route_Rule::METHODS} the route has a handler for, in that order.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $methods;

	/**
	 * Method => sorted union of the argument names of that method's handlers.
	 *
	 * @var array
	 * @phpstan-var array<string,list<string>>
	 */
	private array $method_args;

	/**
	 * The methods of `$methods` with a handler whose permission check is neither public nor core's own.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $custom_access;

	/**
	 * Constructor.
	 *
	 * @param string   $route       Route as registered (a regex), e.g. `/wp/v2/posts/(?P<id>[\d]+)`.
	 * @param string   $namespace   Route namespace, e.g. `wp/v2` (empty when unknown).
	 * @param bool     $readable    Whether the route has a GET handler.
	 * @param string[] $get_args    Sorted union of the argument names of the GET handlers.
	 * @phpstan-param list<string> $get_args
	 * @param bool     $denied      Whether the hard deny-list blocks the route.
	 * @param bool     $is_default  Whether the route is cached by default.
	 * @param string[] $methods     The methods of {@see Route_Rule::METHODS} the route has a handler for, in that order.
	 *                              Empty when the route was not read from a server; {@see self::registers()} then
	 *                              answers GET from `$readable`.
	 * @phpstan-param list<string> $methods
	 * @param array    $method_args Method => sorted union of the argument names of that method's handlers.
	 * @phpstan-param array<string,list<string>> $method_args
	 * @param string[] $custom_access The methods of `$methods` with a handler whose permission check is neither public nor
	 *                                core's own ({@see Route_Discovery::ACCESS_CUSTOM}), in the same order.
	 * @phpstan-param list<string> $custom_access
	 */
	public function __construct(
		string $route,
		string $namespace, // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.namespaceFound -- Public field name mandated by the route info schema.
		bool $readable,
		array $get_args,
		bool $denied,
		bool $is_default,
		array $methods = [],
		array $method_args = [],
		array $custom_access = []
	) {
		$this->route         = $route;
		$this->namespace     = $namespace;
		$this->readable      = $readable;
		$this->get_args      = $get_args;
		$this->denied        = $denied;
		$this->is_default    = $is_default;
		$this->methods       = $methods;
		$this->method_args   = $method_args;
		$this->custom_access = $custom_access;
	}

	/**
	 * Whether the route has a handler for a method. GET also follows `$readable`, so a route built without
	 * `$methods` still answers it.
	 *
	 * @param string $method Request method, in any case.
	 *
	 * @return bool
	 */
	public function registers( string $method ): bool {
		$method = strtoupper( $method );
		if ( in_array( $method, $this->methods, true ) ) {
			return true;
		}
		return 'GET' === $method && $this->readable;
	}
}
