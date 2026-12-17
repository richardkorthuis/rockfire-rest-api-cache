<?php
/**
 * One machine-readable decision of an endpoint translation.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Legacy;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable record of what the {@see Endpoint_Translator} decided about one input entry.
 *
 * The note carries codes and data only, never text, so the caller decides how to word it.
 *
 * The fields are private and read as properties through {@see Read_Only_Trait}.
 *
 * @since 1.0.0
 *
 * @property-read string       $code      One of {@see self::CODES}.
 * @property-read string       $source    One of {@see self::SOURCES}: the input the entry came from.
 * @property-read string       $namespace Namespace of the entry (without surrounding slashes).
 * @property-read string       $endpoint  Endpoint of the entry (without surrounding slashes).
 * @property-read list<string> $routes    Route keys the note is about.
 * @property-read list<string> $values    Values the note is about, e.g. header names or validation error codes.
 */
final class Translation_Note {

	use Read_Only_Trait;

	/**
	 * A route got a rule that enables caching for it.
	 *
	 * @var string
	 */
	public const ENABLED = 'enabled';

	/**
	 * A route is cached by default already, so it needs no rule.
	 *
	 * @var string
	 */
	public const ALREADY_DEFAULT = 'already_default';

	/**
	 * A route got a rule that excludes it from caching.
	 *
	 * @var string
	 */
	public const EXCLUDED = 'excluded';

	/**
	 * The entry is a concrete path that only matched routes through their patterns.
	 *
	 * @var string
	 */
	public const CONCRETE_PATH = 'concrete_path';

	/**
	 * The entry is a pattern, which a registered route can not be matched with.
	 *
	 * @var string
	 */
	public const PATTERN = 'pattern';

	/**
	 * The entry matches no registered route.
	 *
	 * @var string
	 */
	public const NO_ROUTE = 'no_route';

	/**
	 * Routes the hard deny-list blocks; they never get a rule.
	 *
	 * @var string
	 */
	public const DENIED = 'denied';

	/**
	 * The entry is unusable (no namespace, or not a string).
	 *
	 * @var string
	 */
	public const INVALID_ENTRY = 'invalid_entry';

	/**
	 * Request headers were added to the cache key of routes.
	 *
	 * @var string
	 */
	public const VARY = 'vary';

	/**
	 * Header names that carry credentials and can never vary the cache.
	 *
	 * @var string
	 */
	public const VARY_FORBIDDEN = 'vary_forbidden';

	/**
	 * Header names that are not valid header names.
	 *
	 * @var string
	 */
	public const VARY_INVALID = 'vary_invalid';

	/**
	 * Header names left out because a rule holds only a limited number of them.
	 *
	 * @var string
	 */
	public const VARY_LIMIT = 'vary_limit';

	/**
	 * A rule failed validation and was not produced.
	 *
	 * @var string
	 */
	public const INVALID_RULE = 'invalid_rule';

	/**
	 * An allowed entry no longer covers routes that only share its prefix (`posts` and `/wp/v2/posts-archive`): an
	 * endpoint covers its own route and the routes below it, as in WP REST Cache 2026.4.6 and later.
	 *
	 * @since 1.1.1
	 *
	 * @var string
	 */
	public const NARROWED = 'narrowed';

	public const SOURCE_ALLOWED    = 'allowed';
	public const SOURCE_DISALLOWED = 'disallowed';
	public const SOURCE_HEADERS    = 'headers';

	/**
	 * Every note code.
	 *
	 * @var list<string>
	 */
	public const CODES = [
		self::ENABLED,
		self::ALREADY_DEFAULT,
		self::EXCLUDED,
		self::CONCRETE_PATH,
		self::PATTERN,
		self::NO_ROUTE,
		self::DENIED,
		self::INVALID_ENTRY,
		self::VARY,
		self::VARY_FORBIDDEN,
		self::VARY_INVALID,
		self::VARY_LIMIT,
		self::INVALID_RULE,
		self::NARROWED,
	];

	/**
	 * Every input the translator reads.
	 *
	 * @var list<string>
	 */
	public const SOURCES = [ self::SOURCE_ALLOWED, self::SOURCE_DISALLOWED, self::SOURCE_HEADERS ];

	/**
	 * One of {@see self::CODES}.
	 *
	 * @var string
	 */
	private string $code;

	/**
	 * One of {@see self::SOURCES}: the input the entry came from.
	 *
	 * @var string
	 */
	private string $source;

	/**
	 * Namespace of the entry (without surrounding slashes).
	 *
	 * @var string
	 */
	private string $namespace;

	/**
	 * Endpoint of the entry (without surrounding slashes).
	 *
	 * @var string
	 */
	private string $endpoint;

	/**
	 * Route keys the note is about.
	 *
	 * @var list<string>
	 */
	private array $routes;

	/**
	 * Values the note is about, e.g. header names or validation error codes.
	 *
	 * @var list<string>
	 */
	private array $values;

	/**
	 * Constructor.
	 *
	 * @param string   $code           One of {@see self::CODES}.
	 * @param string   $source         One of {@see self::SOURCES}: the input the entry came from.
	 * @param string   $namespace      Namespace of the entry (without surrounding slashes).
	 * @param string   $endpoint       Endpoint of the entry (without surrounding slashes).
	 * @param string[] $routes         Route keys the note is about.
	 * @phpstan-param list<string> $routes
	 * @param string[] $values         Values the note is about, e.g. header names or validation error codes.
	 * @phpstan-param list<string> $values
	 */
	public function __construct( string $code, string $source, string $namespace, string $endpoint, array $routes = [], array $values = [] ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.namespaceFound -- Public field name mandated by the note schema.
		$this->code      = $code;
		$this->source    = $source;
		$this->namespace = $namespace;
		$this->endpoint  = $endpoint;
		$this->routes    = $routes;
		$this->values    = $values;
	}
}
