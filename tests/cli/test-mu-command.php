<?php
/**
 * Tests for the WP-CLI command `wp rfrac mu` (install, remove).
 *
 * The command runs in-process against WP-CLI's execution logger; `WP_CLI::error()` throws instead of exiting.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Cli\Mu_Command;
use Rockfire\Rest_Api_Cache\Install\Mu_Installer;
use Rockfire\Rest_Api_Cache\Install\Mu_Status;
use Rockfire\Rest_Api_Cache\Names;

require_once dirname( __DIR__, 2 ) . '/vendor/wp-cli/wp-cli/php/utils.php';

/**
 * @covers \Rockfire\Rest_Api_Cache\Cli\Mu_Command
 */
class Test_Mu_Command extends Rfrac_Test_Case {

	/**
	 * The captured WP-CLI output.
	 *
	 * @var \WP_CLI\Loggers\Execution
	 */
	private $logger;

	/**
	 * Temp directories created by the test.
	 *
	 * @var string[]
	 */
	private array $dirs = array();

	public function set_up() {
		parent::set_up();
		$this->logger = new \WP_CLI\Loggers\Execution();
		\WP_CLI::set_logger( $this->logger );
		$this->set_capture_exit( true );
	}

	public function tear_down() {
		$this->set_capture_exit( false );
		foreach ( $this->dirs as $dir ) {
			$this->remove_dir( $dir );
		}
		$this->dirs = array();
		delete_option( Mu_Installer::OPTION_NOTICE );
		parent::tear_down();
	}

	private function temp_dir(): string {
		$dir          = rtrim( sys_get_temp_dir(), '/\\' ) . '/rfrac-mu-cli-' . bin2hex( random_bytes( 4 ) );
		$this->dirs[] = $dir;
		mkdir( $dir, 0755, true );
		return str_replace( '\\', '/', $dir );
	}

	private function remove_dir( string $dir ): void {
		if ( ! file_exists( $dir ) ) {
			return;
		}
		if ( is_dir( $dir ) ) {
			foreach ( (array) scandir( $dir ) as $entry ) {
				if ( '.' !== $entry && '..' !== $entry ) {
					$this->remove_dir( $dir . '/' . $entry );
				}
			}
			rmdir( $dir );
			return;
		}
		unlink( $dir );
	}

	private function installer( string $dir ): Mu_Installer {
		return new Mu_Installer( 'rockfire-rest-api-cache/rockfire-rest-api-cache.php', dirname( __DIR__, 2 ) . '/mu-plugin/' . Names::MU_FILE, '9.8.7', $dir );
	}

	/**
	 * Run a command callback and capture its output.
	 *
	 * @param callable $callback Callback.
	 *
	 * @return array{stdout:string,stderr:string,error:?string}
	 */
	private function run_cli( callable $callback ): array {
		$this->logger->stdout = '';
		$this->logger->stderr = '';
		$error                = null;
		$this->logger->ob_start();
		try {
			$callback();
		} catch ( \WP_CLI\ExitException $e ) {
			$error = 'exit';
		} finally {
			$this->logger->ob_end();
		}
		return array(
			'stdout' => $this->logger->stdout,
			'stderr' => $this->logger->stderr,
			'error'  => $error,
		);
	}

	/**
	 * WP_CLI::$capture_exit is private; toggle it so `WP_CLI::error()` throws instead of exiting.
	 *
	 * @param bool $value New value.
	 */
	private function set_capture_exit( bool $value ): void {
		$property = ( new ReflectionClass( 'WP_CLI' ) )->getProperty( 'capture_exit' );
		$property->setAccessible( true );
		$property->setValue( null, $value );
	}

	// ---------- install ----------

	public function test_install_writes_the_file_and_names_its_path(): void {
		$installer = $this->installer( $this->temp_dir() );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertStringContainsString( 'Success: Installed the must-use file: ' . $installer->target_path(), $out['stdout'] );
		$this->assertSame( Mu_Status::CURRENT(), $installer->status() );
	}

