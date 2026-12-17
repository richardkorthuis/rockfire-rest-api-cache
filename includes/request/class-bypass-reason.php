<?php
/**
 * Fixed reason codes for not serving or not storing a cached response.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Request;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Why a request bypasses the cache (request phase) or why a response is not stored (store phase).
 *
 * The values are fixed strings: request data is never part of a reason.
 *
 * Every reason is one shared instance per value: the static factory named after the reason
 * (`Bypass_Reason::USER()`), `from()`, `try_from()` and `cases()` all return that instance, so reasons compare with
 * `===` and type hints keep their meaning. Nothing outside the class can construct or clone a reason or assign its
 * value.
 *
 * @since 1.0.0
 *
 * @property-read string $value The fixed string of the reason, as sent in the `X-Rfrac-Cache-Reason` header.
 */
final class Bypass_Reason {

	use Read_Only_Trait;

	/**
	 * The fixed string of the reason.
	 *
	 * @var string
	 */
	private string $value;

	/**
	 * Use a factory, {@see self::from()} or {@see self::try_from()}: every value has one instance.
	 *
	 * @param string $value The fixed string of the reason.
	 */
	private function __construct( string $value ) {
		$this->value = $value;
	}

	/**
	 * Refuse every copy, so a value never has a second instance and `===` keeps comparing reasons.
	 *
	 * @return void
	 */
	private function __clone() {
	}

	// phpcs:disable WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- Named exactly like the cases of the former enum.

	// Request phase, in evaluation order.

	/**
	 * Caching is disabled.
	 * Also a lookup reason: the multisite site is archived, marked as spam or deactivated, so nothing is served.
	 */
	public static function DISABLED(): self {
		return self::of( 'disabled' );
	}

	/**
	 * The original plugin is active (coexistence guard).
	 */
	public static function COEXISTENCE(): self {
		return self::of( 'coexistence' );
	}

	/**
	 * Not a REST request.
	 */
	public static function NOT_REST(): self {
		return self::of( 'not_rest' );
	}

	/**
	 * An `X-HTTP-Method-Override` header is present (even empty), on any method.
	 */
	public static function METHOD_OVERRIDE(): self {
		return self::of( 'method_override' );
	}

	/**
	 * A credential signal or a bypass cookie is present, or a dispatched request has a `password` parameter (Capture).
	 *
	 * Request phase: a credential signal (an `Authorization` header, an HTTP basic auth user, a non-empty `password`
	 * parameter and, unless nonce caching is on, an `X-WP-Nonce` header or a `_wpnonce` parameter), a login cookie, a
	 * cookie with a bypass prefix, or a credential header of the compiled list that is non-empty or that the context did
	 * not read.
	 *
	 * Also a store-phase reason (Capture): the dispatched request has a `password` parameter of any value, in its query,
	 * form, JSON or URL parameters, whichever way it got there (a callback on `rest_request_before_callbacks` included).
	 */
	public static function CREDENTIALS(): self {
		return self::of( 'credentials' );
	}

	/**
	 * `context` is not `view` or `embed`, in the query or at the top level of the request body.
	 */
	public static function CONTEXT(): self {
		return self::of( 'context' );
	}

	/**
	 * `status` is present with a value other than `publish`, in the query or at the top level of the request body.
	 */
	public static function STATUS_PARAM(): self {
		return self::of( 'status_param' );
	}

	/**
	 * The route is longer than 191 bytes.
	 */
	public static function ROUTE_TOO_LONG(): self {
		return self::of( 'route_too_long' );
	}

	/**
	 * The route is on the hard deny-list.
	 */
	public static function DENIED_ROUTE(): self {
		return self::of( 'denied_route' );
	}

	/**
	 * No enabled route matches.
	 */
	public static function ROUTE_NOT_ENABLED(): self {
		return self::of( 'route_not_enabled' );
	}

	/**
	 * The route's responses vary per visitor in a way the cache key does not capture.
	 *
	 * Request phase only: the matched rule is never served or stored, so it is never a store-phase reason.
	 */
	public static function VISITOR_VARIES(): self {
		return self::of( 'visitor_varies' );
	}

	/**
	 * The method is not one of the methods of the matched route (GET unless the route opted in to more).
	 */
	public static function METHOD(): self {
		return self::of( 'method' );
	}

	/**
	 * A GET carrying any body, or a non-GET body that cannot be keyed: multipart, an unsupported Content-Type, invalid
	 * or too large.
	 */
	public static function BODY(): self {
		return self::of( 'body' );
	}

