<?php
/**
 * Tests for the Status snapshot: its read-only fields and Status::with().
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Plugin;
use Rockfire\Rest_Api_Cache\Services\Status;

/**
 * @covers \Rockfire\Rest_Api_Cache\Services\Status
 */
class Test_Status extends WP_UnitTestCase {

	/**
	 * Every field of the snapshot, in the order of the constructor.
	 *
	 * @var string[]
	 */
	private const FIELDS = array(
		'plugin_version',
		'db_version',
		'db_version_expected',
		'tables_present',
		'mu_status',
		'mu_mode',
		'mu_last_result',
		'mu_target_path',
		'mu_template_path',
		'mu_dir_writable',
		'store_type',
		'object_cache_detected',
		'counts',
		'total_size',
		'max_entries',
		'backlog',
		'last_maintenance',
		'next_maintenance',
		'cron_disabled',
		'coexistence_blocked',
		'locked_settings',
		'last_error',
		'migration_error',
	);

	/**
	 * The snapshot every test starts from, built positionally with a distinct value per field.
	 *
	 * @return Status
	 */
	private function base(): Status {
		return new Status(
			'1.2.3',
			3,
			4,
			true,
			Plugin::instance()->status_service()->mu_status(),
			'early',
			array(
				'status' => 'missing',
				'code'   => 'copy_failed',
				'time'   => 1700000000,
			),
			'/wp-content/mu-plugins/rfrac.php',
			'/plugin/mu-plugin/rfrac.php',
			true,
			'database',
			false,
			array(
				'active'  => 3,
				'flushed' => 1,
				'expired' => 2,
				'total'   => 6,
				'size'    => 2048,
			),
			2048,
			500,
			7,
			array( 'deleted' => 5 ),
			1700000600,
			false,
			true,
			array( 'max_entries' => 'RFRAC_MAX' ),
			array(
				'context' => 'capture',
				'message' => 'Boom.',
				'time'    => 1700000100,
				'count'   => 2,
			),
			'A migration failed.'
		);
	}

	/**
	 * Assert that every field but the given ones is identical in both snapshots.
	 *
	 * @param Status   $expected Snapshot to compare against.
	 * @param Status   $actual   Snapshot to compare.
	 * @param string[] $except   Fields that are allowed to differ.
	 */
	private function assert_same_fields( Status $expected, Status $actual, array $except = array() ): void {
		foreach ( self::FIELDS as $field ) {
			if ( in_array( $field, $except, true ) ) {
				continue;
			}
			$this->assertSame( $expected->$field, $actual->$field, $field );
		}
	}

	/**
	 * Every field name, one per data set.
	 *
	 * @return array<string,array{0:string}>
	 */
	public function fields(): array {
		$sets = array();
		foreach ( self::FIELDS as $field ) {
			$sets[ $field ] = array( $field );
		}
		return $sets;
	}

	public function test_fields_are_read_like_properties(): void {
		$status = $this->base();

		$this->assertSame( '1.2.3', $status->plugin_version );
		$this->assertSame( 3, $status->db_version );
		$this->assertSame( 4, $status->db_version_expected );
		$this->assertTrue( $status->tables_present );
		$this->assertSame( Plugin::instance()->status_service()->mu_status(), $status->mu_status );
		$this->assertSame( 'early', $status->mu_mode );
		$this->assertSame( 'copy_failed', $status->mu_last_result['code'] );
		$this->assertSame( 2048, $status->counts['size'] );
		$this->assertSame( 7, $status->backlog );
		$this->assertSame( 1700000600, $status->next_maintenance );
		$this->assertSame( array( 'max_entries' => 'RFRAC_MAX' ), $status->locked_settings );
		$this->assertSame( 'A migration failed.', $status->migration_error );
	}

	public function test_the_last_error_and_the_migration_error_default_to_null(): void {
		$mu_status = $this->base()->mu_status;
		$short     = new Status( '1.0.0', 1, 1, null, $mu_status, 'early', null, '/a', '/b', true, 'database', false, array(), 0, 0, 0, null, null, false, false, array() );

		$this->assertNull( $short->tables_present );
		$this->assertNull( $short->last_error );
		$this->assertNull( $short->migration_error );
	}

	/**
	 * AC-1: with() returns a new snapshot that differs in the overridden field only.
	 */
	public function test_with_replaces_one_field_and_leaves_the_rest_and_the_original(): void {
		$base    = $this->base();
		$changed = $base->with( array( 'mu_mode' => 'off' ) );

		$this->assertInstanceOf( Status::class, $changed );
		$this->assertNotSame( $base, $changed );
		$this->assertSame( 'off', $changed->mu_mode );
		$this->assert_same_fields( $base, $changed, array( 'mu_mode' ) );
		$this->assertSame( 'early', $base->mu_mode, 'The original is unchanged.' );
	}

