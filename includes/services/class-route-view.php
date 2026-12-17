<?php
/**
 * Read model of one REST route merged with its effective rule.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Services;

use Rockfire\Rest_Api_Cache\Config\Route_Rule;
use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable view of a route as listed by {@see Route_Service}.
 *
 * The fields are private and read as properties through {@see Read_Only_Trait}.
 *
 * @since 1.0.0
 *
 * @property-read string          $id            Stable short id of the route (see {@see Route_Service::id_for()}).
 * @property-read string          $route         Route pattern exactly as registered (the rule key).
 * @property-read string          $namespace     REST namespace, empty when unknown.
 * @property-read list<string>    $args          Names of the GET arguments (those of the other methods are in `$method_args`).
 * @property-read bool            $is_registered False for an orphan rule (a rule without a readable registered route).
 * @property-read bool            $is_denied     Whether the route can never be cached.
 * @property-read bool            $is_default    Whether the route is cached by default.
 * @property-read Route_Rule|null $rule          The override rule (stored, or from `RFRAC_ROUTES` when locked), null when none.
 * @property-read string          $source        Layer of the effective rule: default, settings, constant or filter.
 * @property-read bool            $locked        Whether the rule is defined by the `RFRAC_ROUTES` constant.
 * @property-read bool            $enabled       Effective: whether responses are cached; never true for a denied route.
 * @property-read int             $ttl           Effective TTL in seconds (the rule TTL, else the site default TTL).
 * @property-read string|null     $invalid       Why the stored rule is invalid (it then counts as `excluded`), or null.
 * @property-read list<string>    $methods       The methods of {@see Route_Rule::METHODS} the route registers a handler for, in that order.
 * @property-read array<string,list<string>> $method_args Method => names of the arguments of that method's handlers.
 * @property-read list<string>    $custom_access The methods of `$methods` whose permission check is custom.
 * @property-read list<string>    $cached_custom The methods of `$custom_access` whose responses are cached; empty unless `$enabled`.
 */
final class Route_View {

	use Read_Only_Trait;

	/**
	 * Stable short id of the route (see {@see Route_Service::id_for()}).
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * Route pattern exactly as registered (the rule key).
	 *
	 * @var string
	 */
	private string $route;

	/**
	 * REST namespace, empty when unknown.
	 *
	 * @var string
	 */
	private string $namespace;

	/**
	 * Names of the GET arguments (those of the other methods are in `$method_args`).
	 *
	 * @var list<string>
	 */
	private array $args;

	/**
	 * False for an orphan rule (a rule without a readable registered route).
	 *
	 * @var bool
	 */
	private bool $is_registered;

	/**
	 * Whether the route can never be cached.
	 *
	 * @var bool
	 */
	private bool $is_denied;

	/**
	 * Whether the route is cached by default.
	 *
	 * @var bool
	 */
	private bool $is_default;

	/**
	 * The override rule (stored, or from `RFRAC_ROUTES` when locked), null when none.
	 *
	 * @var Route_Rule|null
	 */
	private ?Route_Rule $rule;

	/**
	 * Layer of the effective rule: default, settings, constant or filter.
	 *
	 * @var string
	 */
	private string $source;

	/**
	 * Whether the rule is defined by the `RFRAC_ROUTES` constant.
	 *
	 * @var bool
	 */
	private bool $locked;

	/**
	 * Effective: whether responses are cached; never true for a denied route.
	 *
	 * @var bool
	 */
	private bool $enabled;

	/**
	 * Effective TTL in seconds (the rule TTL, else the site default TTL).
	 *
	 * @var int
	 */
	private int $ttl;

	/**
	 * Why the stored rule is invalid (it then counts as `excluded`), or null.
	 *
	 * @var string|null
	 */
	private ?string $invalid;

	/**
	 * The methods of {@see Route_Rule::METHODS} the route registers a handler for, in that order.
	 *
	 * @var list<string>
	 */
	private array $methods;

