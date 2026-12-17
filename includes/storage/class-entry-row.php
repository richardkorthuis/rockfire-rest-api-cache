<?php
/**
 * A cache entry as listed in the admin and CLI.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Storage;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable listing row of an entry (without payload and headers).
 *
 * Its properties are private and read as `$row->route` through {@see Read_Only_Trait}; an assignment from outside
 * throws an `\Error`.
 *
 * @since 1.0.0
 *
 * @property-read int         $id          Entry id.
 * @property-read string      $cache_key   Cache key (sha256 hex).
 * @property-read string      $url_hash    URL hash.
 * @property-read string      $route       Route.
 * @property-read string      $rule_key    Rule key of the matching route rule.
 * @property-read string      $request     Request description.
 * @property-read string      $method      HTTP method.
 * @property-read int         $state       1 active, 2 flushed.
 * @property-read int         $size        Payload size in bytes.
 * @property-read int         $hits        Hit counter.
 * @property-read string      $created_at  Creation time (UTC, `Y-m-d H:i:s`).
 * @property-read string      $expires_at  Expiry time (UTC).
 * @property-read string      $last_hit_at Last hit time (UTC).
 * @property-read string|null $flushed_at  Flush time (UTC), null when never flushed.
 */
final class Entry_Row {

	use Read_Only_Trait;

	/**
	 * State value of an active entry.
	 *
	 * @var int
	 */
	public const STATE_ACTIVE = 1;

	/**
	 * State value of a flushed entry.
	 *
	 * @var int
	 */
	public const STATE_FLUSHED = 2;

	/**
	 * Entry id.
	 *
	 * @var int
	 */
	private int $id;

	/**
	 * Cache key (sha256 hex).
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
	 * Route.
	 *
	 * @var string
	 */
	private string $route;

	/**
	 * Rule key of the matching route rule.
	 *
	 * @var string
	 */
	private string $rule_key;

	/**
	 * Request description.
	 *
	 * @var string
	 */
	private string $request;

	/**
	 * HTTP method.
	 *
	 * @var string
	 */
	private string $method;

	/**
	 * 1 active, 2 flushed.
	 *
	 * @var int
	 */
	private int $state;

	/**
	 * Payload size in bytes.
	 *
	 * @var int
	 */
	private int $size;

	/**
	 * Hit counter.
	 *
	 * @var int
	 */
	private int $hits;

	/**
	 * Creation time (UTC, `Y-m-d H:i:s`).
	 *
	 * @var string
	 */
	private string $created_at;

	/**
	 * Expiry time (UTC).
	 *
	 * @var string
	 */
	private string $expires_at;

	/**
	 * Last hit time (UTC).
	 *
	 * @var string
	 */
	private string $last_hit_at;

	/**
	 * Flush time (UTC), null when never flushed.
	 *
	 * @var string|null
	 */
	private ?string $flushed_at;

	/**
	 * Constructor.
	 *
	 * @param int         $id          Entry id.
	 * @param string      $cache_key   Cache key (sha256 hex).
	 * @param string      $url_hash    URL hash.
	 * @param string      $route       Route.
	 * @param string      $rule_key    Rule key of the matching route rule.
	 * @param string      $request     Request description.
	 * @param string      $method      HTTP method.
	 * @param int         $state       1 active, 2 flushed.
	 * @param int         $size        Payload size in bytes.
	 * @param int         $hits        Hit counter.
	 * @param string      $created_at  Creation time (UTC, `Y-m-d H:i:s`).
	 * @param string      $expires_at  Expiry time (UTC).
	 * @param string      $last_hit_at Last hit time (UTC).
	 * @param string|null $flushed_at  Flush time (UTC), null when never flushed.
	 */
	public function __construct(
		int $id,
		string $cache_key,
		string $url_hash,
		string $route,
		string $rule_key,
		string $request,
		string $method,
		int $state,
		int $size,
		int $hits,
		string $created_at,
		string $expires_at,
		string $last_hit_at,
		?string $flushed_at
	) {
		$this->id          = $id;
		$this->cache_key   = $cache_key;
		$this->url_hash    = $url_hash;
		$this->route       = $route;
		$this->rule_key    = $rule_key;
		$this->request     = $request;
		$this->method      = $method;
		$this->state       = $state;
		$this->size        = $size;
		$this->hits        = $hits;
		$this->created_at  = $created_at;
		$this->expires_at  = $expires_at;
		$this->last_hit_at = $last_hit_at;
		$this->flushed_at  = $flushed_at;
	}

	/**
	 * Build a row from a database result row.
	 *
	 * @param array<string,mixed> $row Associative row (column => value).
	 *
	 * @return self
	 */
	public static function from_db( array $row ): self {
		return new self(
			(int) ( $row['id'] ?? 0 ),
			(string) ( $row['cache_key'] ?? '' ),
			(string) ( $row['url_hash'] ?? '' ),
			(string) ( $row['route'] ?? '' ),
			(string) ( $row['rule_key'] ?? '' ),
			(string) ( $row['request'] ?? '' ),
			(string) ( $row['method'] ?? 'GET' ),
			(int) ( $row['state'] ?? 1 ),
			(int) ( $row['size'] ?? 0 ),
			(int) ( $row['hits'] ?? 0 ),
			(string) ( $row['created_at'] ?? '' ),
			(string) ( $row['expires_at'] ?? '' ),
			(string) ( $row['last_hit_at'] ?? '' ),
			isset( $row['flushed_at'] ) ? (string) $row['flushed_at'] : null
		);
	}
}
