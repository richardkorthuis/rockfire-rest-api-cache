<?php
/**
 * Aggregate numbers about the cache.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Storage;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable cache statistics of the current site.
 *
 * Its properties are private and read as `$stats->total` through {@see Read_Only_Trait}; an assignment from outside
 * throws an `\Error`.
 *
 * @since 1.0.0
 *
 * @property-read int $active      Entries that are active and not expired.
 * @property-read int $flushed     Entries in state flushed.
 * @property-read int $expired     Entries that are active but past their expiry.
 * @property-read int $total       All entries.
 * @property-read int $total_bytes Sum of the payload sizes.
 * @property-read int $tag_rows    Rows in the tags table.
 */
final class Stats {

	use Read_Only_Trait;

	/**
	 * Entries that are active and not expired.
	 *
	 * @var int
	 */
	private int $active;

	/**
	 * Entries in state flushed.
	 *
	 * @var int
	 */
	private int $flushed;

	/**
	 * Entries that are active but past their expiry.
	 *
	 * @var int
	 */
	private int $expired;

	/**
	 * All entries.
	 *
	 * @var int
	 */
	private int $total;

	/**
	 * Sum of the payload sizes.
	 *
	 * @var int
	 */
	private int $total_bytes;

	/**
	 * Rows in the tags table.
	 *
	 * @var int
	 */
	private int $tag_rows;

	/**
	 * Constructor.
	 *
	 * @param int $active      Entries that are active and not expired.
	 * @param int $flushed     Entries in state flushed.
	 * @param int $expired     Entries that are active but past their expiry.
	 * @param int $total       All entries.
	 * @param int $total_bytes Sum of the payload sizes.
	 * @param int $tag_rows    Rows in the tags table.
	 */
	public function __construct(
		int $active,
		int $flushed,
		int $expired,
		int $total,
		int $total_bytes,
		int $tag_rows
	) {
		$this->active      = $active;
		$this->flushed     = $flushed;
		$this->expired     = $expired;
		$this->total       = $total;
		$this->total_bytes = $total_bytes;
		$this->tag_rows    = $tag_rows;
	}
}