	public function test_with_replaces_several_fields_in_one_call(): void {
		$base    = $this->base();
		$changed = $base->with(
			array(
				'backlog'          => 1001,
				'next_maintenance' => null,
				'last_error'       => null,
				'counts'           => array(
					'active'  => 0,
					'flushed' => 0,
					'expired' => 0,
					'total'   => 0,
					'size'    => 0,
				),
			)
		);

		$this->assertSame( 1001, $changed->backlog );
		$this->assertNull( $changed->next_maintenance );
		$this->assertNull( $changed->last_error );
		$this->assertSame( 0, $changed->counts['total'] );
		$this->assert_same_fields( $base, $changed, array( 'backlog', 'next_maintenance', 'last_error', 'counts' ) );
		$this->assertSame( 7, $base->backlog );
		$this->assertSame( 1700000600, $base->next_maintenance );
	}

	public function test_with_ignores_the_order_of_the_overrides(): void {
		$base    = $this->base();
		$changed = $base->with(
			array(
				'migration_error' => null,
				'plugin_version'  => '9.9.9',
			)
		);

		$this->assertSame( '9.9.9', $changed->plugin_version );
		$this->assertNull( $changed->migration_error );
		$this->assert_same_fields( $base, $changed, array( 'plugin_version', 'migration_error' ) );
	}

	/**
	 * AC-2: a name that is not a field is refused.
	 */
	public function test_with_throws_for_an_unknown_field(): void {
		$this->expectException( \InvalidArgumentException::class );
		$this->expectExceptionMessage( 'no_such_field' );

		$this->base()->with( array( 'no_such_field' => 1 ) );
	}

	public function test_with_throws_when_one_name_among_valid_ones_is_unknown(): void {
		$base = $this->base();

		try {
			$base->with(
				array(
					'mu_mode'  => 'off',
					'backlogg' => 1,
				)
			);
			$this->fail( 'An unknown field must throw.' );
		} catch ( \InvalidArgumentException $e ) {
			$this->assertStringContainsString( 'backlogg', $e->getMessage() );
		}

		$this->assertSame( 'early', $base->mu_mode );
	}

	public function test_with_throws_for_a_numeric_key(): void {
		$this->expectException( \InvalidArgumentException::class );

		$this->base()->with( array( 'early' ) );
	}

	/**
	 * AC-3: no overrides give another instance with equal fields.
	 */
	public function test_with_nothing_gives_a_different_instance_with_the_same_fields(): void {
		$base = $this->base();
		$copy = $base->with( array() );

		$this->assertNotSame( $base, $copy );
		$this->assert_same_fields( $base, $copy );
		$this->assertEquals( $base, $copy );
	}

	public function test_a_derived_snapshot_derives_again(): void {
		$base  = $this->base();
		$first = $base->with( array( 'mu_mode' => 'fallback' ) );
		$last  = $first->with( array( 'backlog' => 1 ) );

		$this->assertSame( 'fallback', $last->mu_mode );
		$this->assertSame( 1, $last->backlog );
		$this->assertSame( 7, $first->backlog );
		$this->assertSame( 'early', $base->mu_mode );
	}

	/**
	 * AC-4: the dimension read of the last install result falls back to an empty string.
	 */
	public function test_the_last_install_code_reads_as_empty_when_there_is_no_result(): void {
		$status = $this->base()->with( array( 'mu_last_result' => null ) );

		$this->assertSame( '', $status->mu_last_result['code'] ?? '' );
		$this->assertFalse( isset( $status->mu_last_result ) );
	}

	public function test_the_last_install_code_reads_as_the_code_of_the_result(): void {
		$status = $this->base()->with(
			array(
				'mu_last_result' => array(
					'status' => 'missing',
					'code'   => 'copy_failed',
					'time'   => 1,
				),
			)
		);

		$this->assertSame( 'copy_failed', $status->mu_last_result['code'] ?? '' );
		$this->assertTrue( isset( $status->mu_last_result ) );
	}

	/**
	 * AC-6: assigning a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider fields
	 *
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_assigned_from_outside( string $field ): void {
		$status = $this->base();
		$before = $status->$field;

		try {
			$status->$field = 'changed';
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . Status::class . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $status->$field );
	}

	/**
	 * AC-6: unsetting a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider fields
	 *
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_unset_from_outside( string $field ): void {
		$status = $this->base();
		$before = $status->$field;

		try {
			unset( $status->$field );
			$this->fail( 'An unset from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . Status::class . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $status->$field );
	}

	public function test_a_name_the_class_does_not_declare_cannot_be_assigned_or_read(): void {
		$status = $this->base();

		try {
			$status->extra = 1;
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertStringContainsString( 'Cannot modify readonly property', $e->getMessage() );
		}

		$this->expectException( \Error::class );
		$this->expectExceptionMessage( 'Undefined property: ' . Status::class . '::$extra' );
		$status->extra;
	}
}
