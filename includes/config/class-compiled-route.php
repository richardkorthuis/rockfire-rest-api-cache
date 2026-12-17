<?php
/**
 * One route of the compiled configuration.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Config;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only compiled form of a route rule, ready for matching at request time.
 *
 * Uses no WordPress functions (mu-plugin phase). The properties are private and read as `$route->key` through
 * {@see Read_Only_Trait}; the request path reads the pattern through {@see self::regex()}, which skips the magic method.
 *
 * @since 1.0.0
 *
 * @property-read string                     $key            Route key (as in the settings).
 * @property-read string                     $regex          Complete PCRE pattern (with delimiters) matching the REST route.
 * @property-read int                        $ttl            Resolved TTL in seconds.
 * @property-read string                     $param_mode     `registered` or `allow_all`.
 * @property-read list<string>               $allowed_params Query parameters that take part in the cache key (registered mode).
 * @property-read list<string>               $ignore_params  Query parameters ignored for the cache key.
 * @property-read list<string>               $bypass_params  Query parameters that bypass the cache.
 * @property-read list<string>               $vary_headers   Lowercase request header names that vary the cache key.
 * @property-read bool                       $enabled        False for a negative entry: a route that is known but not cached.
 * @property-read bool                       $visitor_varies True when the responses differ per visitor in a way the cache key does not capture.
 * @property-read array<string,list<string>> $vary_cookies   Cookie name => allowed values; each cookie varies the cache key.
 * @property-read string|null                $vary_cause     Why the vary declaration of the route was invalid, or null when it was not.
 * @property-read list<string>               $methods        Request methods the route is cached for.
 * @property-read bool                       $vary_invalid   Whether the vary declaration of the route was invalid: true exactly when `$vary_cause` is set.
 */
final class Compiled_Route {

	use Read_Only_Trait;

	/**
	 * The vary-cookie declaration of the route was invalid.
	 *
	 * @var string
	 */
	public const VARY_COOKIES = 'cookies';

	/**
	 * The global vary headers were unusable, so no route can be cached.
	 *
	 * @var string
	 */
	public const VARY_GLOBAL_HEADERS = 'global_headers';

	/**
	 * The route's own vary headers together with the global ones were more than the limit allows.
	 *
	 * @var string
	 */
	public const VARY_MERGED_HEADERS = 'merged_headers';

	/**
	 * Route key (as in the settings).
	 *
	 * @var string
	 */
	private string $key;

	/**
	 * Complete PCRE pattern (with delimiters) matching the REST route.
	 *
	 * @var string
	 */
	private string $regex;

	/**
	 * Resolved TTL in seconds.
	 *
	 * @var int
	 */
	private int $ttl;

	/**
	 * `registered` or `allow_all`.
	 *
	 * @var string
	 */
	private string $param_mode;

	/**
	 * Query parameters that take part in the cache key (registered mode).
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $allowed_params;

	/**
	 * Query parameters ignored for the cache key.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $ignore_params;

	/**
	 * Query parameters that bypass the cache.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $bypass_params;

	/**
	 * Lowercase request header names that vary the cache key.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $vary_headers;

	/**
	 * False for a negative entry: a route that is known but not cached.
	 *
	 * @var bool
	 */
	private bool $enabled;

	/**
	 * True when the responses differ per visitor in a way the cache key does not capture.
	 *
	 * @var bool
	 */
	private bool $visitor_varies;

	/**
	 * Cookie name => allowed values; each cookie varies the cache key.
	 *
	 * @var array
	 * @phpstan-var array<string,list<string>>
	 */
	private array $vary_cookies;

	/**
	 * Why the vary declaration of the route was invalid, or null when it was not.
	 *
	 * @var string|null
	 * @phpstan-var self::VARY_*|null
	 */
	private ?string $vary_cause;

	/**
	 * Request methods the route is cached for.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $methods;

	/**
	 * Whether the vary declaration of the route was invalid: true exactly when `$vary_cause` is set.
	 *
	 * @var bool
	 */
	private bool $vary_invalid;