	public function test_install_of_a_current_file_succeeds_without_writing(): void {
		$installer = $this->installer( $this->temp_dir() );
		$installer->install();
		touch( $installer->target_path(), time() - 3600 );
		clearstatcache( true, $installer->target_path() );
		$mtime = filemtime( $installer->target_path() );
		delete_option( Mu_Installer::OPTION_NOTICE );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertStringContainsString( 'already up to date', $out['stdout'] );
		clearstatcache( true, $installer->target_path() );
		$this->assertSame( $mtime, filemtime( $installer->target_path() ) );
		$this->assertFalse( get_option( Mu_Installer::OPTION_NOTICE ), 'No install attempt is recorded.' );
	}

	public function test_install_replaces_an_outdated_file(): void {
		$installer = $this->installer( $this->temp_dir() );
		file_put_contents( $installer->target_path(), "<?php\n// An old loader.\n" );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertSame( $installer->desired_content(), file_get_contents( $installer->target_path() ) );
	}

	public function test_install_ignores_disallowed_file_mods(): void {
		add_filter( 'file_mod_allowed', '__return_false' );
		$installer = $this->installer( $this->temp_dir() );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertSame( Mu_Status::CURRENT(), $installer->status() );
	}

	public function test_install_that_fails_is_an_error_with_the_reason(): void {
		$base = $this->temp_dir();
		file_put_contents( $base . '/blocker', 'x' );
		$installer = $this->installer( $base . '/blocker/mu-plugins' );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertSame( 'exit', $out['error'] );
		$this->assertStringContainsString( 'could not be installed', $out['stderr'] );
		$this->assertStringContainsString( 'The must-use plugins directory is not writable.', $out['stderr'] );
		$this->assertFileDoesNotExist( $installer->target_path() );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_install_refuses_when_disabled_by_the_constant(): void {
		define( 'RFRAC_DISABLE_MU_INSTALL', true );
		$installer = $this->installer( $this->temp_dir() );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->install( array(), array() ) );

		$this->assertSame( 'exit', $out['error'] );
		$this->assertStringContainsString( 'RFRAC_DISABLE_MU_INSTALL', $out['stderr'] );
		$this->assertFileDoesNotExist( $installer->target_path() );
	}

	// ---------- remove ----------

	public function test_remove_deletes_the_file(): void {
		$installer = $this->installer( $this->temp_dir() );
		$installer->install();

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->remove( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertStringContainsString( 'Success: Removed the must-use file: ' . $installer->target_path(), $out['stdout'] );
		$this->assertFileDoesNotExist( $installer->target_path() );
	}

	public function test_remove_without_a_file_succeeds(): void {
		$installer = $this->installer( $this->temp_dir() );

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->remove( array(), array() ) );

		$this->assertNull( $out['error'] );
		$this->assertStringContainsString( 'There is no must-use file to remove', $out['stdout'] );
	}

	public function test_remove_that_fails_is_an_error(): void {
		$installer = $this->installer( $this->temp_dir() );
		mkdir( $installer->target_path() ); // A directory in the way: it is not deleted as a file.

		$out = $this->run_cli( fn() => ( new Mu_Command( $installer ) )->remove( array(), array() ) );

		$this->assertSame( 'exit', $out['error'] );
		$this->assertStringContainsString( 'could not be removed', $out['stderr'] );
	}

	// ---------- registration ----------

	/**
	 * @dataProvider subcommands
	 */
	public function test_docblocks_declare_the_subcommand_and_no_options( string $method ): void {
		$doc = ( new ReflectionMethod( Mu_Command::class, $method ) )->getDocComment();
		$this->assertIsString( $doc );
		$parser = new \WP_CLI\DocParser( $doc );

		$this->assertSame( $method, $parser->get_tag( 'subcommand' ) );
		$this->assertNotSame( '', $parser->get_shortdesc() );
		$extract = new ReflectionMethod( \WP_CLI\Dispatcher\Subcommand::class, 'extract_synopsis' );
		$extract->setAccessible( true );
		$synopsis = $extract->invoke( null, $parser->get_longdesc() );
		$this->assertSame( '', $synopsis, 'The subcommand takes no arguments.' );
	}

	/**
	 * @return array<string,array{string}>
	 */
	public static function subcommands(): array {
		return array(
			'install' => array( 'install' ),
			'remove'  => array( 'remove' ),
		);
	}
}
