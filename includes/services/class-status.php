<?php
/**
 * Status snapshot of the plugin.
 *
 * @since 1.0.0
 *
 * @package Rockfire_Rest_Api_Cache
 */

namespace Rockfire\Rest_Api_Cache\Services;

use Rockfire\Rest_Api_Cache\Install\Mu_Status;
use Rockfire\Rest_Api_Cache\Read_Only_Trait;

defined( 'ABSPATH' ) || exit;

/**
 * One immutable snapshot of the state of the plugin, shared by the Tools page, `wp rfrac status` and
 * Site Health. Built by {@see Status_Service::get()}.
 *
 * Beyond the status fields it carries `last_error` (the last failure recorded by `Failure_Recorder`,
 * option `rfrac_last_error`) and `migration_error` (option `rfrac_migration_error`), so the consumers
 * need not read those options themselves.
 *
 * The fields are private and read as properties through {@see Read_Only_Trait}; {@see self::with()} derives a
 * changed copy.
 *
 * @since 1.0.0
 *
 * @property-read string      $plugin_version        Plugin version.
 * @property-read int         $db_version            Stored schema version of the current site (0 when none).
 * @property-read int         $db_version_expected   Schema version the code expects.
 * @property-read bool|null   $tables_present        Whether both tables exist; null when not checked.
 * @property-read Mu_Status   $mu_status             State of the must-use file.
 * @property-read string      $mu_mode               Serving mode: `early` or `fallback`.
 * @property-read array{status:string,code:string,time:int}|null $mu_last_result Outcome of the last install attempt.
 * @property-read string      $mu_target_path        Path of the installed must-use file.
 * @property-read string      $mu_template_path      Path of the must-use template.
 * @property-read bool        $mu_dir_writable       Whether the must-use directory (or the directory to create) is writable.
 * @property-read string      $store_type            Name of the active store.
 * @property-read bool        $object_cache_detected Whether a persistent object cache is in use.
 * @property-read array{active:int,flushed:int,expired:int,total:int,size:int} $counts Entry counts and size.
 * @property-read int         $total_size            Total payload size in bytes.
 * @property-read int         $max_entries           Effective `max_entries` setting.
 * @property-read int         $backlog               Flushed and expired entries waiting to be deleted.
 * @property-read array<string,mixed>|null $last_maintenance Last maintenance result, or null.
 * @property-read int|null    $next_maintenance      Timestamp of the next scheduled maintenance, or null.
 * @property-read bool        $cron_disabled         Whether `DISABLE_WP_CRON` is set.
 * @property-read bool        $coexistence_blocked   Whether caching is paused for the original WP REST Cache.
 * @property-read array<string,string> $locked_settings Settings locked by a constant (key => constant name).
 * @property-read array{context:string,message:string,time:int,count:int}|null $last_error Last recorded failure.
 * @property-read string|null $migration_error       Last migration error message, or null.
 */
final class Status {

	use Read_Only_Trait;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	private string $plugin_version;

	/**
	 * Stored schema version of the current site (0 when none).
	 *
	 * @var int
	 */
	private int $db_version;

	/**
	 * Schema version the code expects.
	 *
	 * @var int
	 */
	private int $db_version_expected;

	/**
	 * Whether both tables exist; null when not checked.
	 *
	 * @var bool|null
	 */
	private ?bool $tables_present;

	/**
	 * State of the must-use file.
	 *
	 * @var Mu_Status
	 */
	private Mu_Status $mu_status;

	/**
	 * Serving mode: `early` or `fallback`.
	 *
	 * @var string
	 */
	private string $mu_mode;

	/**
	 * Outcome of the last install attempt.
	 *
	 * @var array{status:string,code:string,time:int}|null
	 */
	private ?array $mu_last_result;

	/**
	 * Path of the installed must-use file.
	 *
	 * @var string
	 */
	private string $mu_target_path;

	/**
	 * Path of the must-use template.
	 *
	 * @var string
	 */
	private string $mu_template_path;

	/**
	 * Whether the must-use directory (or the directory to create) is writable.
	 *
	 * @var bool
	 */
	private bool $mu_dir_writable;

	/**
	 * Name of the active store.
	 *
	 * @var string
	 */
	private string $store_type;

	/**
	 * Whether a persistent object cache is in use.
	 *
	 * @var bool
	 */
	private bool $object_cache_detected;

	/**
	 * Entry counts and size ({@see Cache_Service::stats()}).
	 *
	 * @var array{active:int,flushed:int,expired:int,total:int,size:int}
	 */
	private array $counts;

	/**
	 * Total payload size in bytes.
	 *
	 * @var int
	 */
	private int $total_size;

	/**
	 * Effective `max_entries` setting.
	 *
	 * @var int
	 */
	private int $max_entries;

	/**
	 * Flushed and expired entries waiting to be deleted.
	 *
	 * @var int
	 */
	private int $backlog;

	/**
	 * Last maintenance result (`Maintenance_Result::to_array()`), or null.
	 *
	 * @var array<string,mixed>|null
	 */
	private ?array $last_maintenance;

	/**
	 * Timestamp of the next scheduled maintenance, or null.
	 *
	 * @var int|null
	 */
	private ?int $next_maintenance;

	/**
	 * Whether `DISABLE_WP_CRON` is set.
	 *
	 * @var bool
	 */
	private bool $cron_disabled;