	/**
	 * Method => names of the arguments of that method's handlers.
	 *
	 * @var array<string,list<string>>
	 */
	private array $method_args;

	/**
	 * The methods of `$methods` whose permission check is custom.
	 *
	 * @var list<string>
	 */
	private array $custom_access;

	/**
	 * The methods of `$custom_access` whose responses are cached; empty unless `$enabled`.
	 *
	 * @var list<string>
	 */
	private array $cached_custom;

	/**
	 * Constructor.
	 *
	 * @param string          $id             Stable short id of the route (see {@see Route_Service::id_for()}).
	 * @param string          $route          Route pattern exactly as registered (the rule key).
	 * @param string          $namespace      REST namespace, empty when unknown.
	 * @param string[]        $args           Names of the GET arguments (those of the other methods are in `$method_args`).
	 * @phpstan-param list<string> $args
	 * @param bool            $is_registered  False for an orphan rule (a rule without a readable registered route).
	 * @param bool            $is_denied      Whether the route can never be cached.
	 * @param bool            $is_default     Whether the route is cached by default.
	 * @param Route_Rule|null $rule           The override rule (stored, or from `RFRAC_ROUTES` when locked), null when none.
	 * @param string          $source         Layer of the effective rule: default, settings, constant or filter.
	 * @param bool            $locked         Whether the rule is defined by the `RFRAC_ROUTES` constant.
	 * @param bool            $enabled        Effective: whether responses are cached; never true for a denied route.
	 * @param int             $ttl            Effective TTL in seconds (the rule TTL, else the site default TTL).
	 * @param string|null     $invalid        Why the stored rule is invalid (it then counts as `excluded`), or null.
	 * @param string[]        $methods        The methods of {@see Route_Rule::METHODS} the route registers a handler for, in that order.
	 * @phpstan-param list<string> $methods
	 * @param array           $method_args    Method => names of the arguments of that method's handlers.
	 * @phpstan-param array<string,list<string>> $method_args
	 * @param string[]        $custom_access  The methods of `$methods` whose permission check is custom
	 *                                        ({@see \Rockfire\Rest_Api_Cache\Config\Route_Discovery::ACCESS_CUSTOM}).
	 * @phpstan-param list<string> $custom_access
	 * @param string[]        $cached_custom  The methods of `$custom_access` whose responses are cached; empty unless `$enabled`.
	 * @phpstan-param list<string> $cached_custom
	 */
	public function __construct(
		string $id,
		string $route,
		string $namespace, // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.namespaceFound -- Public field name mandated by the route view schema.
		array $args,
		bool $is_registered,
		bool $is_denied,
		bool $is_default,
		?Route_Rule $rule,
		string $source,
		bool $locked,
		bool $enabled,
		int $ttl,
		?string $invalid = null,
		array $methods = Route_Rule::DEFAULT_METHODS,
		array $method_args = [],
		array $custom_access = [],
		array $cached_custom = []
	) {
		$this->id            = $id;
		$this->route         = $route;
		$this->namespace     = $namespace;
		$this->args          = $args;
		$this->is_registered = $is_registered;
		$this->is_denied     = $is_denied;
		$this->is_default    = $is_default;
		$this->rule          = $rule;
		$this->source        = $source;
		$this->locked        = $locked;
		$this->enabled       = $enabled;
		$this->ttl           = $ttl;
		$this->invalid       = $invalid;
		$this->methods       = $methods;
		$this->method_args   = $method_args;
		$this->custom_access = $custom_access;
		$this->cached_custom = $cached_custom;
	}

	/**
	 * Whether the route belongs to core's `wp/v2` namespace, which is only ever cached for GET.
	 *
	 * @return bool
	 */
	public function is_core(): bool {
		return 'wp/v2' === $this->namespace || str_starts_with( $this->route, '/wp/v2' );
	}
}
