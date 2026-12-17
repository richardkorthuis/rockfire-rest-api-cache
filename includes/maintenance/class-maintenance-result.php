<?php
/**
 * Outcome of a maintenance run.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Maintenance;

use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of {@see Maintenance::run()}.
 *
 * Reaches site code as the argument of `rfrac/maintenance_completed`; the properties are private and read as
 * `$result->evicted` through {@see Read_Only_Trait}.
 *
 * @since 1.0.0
 *
 * @property-read string $context           Run context (`cron`, `admin`, `tools` or `cli`).
 * @property-read bool   $skipped           Whether the run was skipped because another run holds the lock.
 * @property-read int    $deleted_stale     Flushed and expired entries deleted.
 * @property-read int    $evicted           Active entries evicted to enforce the cap.
 * @property-read int    $backlog_remaining Flushed and expired entries left after the run (informational).
 * @property-read int    $entries_after     Active entries after the run.
 * @property-read bool   $complete          Whether the run finished its work: no budget or batch limit cut it short while work remained, and the active entries are within the cap.
 * @property-read int    $duration_ms       Duration in milliseconds.
 * @property-read int    $finished_at       Unix timestamp the run finished.
 * @property-read bool   $stalled           Whether the run is incomplete, deleted nothing and was not cut by a limit (e.g. deletes keep failing); no continuation is scheduled then.
 */
final class Maintenance_Result {

	use Read_Only_Trait;

	/**
	 * Run context (`cron`, `admin`, `tools` or `cli`).
	 *
	 * @var string
	 */
	private string $context;

	/**
	 * Whether the run was skipped because another run holds the lock.
	 *
	 * @var bool
	 */
	private bool $skipped;

	/**
	 * Flushed and expired entries deleted.
	 *
	 * @var int
	 */
	private int $deleted_stale;

	/**
	 * Active entries evicted to enforce the cap.
	 *
	 * @var int
	 */
	private int $evicted;

	/**
	 * Flushed and expired entries left after the run (informational).
	 *
	 * @var int
	 */
	private int $backlog_remaining;

	/**
	 * Active entries after the run.
	 *
	 * @var int
	 */
	private int $entries_after;

	/**
	 * Whether the run finished its work: no budget or batch limit cut it short while work remained, and the active entries are within the cap.
	 *
	 * @var bool
	 */
	private bool $complete;

	/**
	 * Duration in milliseconds.
	 *
	 * @var int
	 */
	private int $duration_ms;

	/**
	 * Unix timestamp the run finished.
	 *
	 * @var int
	 */
	private int $finished_at;

	/**
	 * Whether the run is incomplete, deleted nothing and was not cut by a limit (e.g. deletes keep failing); no continuation is scheduled then.
	 *
	 * @var bool
	 */
	private bool $stalled;

	/**
	 * Constructor.
	 *
	 * @param string $context           Run context (`cron`, `admin`, `tools` or `cli`).
	 * @param bool   $skipped           Whether the run was skipped because another run holds the lock.
	 * @param int    $deleted_stale     Flushed and expired entries deleted.
	 * @param int    $evicted           Active entries evicted to enforce the cap.
	 * @param int    $backlog_remaining Flushed and expired entries left after the run (informational).
	 * @param int    $entries_after     Active entries after the run.
	 * @param bool   $complete          Whether the run finished its work: no budget or batch limit cut it short while work remained, and the active entries are within the cap.
	 * @param int    $duration_ms       Duration in milliseconds.
	 * @param int    $finished_at       Unix timestamp the run finished.
	 * @param bool   $stalled           Whether the run is incomplete, deleted nothing and was not cut by a limit (e.g. deletes keep failing); no continuation is scheduled then.
	 */
	public function __construct(
		string $context,
		bool $skipped,
		int $deleted_stale,
		int $evicted,
		int $backlog_remaining,
		int $entries_after,
		bool $complete,
		int $duration_ms,
		int $finished_at,
		bool $stalled = false
	) {
		$this->context           = $context;
		$this->skipped           = $skipped;
		$this->deleted_stale     = $deleted_stale;
		$this->evicted           = $evicted;
		$this->backlog_remaining = $backlog_remaining;
		$this->entries_after     = $entries_after;
		$this->complete          = $complete;
		$this->duration_ms       = $duration_ms;
		$this->finished_at       = $finished_at;
		$this->stalled           = $stalled;
	}

	/**
	 * The result as a plain array (the value stored in the last-run option).
	 *
	 * @return array<string,mixed>
	 */
	public function to_array(): array {
		return array(
			'context'           => $this->context,
			'skipped'           => $this->skipped,
			'deleted_stale'     => $this->deleted_stale,
			'evicted'           => $this->evicted,
			'backlog_remaining' => $this->backlog_remaining,
			'entries_after'     => $this->entries_after,
			'complete'          => $this->complete,
			'duration_ms'       => $this->duration_ms,
			'finished_at'       => $this->finished_at,
			'stalled'           => $this->stalled,
		);
	}
}
