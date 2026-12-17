<?php
/**
 * An entry to be stored.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Storage;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable input of {@see Store_Interface::set()}.
 *
 * Its properties are private and read as `$entry->payload` through {@see Read_Only_Trait}; an assignment from outside
 * throws an `\Error`.
 *
 * @since 1.0.0
 *
 * @property-read string               $cache_key Cache key.
 * @property-read string               $url_hash  URL hash.
 * @property-read string               $route     Matched route.
 * @property-read string               $rule_key  Matched rule key.
 * @property-read array<string,mixed>  $request   Request description (stored as JSON).
 * @property-read string               $method    HTTP method.
 * @property-read string               $payload   JSON payload.
 * @property-read array<string,string> $headers   Response headers to replay.
 * @property-read int                  $ttl       Time to live in seconds.
 * @property-read list<string>         $tags      Normalised tags.
 */
final class Entry_Data {

	use Read_Only_Trait;

	/**
	 * Cache key.
	 *
	 * @var string
	 */
	private string $cache_key;

	/**
	 * URL hash.
	 *
	 * @var string
	 */
	private string $url_hash;

	/**
	 * Matched route.
	 *
	 * @var string
	 */
	private string $route;

	/**
	 * Matched rule key.
	 *
	 * @var string
	 */
	private string $rule_key;

	/**
	 * Request description (stored as JSON).
	 *
	 * @var array<string,mixed>
	 */
	private array $request;

	/**
	 * HTTP method.
	 *
	 * @var string
	 */
	private string $method;

	/**
	 * JSON payload.
	 *
	 * @var string
	 */
	private string $payload;

	/**
	 * Response headers to replay.
	 *
	 * @var array<string,string>
	 */
	private array $headers;

	/**
	 * Time to live in seconds.
	 *
	 * @var int
	 */
	private int $ttl;

	/**
	 * Normalised tags.
	 *
	 * @var string[]
	 * @phpstan-var list<string>
	 */
	private array $tags;

	/**
	 * Constructor.
	 *
	 * @param string               $cache_key Cache key.
	 * @param string               $url_hash  URL hash.
	 * @param string               $route     Matched route.
	 * @param string               $rule_key  Matched rule key.
	 * @param array<string,mixed>  $request   Request description (stored as JSON).
	 * @param string               $method    HTTP method.
	 * @param string               $payload   JSON payload.
	 * @param array<string,string> $headers   Response headers to replay.
	 * @param int                  $ttl       Time to live in seconds.
	 * @param string[]             $tags      Normalised tags.
	 *
	 * @phpstan-param list<string> $tags
	 */
	public function __construct(
		string $cache_key,
		string $url_hash,
		string $route,
		string $rule_key,
		array $request,
		string $method,
		string $payload,
		array $headers,
		int $ttl,
		array $tags
	) {
		$this->cache_key = $cache_key;
		$this->url_hash  = $url_hash;
		$this->route     = $route;
		$this->rule_key  = $rule_key;
		$this->request   = $request;
		$this->method    = $method;
		$this->payload   = $payload;
		$this->headers   = $headers;
		$this->ttl       = $ttl;
		$this->tags      = $tags;
	}
}