	/**
	 * Constructor.
	 *
	 * @param string      $key            Route key (as in the settings).
	 * @param string      $regex          Complete PCRE pattern (with delimiters) matching the REST route.
	 * @param int         $ttl            Resolved TTL in seconds.
	 * @param string      $param_mode     `registered` or `allow_all`.
	 * @param string[]    $allowed_params Query parameters that take part in the cache key (registered mode).
	 * @phpstan-param list<string> $allowed_params
	 * @param string[]    $ignore_params  Query parameters ignored for the cache key.
	 * @phpstan-param list<string> $ignore_params
	 * @param string[]    $bypass_params  Query parameters that bypass the cache.
	 * @phpstan-param list<string> $bypass_params
	 * @param string[]    $vary_headers   Lowercase request header names that vary the cache key.
	 * @phpstan-param list<string> $vary_headers
	 * @param bool        $enabled        False for a negative entry: a route that is known but not cached.
	 * @param bool        $visitor_varies True when the responses differ per visitor in a way the cache key does not
	 *                                    capture, so the route is never served from or stored in the cache.
	 * @param array       $vary_cookies   Cookie name => allowed values; each cookie varies the cache key.
	 * @phpstan-param array<string,list<string>> $vary_cookies
	 * @param string|null $vary_cause     Why the vary declaration of the route was invalid, which is why `$visitor_varies`
	 *                                    is true, or null when it was not: {@see self::VARY_COOKIES} (its vary-cookie
	 *                                    declaration; then `$vary_cookies` is empty), {@see self::VARY_GLOBAL_HEADERS}
	 *                                    (the global vary headers are unusable) or {@see self::VARY_MERGED_HEADERS} (the
	 *                                    global vary headers together with its own are more than 5; then `$vary_headers`
	 *                                    stays the route's own). Tells these apart from a route that varies per visitor
	 *                                    on purpose and from each other; it changes no behaviour. `$vary_invalid` is true
	 *                                    exactly when it is set.
	 * @phpstan-param self::VARY_*|null $vary_cause
	 * @param string[]    $methods        Request methods the route is cached for: a non-empty subset of
	 *                                    {@see Route_Rule::METHODS}, in that order. GET unless the rule opted in to more.
	 * @phpstan-param list<string> $methods
	 */
	public function __construct(
		string $key,
		string $regex,
		int $ttl,
		string $param_mode,
		array $allowed_params,
		array $ignore_params,
		array $bypass_params,
		array $vary_headers,
		bool $enabled = true,
		bool $visitor_varies = false,
		array $vary_cookies = [],
		?string $vary_cause = null,
		array $methods = Route_Rule::DEFAULT_METHODS
	) {
		$this->key            = $key;
		$this->regex          = $regex;
		$this->ttl            = $ttl;
		$this->param_mode     = $param_mode;
		$this->allowed_params = $allowed_params;
		$this->ignore_params  = $ignore_params;
		$this->bypass_params  = $bypass_params;
		$this->vary_headers   = $vary_headers;
		$this->enabled        = $enabled;
		$this->visitor_varies = $visitor_varies;
		$this->vary_cookies   = $vary_cookies;
		$this->vary_cause     = $vary_cause;
		$this->methods        = $methods;
		$this->vary_invalid   = null !== $vary_cause;
	}

	/**
	 * The complete PCRE pattern of the route, for the matching loop of the request path: a plain method call, so the
	 * pattern is read without the `__get()` of {@see Read_Only_Trait}.
	 *
	 * @return string
	 */
	public function regex(): string {
		return $this->regex;
	}

	/**
	 * A negative entry: a route that matches first but must not be cached.
	 *
	 * @param string $key   Route key.
	 * @param string $regex Complete PCRE pattern.
	 *
	 * @return self
	 */
	public static function negative( string $key, string $regex ): self {
		return new self( $key, $regex, 0, 'registered', [], [], [], [], false );
	}

	/**
	 * Build a route from stored data.
	 *
	 * @param array<mixed> $data Stored route.
	 *
	 * @return self|null Null when the key or regex is missing or the regex does not compile.
	 */
	public static function from_array( array $data ): ?self {
		$key   = $data['key'] ?? null;
		$regex = $data['regex'] ?? null;
		if ( ! is_string( $key ) || '' === $key || ! is_string( $regex ) || '' === $regex || ! self::compiles( $regex ) ) {
			return null;
		}

		if ( false === ( $data['enabled'] ?? true ) ) {
			return self::negative( $key, $regex );
		}

		$param_mode = isset( $data['param_mode'] ) && 'allow_all' === $data['param_mode'] ? 'allow_all' : 'registered';
		$ttl        = isset( $data['ttl'] ) && is_numeric( $data['ttl'] ) ? (int) $data['ttl'] : 0;

		// Fails closed: only an absent or literally false `visitor_varies` means "does not vary", and a
		// malformed vary declaration makes the route visitor-varying, never cacheable. A snapshot without
		// `vary_invalid` (written before the field existed) loads as a valid declaration, and one with
		// `vary_invalid` but without `vary_cause` (written before that field existed) as an invalid cookie
		// declaration, the only cause there was. A `vary_cause` this version does not know fails closed the same way.
		$visitor_varies = $data['visitor_varies'] ?? false;
		$stored_cause   = $data['vary_cause'] ?? null;
		$vary_cause     = null;
		if ( self::VARY_GLOBAL_HEADERS === $stored_cause ) {
			$vary_cause = self::VARY_GLOBAL_HEADERS;
		} elseif ( self::VARY_MERGED_HEADERS === $stored_cause ) {
			$vary_cause = self::VARY_MERGED_HEADERS;
		} elseif ( null !== $stored_cause || true === ( $data['vary_invalid'] ?? false ) ) {
			$vary_cause = self::VARY_COOKIES;
		}
		$vary_cookies = Vary_Cookies::normalize( $data['vary_cookies'] ?? [] );
		if ( null === $vary_cookies ) {
			$vary_cause ??= self::VARY_COOKIES;
			$vary_cookies = [];
		}
		if ( null !== $vary_cause ) {
			$visitor_varies = true;
		}

		return new self(
			$key,
			$regex,
			$ttl,
			$param_mode,
			self::strings( $data['allowed_params'] ?? null ),
			self::strings( $data['ignore_params'] ?? null ),
			self::strings( $data['bypass_params'] ?? null ),
			self::strings( $data['vary_headers'] ?? null ),
			true,
			false !== $visitor_varies,
			$vary_cookies,
			$vary_cause,
			self::read_methods( $data['methods'] ?? null )
		);
	}