	/**
	 * A response format parameter (`_jsonp`, `_envelope`, `_pretty`, `_method`) is present in the query.
	 */
	public static function FORMAT_PARAM(): self {
		return self::of( 'format_param' );
	}

	/**
	 * `skip_cache` is present (in the query or at the top level of the request body) and honoured.
	 */
	public static function SKIP_CACHE(): self {
		return self::of( 'skip_cache' );
	}

	/**
	 * A bypass parameter of the route is present, in the query or at the top level of the request body.
	 */
	public static function BYPASS_PARAM(): self {
		return self::of( 'bypass_param' );
	}

	/**
	 * A parameter is not known to the route (registered mode).
	 */
	public static function UNKNOWN_PARAM(): self {
		return self::of( 'unknown_param' );
	}

	/**
	 * More parameters than allowed.
	 */
	public static function TOO_MANY_PARAMS(): self {
		return self::of( 'too_many_params' );
	}

	/**
	 * The query string is longer than 2048 bytes.
	 */
	public static function QUERY_TOO_LONG(): self {
		return self::of( 'query_too_long' );
	}

	/**
	 * The route or a parameter name or value is not valid UTF-8.
	 */
	public static function INVALID_ENCODING(): self {
		return self::of( 'invalid_encoding' );
	}

	/**
	 * A declared vary cookie carries a value outside its allow-list, or the context did not read it.
	 * Also a store-phase reason: a cookie declaration changed since the configuration was compiled.
	 */
	public static function VARY_COOKIE(): self {
		return self::of( 'vary_cookie' );
	}

	// Store phase.

	/**
	 * A user is logged in.
	 */
	public static function USER(): self {
		return self::of( 'user' );
	}

	/**
	 * The response status is not 200.
	 */
	public static function STATUS(): self {
		return self::of( 'status' );
	}

	/**
	 * The payload exceeds the maximum size.
	 */
	public static function TOO_LARGE(): self {
		return self::of( 'too_large' );
	}

	/**
	 * The result set is empty.
	 */
	public static function EMPTY(): self {
		return self::of( 'empty' );
	}

	/**
	 * The response sets a cookie.
	 */
	public static function SET_COOKIE(): self {
		return self::of( 'set_cookie' );
	}

	/**
	 * The response is marked `private` or `no-store`.
	 */
	public static function PRIVATE(): self {
		return self::of( 'private' );
	}

	/**
	 * The response has too many invalidation tags.
	 */
	public static function TOO_MANY_TAGS(): self {
		return self::of( 'too_many_tags' );
	}

	/**
	 * The store is at its hard entry ceiling (`Cache_Policy::entry_ceiling()`, 1.5 times the entry limit).
	 *
	 * The estimate is the cached entry count plus the entries stored since it was cached; it is
	 * recounted once it reaches 80% of the ceiling (`Cache_Policy::entry_recount_floor()`).
	 */
	public static function ENTRY_CEILING(): self {
		return self::of( 'entry_ceiling' );
	}

	/**
	 * A filter vetoed serving or storing, or `rfrac/bypass_all` bypassed every request.
	 *
	 * Request phase: `rfrac/bypass_all` (after the credential checks, which keep their own reason); a legacy hit filter
	 * that skips caching (`skip_caching`) or throws; a legacy `cache_key` filter that returns null (anything but a
	 * non-empty string, or a throw); or a legacy hit filter that refuses the stored hit (its output or headers cannot be
	 * used, or it throws), which is then not served.
	 *
	 * Store phase (Capture): the lookup of the request ended refused by such a hit filter, so the response is not stored
	 * either; the tag provider vetoed without giving a reason; the `rfrac/store_allowed` filter did not return true; the
	 * legacy store bridge refused (a hooked legacy hit filter that a hit cannot apply); the legacy `cache_key` filter
	 * returned null for the key to store under; or the store verdict received a bypass decision without a reason.
	 */
	public static function FILTERED(): self {
		return self::of( 'filtered' );
	}

	/**
	 * A flush committed after this request's lookup, or while the response was being stored; the response may predate it, so it is not stored.
	 */
	public static function FLUSHED(): self {
		return self::of( 'flushed' );
	}

	/**
	 * Store phase (Capture): the request was dispatched with other query parameters than the ones it was looked up
	 * with, so the response may not match its cache key: a callback added or removed a parameter.
	 *
	 * @since 1.1.1
	 */
	public static function PARAMS_CHANGED(): self {
		return self::of( 'params_changed' );
	}