	/**
	 * Whether caching is paused for the original WP REST Cache.
	 *
	 * @var bool
	 */
	private bool $coexistence_blocked;

	/**
	 * Settings locked by a constant (key => constant name).
	 *
	 * @var array<string,string>
	 */
	private array $locked_settings;

	/**
	 * Last recorded failure.
	 *
	 * @var array{context:string,message:string,time:int,count:int}|null
	 */
	private ?array $last_error;

	/**
	 * Last migration error message, or null.
	 *
	 * @var string|null
	 */
	private ?string $migration_error;

	/**
	 * Constructor.
	 *
	 * @param string      $plugin_version        Plugin version.
	 * @param int         $db_version            Stored schema version of the current site (0 when none).
	 * @param int         $db_version_expected   Schema version the code expects.
	 * @param bool|null   $tables_present        Whether both tables exist; null when not checked.
	 * @param Mu_Status   $mu_status             State of the must-use file.
	 * @param string      $mu_mode               Serving mode: `early` or `fallback`.
	 * @param array|null  $mu_last_result        Outcome of the last install attempt.
	 * @phpstan-param array{status:string,code:string,time:int}|null $mu_last_result
	 * @param string      $mu_target_path        Path of the installed must-use file.
	 * @param string      $mu_template_path      Path of the must-use template.
	 * @param bool        $mu_dir_writable       Whether the must-use directory (or the directory to create) is writable.
	 * @param string      $store_type            Name of the active store.
	 * @param bool        $object_cache_detected Whether a persistent object cache is in use.
	 * @param array       $counts                Entry counts and size ({@see Cache_Service::stats()}).
	 * @phpstan-param array{active:int,flushed:int,expired:int,total:int,size:int} $counts
	 * @param int         $total_size            Total payload size in bytes.
	 * @param int         $max_entries           Effective `max_entries` setting.
	 * @param int         $backlog               Flushed and expired entries waiting to be deleted.
	 * @param array|null  $last_maintenance      Last maintenance result (`Maintenance_Result::to_array()`), or null.
	 * @phpstan-param array<string,mixed>|null $last_maintenance
	 * @param int|null    $next_maintenance      Timestamp of the next scheduled maintenance, or null.
	 * @param bool        $cron_disabled         Whether `DISABLE_WP_CRON` is set.
	 * @param bool        $coexistence_blocked   Whether caching is paused for the original WP REST Cache.
	 * @param array       $locked_settings       Settings locked by a constant (key => constant name).
	 * @phpstan-param array<string,string> $locked_settings
	 * @param array|null  $last_error            Last recorded failure.
	 * @phpstan-param array{context:string,message:string,time:int,count:int}|null $last_error
	 * @param string|null $migration_error       Last migration error message, or null.
	 */
	public function __construct(
		string $plugin_version,
		int $db_version,
		int $db_version_expected,
		?bool $tables_present,
		Mu_Status $mu_status,
		string $mu_mode,
		?array $mu_last_result,
		string $mu_target_path,
		string $mu_template_path,
		bool $mu_dir_writable,
		string $store_type,
		bool $object_cache_detected,
		array $counts,
		int $total_size,
		int $max_entries,
		int $backlog,
		?array $last_maintenance,
		?int $next_maintenance,
		bool $cron_disabled,
		bool $coexistence_blocked,
		array $locked_settings,
		?array $last_error = null,
		?string $migration_error = null
	) {
		$this->plugin_version        = $plugin_version;
		$this->db_version            = $db_version;
		$this->db_version_expected   = $db_version_expected;
		$this->tables_present        = $tables_present;
		$this->mu_status             = $mu_status;
		$this->mu_mode               = $mu_mode;
		$this->mu_last_result        = $mu_last_result;
		$this->mu_target_path        = $mu_target_path;
		$this->mu_template_path      = $mu_template_path;
		$this->mu_dir_writable       = $mu_dir_writable;
		$this->store_type            = $store_type;
		$this->object_cache_detected = $object_cache_detected;
		$this->counts                = $counts;
		$this->total_size            = $total_size;
		$this->max_entries           = $max_entries;
		$this->backlog               = $backlog;
		$this->last_maintenance      = $last_maintenance;
		$this->next_maintenance      = $next_maintenance;
		$this->cron_disabled         = $cron_disabled;
		$this->coexistence_blocked   = $coexistence_blocked;
		$this->locked_settings       = $locked_settings;
		$this->last_error            = $last_error;
		$this->migration_error       = $migration_error;
	}

	/**
	 * A copy of this snapshot with some fields replaced; this snapshot stays as it is.
	 *
	 * The copy is built through the constructor, positionally: the properties are declared in the order of the
	 * constructor's parameters, so the values of `get_object_vars()` line up with them.
	 *
	 * @param array<string,mixed> $overrides Field name => new value; each name is one of the fields of this class.
	 *
	 * @return self
	 *
	 * @throws \InvalidArgumentException For a name that is not a field of the snapshot.
	 */
	public function with( array $overrides ): self {
		$fields  = get_object_vars( $this );
		$unknown = array_diff_key( $overrides, $fields );
		if ( array() !== $unknown ) {
			throw new \InvalidArgumentException( sprintf( 'Unknown status field: %s', esc_html( implode( ', ', array_keys( $unknown ) ) ) ) );
		}

		return new self( ...array_values( array_merge( $fields, $overrides ) ) );
	}
}