	/**
	 * The route as a plain array. A negative entry is stored compactly: key, regex and `enabled => false`.
	 * `visitor_varies`, `vary_cookies`, `vary_invalid` and `vary_cause` are written only when they differ from their
	 * default; `vary_cause` only for a cause other than the cookie declaration, which a bare `vary_invalid` stands for.
	 * `methods` is written only when it is not `['GET']`, so a GET-only snapshot is byte-identical to one written before it existed.
	 *
	 * @return array{key:string,regex:string,enabled?:false,ttl?:int,param_mode?:string,allowed_params?:list<string>,ignore_params?:list<string>,bypass_params?:list<string>,vary_headers?:list<string>,visitor_varies?:true,vary_cookies?:array<string,list<string>>,vary_invalid?:true,vary_cause?:string,methods?:list<string>}
	 */
	public function to_array(): array {
		if ( ! $this->enabled ) {
			return [
				'key'     => $this->key,
				'regex'   => $this->regex,
				'enabled' => false,
			];
		}
		$data = [
			'key'            => $this->key,
			'regex'          => $this->regex,
			'ttl'            => $this->ttl,
			'param_mode'     => $this->param_mode,
			'allowed_params' => $this->allowed_params,
			'ignore_params'  => $this->ignore_params,
			'bypass_params'  => $this->bypass_params,
			'vary_headers'   => $this->vary_headers,
		];
		if ( $this->visitor_varies ) {
			$data['visitor_varies'] = true;
		}
		if ( [] !== $this->vary_cookies ) {
			$data['vary_cookies'] = $this->vary_cookies;
		}
		if ( $this->vary_invalid ) {
			$data['vary_invalid'] = true;
		}
		if ( null !== $this->vary_cause && self::VARY_COOKIES !== $this->vary_cause ) {
			$data['vary_cause'] = $this->vary_cause;
		}
		if ( Route_Rule::DEFAULT_METHODS !== $this->methods ) {
			$data['methods'] = $this->methods;
		}
		return $data;
	}

	/**
	 * Read the stored methods. Fails closed: anything but a non-empty list of supported method names is `['GET']`,
	 * the behaviour of a snapshot written before `methods` existed, which caches no other method.
	 *
	 * @param mixed $value Stored value.
	 *
	 * @return list<string> The supported methods, without duplicates, in {@see Route_Rule::METHODS} order.
	 */
	private static function read_methods( $value ): array {
		if ( ! is_array( $value ) || [] === $value || ! array_is_list( $value ) ) {
			return Route_Rule::DEFAULT_METHODS;
		}
		foreach ( $value as $method ) {
			if ( ! is_string( $method ) || ! in_array( $method, Route_Rule::METHODS, true ) ) {
				return Route_Rule::DEFAULT_METHODS;
			}
		}
		return array_values( array_intersect( Route_Rule::METHODS, $value ) );
	}

	/**
	 * Whether a PCRE pattern compiles, without emitting a warning.
	 *
	 * @param string $regex Complete pattern.
	 *
	 * @return bool
	 */
	private static function compiles( string $regex ): bool {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Silences the warning of compiling an untrusted pattern for one preg_match; restored in finally.
		set_error_handler( static fn() => true );
		try {
			return false !== preg_match( $regex, '' );
		} finally {
			restore_error_handler();
		}
	}

	/**
	 * Keep only the string entries of a list.
	 *
	 * @param mixed $value Raw value.
	 *
	 * @return list<string>
	 */
	private static function strings( $value ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}
		return array_values( array_filter( $value, 'is_string' ) );
	}
}