	/**
	 * No lookup recorded a flush epoch for this request, so the response has no baseline to compare a flush with.
	 *
	 * Capture stores nothing without a compiled configuration, so a configuration that was missing for the whole
	 * request never gets here. What does: a compiled configuration with a stale schema version (the early and fallback
	 * servers skip the lookup for it, the loader of Capture has no schema check); a configuration compiled during the
	 * request, after the lookup was skipped; a fallback preparation that failed, so no lookup ran; or a lookup that
	 * ended as a bypass (it records no epoch) while Capture found the request cacheable.
	 *
	 * The refusal is recorded as a `capture` failure of the route, except on the request whose lookup ran on a pending
	 * or stale snapshot that its own recompile then rebuilt (the first request after an activation, or after the
	 * snapshot was marked stale): the next request of the route is stored, so nothing is recorded.
	 */
	public static function NO_LOOKUP(): self {
		return self::of( 'no_lookup' );
	}

	/**
	 * An internal error or an unusable input; the request continues uncached.
	 *
	 * Request phase: the regex of a route rule failed, or a vary header of the matched rule was not read by the context
	 * (it is unknown, never absent, so it never keys as an empty value).
	 *
	 * Lookup: the lookup threw, including when it could not read the flush epoch of a cacheable miss.
	 *
	 * Store phase (Capture): Capture threw after the dispatch, or a bypass decision carried no reason; storing threw
	 * (the flush epoch could not be read, the store did not store the entry, or an entry stored during a flush could not
	 * be retracted); the payload could not be encoded as JSON; the tags could not be collected (a collector hook failed,
	 * or an external tag provider could not establish them); or the lookup of the request ended as an error, so there
	 * is no flush epoch to compare with.
	 */
	public static function ERROR(): self {
		return self::of( 'error' );
	}

	// phpcs:enable WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid

	/**
	 * Every reason, in declaration order.
	 *
	 * @return list<self>
	 */
	public static function cases(): array {
		return [
			self::DISABLED(),
			self::COEXISTENCE(),
			self::NOT_REST(),
			self::METHOD_OVERRIDE(),
			self::CREDENTIALS(),
			self::CONTEXT(),
			self::STATUS_PARAM(),
			self::ROUTE_TOO_LONG(),
			self::DENIED_ROUTE(),
			self::ROUTE_NOT_ENABLED(),
			self::VISITOR_VARIES(),
			self::METHOD(),
			self::BODY(),
			self::FORMAT_PARAM(),
			self::SKIP_CACHE(),
			self::BYPASS_PARAM(),
			self::UNKNOWN_PARAM(),
			self::TOO_MANY_PARAMS(),
			self::QUERY_TOO_LONG(),
			self::INVALID_ENCODING(),
			self::VARY_COOKIE(),
			self::USER(),
			self::STATUS(),
			self::TOO_LARGE(),
			self::EMPTY(),
			self::SET_COOKIE(),
			self::PRIVATE(),
			self::TOO_MANY_TAGS(),
			self::ENTRY_CEILING(),
			self::FILTERED(),
			self::FLUSHED(),
			self::PARAMS_CHANGED(),
			self::NO_LOOKUP(),
			self::ERROR(),
		];
	}

	/**
	 * The reason with a value.
	 *
	 * @param string $value A fixed string of a reason, e.g. `user`.
	 *
	 * @return self The shared instance of that value.
	 *
	 * @throws \InvalidArgumentException When no reason has the value.
	 */
	public static function from( string $value ): self {
		$reason = self::try_from( $value );
		if ( null === $reason ) {
			throw new \InvalidArgumentException( sprintf( '"%1$s" is not a valid value of %2$s', esc_html( $value ), self::class ) );
		}

		return $reason;
	}

	/**
	 * The reason with a value, or null when no reason has it.
	 *
	 * @param string $value A fixed string of a reason, e.g. `user`.
	 *
	 * @return self|null The shared instance of that value, or null.
	 */
	public static function try_from( string $value ): ?self {
		foreach ( self::cases() as $reason ) {
			if ( $reason->value === $value ) {
				return $reason;
			}
		}

		return null;
	}

	/**
	 * The shared instance of a value, created the first time it is asked for.
	 *
	 * @param string $value The fixed string of a reason, as one of the factories above passes it.
	 *
	 * @return self
	 */
	private static function of( string $value ): self {
		/*
		 * The cache is a function-local static, not a static property: `property_exists()` in Read_Only_Trait is also
		 * true for a static property, so `$reason->instances` would read null with a notice instead of throwing.
		 */
		static $instances = [];

		if ( ! isset( $instances[ $value ] ) ) {
			$instances[ $value ] = new self( $value );
		}

		return $instances[ $value ];
	}
}
