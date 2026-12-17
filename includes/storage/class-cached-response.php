<?php
/**
 * A cache hit.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Storage;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable response returned by a store on a hit.
 *
 * Its properties are private and read as `$response->payload` through {@see Read_Only_Trait}; an assignment from
 * outside throws an `\Error`.
 *
 * @since 1.0.0
 *
 * @property-read int                  $entry_id   Entry id.
 * @property-read string               $cache_key  Cache key.
 * @property-read string               $payload    JSON payload.
 * @property-read array<string,string> $headers    Response headers.
 * @property-read int                  $created_at Creation time (Unix timestamp).
 * @property-read int                  $expires_at Expiry time (Unix timestamp).
 */
final class Cached_Response {

	use Read_Only_Trait;

	/**
	 * Entry id.
	 *
	 * @var int
	 */
	private int $entry_id;

	/**
	 * Cache key.
	 *
	 * @var string
	 */
	private string $cache_key;

	/**
	 * JSON payload.
	 *
	 * @var string
	 */
	private string $payload;

	/**
	 * Response headers.
	 *
	 * @var array<string,string>
	 */
	private array $headers;

	/**
	 * Creation time (Unix timestamp).
	 *
	 * @var int
	 */
	private int $created_at;

	/**
	 * Expiry time (Unix timestamp).
	 *
	 * @var int
	 */
	private int $expires_at;

	/**
	 * Constructor.
	 *
	 * @param int                  $entry_id   Entry id.
	 * @param string               $cache_key  Cache key.
	 * @param string               $payload    JSON payload.
	 * @param array<string,string> $headers    Response headers.
	 * @param int                  $created_at Creation time (Unix timestamp).
	 * @param int                  $expires_at Expiry time (Unix timestamp).
	 */
	public function __construct(
		int $entry_id,
		string $cache_key,
		string $payload,
		array $headers,
		int $created_at,
		int $expires_at
	) {
		$this->entry_id   = $entry_id;
		$this->cache_key  = $cache_key;
		$this->payload    = $payload;
		$this->headers    = $headers;
		$this->created_at = $created_at;
		$this->expires_at = $expires_at;
	}
}
