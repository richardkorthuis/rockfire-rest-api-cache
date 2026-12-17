<?php
/**
 * WP-CLI command `wp rfrac mu`: install and remove the must-use file.
 *
 * @since 1.1.0
 *
 * @package    Rockfire_Rest_Api_Cache
 * @subpackage Rockfire_Rest_Api_Cache/Cli
 */

namespace Rockfire\Rest_Api_Cache\Cli;

use Rockfire\Rest_Api_Cache\Admin\Mu_Help;
use Rockfire\Rest_Api_Cache\Install\Mu_Installer;
use Rockfire\Rest_Api_Cache\Install\Mu_Status;

defined( 'ABSPATH' ) || exit;

/**
 * Install or remove the must-use file that serves cache hits early.
 *
 * Meant for deploy scripts: run `wp rfrac mu install` after the release is in place. The file is written to the
 * must-use plugins directory of the WordPress installation the command runs on (`WPMU_PLUGIN_DIR`).
 *
 * @since 1.1.0
 */
class Mu_Command extends \WP_CLI_Command {

	/**
	 * Must-use file installer.
	 *
	 * @var Mu_Installer
	 */
	private Mu_Installer $installer;

	/**
	 * Constructor.
	 *
	 * @param Mu_Installer $installer Must-use file installer.
	 */
	public function __construct( Mu_Installer $installer ) {
		parent::__construct();
		$this->installer = $installer;
	}

	/**
	 * Install the must-use file, or bring an outdated copy up to date.
	 *
	 * Writes the file built from the plugin's template atomically and verifies it. Does nothing, and succeeds, when the file is already up to date, so it is safe to run on every deploy. Unlike the admin button, it also installs when DISALLOW_FILE_MODS is set: running it is an explicit choice of whoever controls the server. It still refuses when RFRAC_DISABLE_MU_INSTALL is set. Exits with an error when the file cannot be installed; the plugin then serves cache hits in fallback mode.
	 *
	 * ## EXAMPLES
	 *
	 *     wp rfrac mu install
	 *
	 * @subcommand install
	 *
	 * @param array<int,string>   $args       Positional arguments.
	 * @param array<string,mixed> $assoc_args Associative arguments.
	 *
	 * @return void
	 */
	public function install( $args, $assoc_args ) {
		$target = $this->installer->target_path();
		$status = $this->installer->status();

		if ( Mu_Status::DISABLED() === $status ) {
			\WP_CLI::error( Mu_Help::reason( 'disabled' ) );
		}
		if ( Mu_Status::CURRENT() === $status ) {
			/* translators: %s: absolute path of the must-use file */
			\WP_CLI::success( sprintf( __( 'The must-use file is already up to date: %s', 'rockfire-rest-api-cache' ), $target ) );
			return;
		}

		if ( Mu_Status::CURRENT() === $this->installer->install( false ) ) {
			/* translators: %s: absolute path of the must-use file */
			\WP_CLI::success( sprintf( __( 'Installed the must-use file: %s', 'rockfire-rest-api-cache' ), $target ) );
			return;
		}

		$code   = $this->installer->last_result()['code'] ?? '';
		$reason = Mu_Help::reason( $code );
		\WP_CLI::error(
			sprintf(
				/* translators: 1: absolute path of the must-use file, 2: the reason, a full sentence */
				__( 'The must-use file %1$s could not be installed. %2$s', 'rockfire-rest-api-cache' ),
				$target,
				'' !== $reason ? $reason : $code
			)
		);
	}

	/**
	 * Remove the must-use file.
	 *
	 * The plugin then serves cache hits in fallback mode, on every site of a multisite network. Succeeds when there is no file to remove.
	 *
	 * ## EXAMPLES
	 *
	 *     wp rfrac mu remove
	 *
	 * @subcommand remove
	 *
	 * @param array<int,string>   $args       Positional arguments.
	 * @param array<string,mixed> $assoc_args Associative arguments.
	 *
	 * @return void
	 */
	public function remove( $args, $assoc_args ) {
		$target = $this->installer->target_path();
		clearstatcache( true, $target );
		if ( ! file_exists( $target ) ) {
			/* translators: %s: absolute path of the must-use file */
			\WP_CLI::success( sprintf( __( 'There is no must-use file to remove: %s', 'rockfire-rest-api-cache' ), $target ) );
			return;
		}

		if ( ! $this->installer->remove( true ) ) {
			/* translators: %s: absolute path of the must-use file */
			\WP_CLI::error( sprintf( __( 'The must-use file %s could not be removed.', 'rockfire-rest-api-cache' ), $target ) );
		}
		/* translators: %s: absolute path of the must-use file */
		\WP_CLI::success( sprintf( __( 'Removed the must-use file: %s', 'rockfire-rest-api-cache' ), $target ) );
	}
}
