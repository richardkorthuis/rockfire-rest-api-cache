<?php
/**
 * Tests for the read-only fields of the legacy value objects: Finding, Import_Report, Translation_Note and Translation.
 *
 * @package Rockfire_Rest_Api_Cache
 */

use Rockfire\Rest_Api_Cache\Config\Validation_Result;
use Rockfire\Rest_Api_Cache\Legacy\Finding;
use Rockfire\Rest_Api_Cache\Legacy\Import_Report;
use Rockfire\Rest_Api_Cache\Legacy\Translation;
use Rockfire\Rest_Api_Cache\Legacy\Translation_Note;

/**
 * @covers \Rockfire\Rest_Api_Cache\Legacy\Finding
 * @covers \Rockfire\Rest_Api_Cache\Legacy\Import_Report
 * @covers \Rockfire\Rest_Api_Cache\Legacy\Translation_Note
 * @covers \Rockfire\Rest_Api_Cache\Legacy\Translation
 */
class Test_Legacy_Value_Objects extends WP_UnitTestCase {

	/**
	 * The fields of each value object, by kind.
	 *
	 * @var array<string,string[]>
	 */
	private const FIELDS = array(
		'finding'          => array( 'status', 'code', 'subject', 'message' ),
		'import_report'    => array( 'findings', 'counts', 'result', 'validation', 'dry_run' ),
		'translation_note' => array( 'code', 'source', 'namespace', 'endpoint', 'routes', 'values' ),
		'translation'      => array( 'rules', 'notes' ),
	);

	/**
	 * A finding.
	 *
	 * @return Finding
	 */
	private function finding(): Finding {
		return new Finding( Finding::ADJUSTED, 'max_ttl_raised', 'wp_rest_cache_timeout', 'The maximum lifetime was raised.' );
	}

	/**
	 * A report of two findings.
	 *
	 * @return Import_Report
	 */
	private function report(): Import_Report {
		return new Import_Report(
			array( $this->finding(), new Finding( Finding::IMPORTED, 'default_ttl', 'wp_rest_cache_timeout', 'The lifetime was imported.' ) ),
			Import_Report::RESULT_COMPILED,
			new Validation_Result(),
			false
		);
	}

	/**
	 * A translation note.
	 *
	 * @return Translation_Note
	 */
	private function note(): Translation_Note {
		return new Translation_Note( Translation_Note::VARY, Translation_Note::SOURCE_HEADERS, 'wp/v2', 'posts', array( '/wp/v2/posts' ), array( 'x-lang' ) );
	}

	/**
	 * A translation of one rule and one note.
	 *
	 * @return Translation
	 */
	private function translation(): Translation {
		$rule = array(
			'status'           => 'enabled',
			'match'            => 'exact',
			'ttl'              => null,
			'param_mode'       => 'all',
			'ignore_params'    => array(),
			'bypass_params'    => array(),
			'vary_headers'     => array(),
			'flush_post_types' => array(),
			'flush_taxonomies' => array(),
		);
		return new Translation( array( '/wp/v2/posts' => $rule ), array( $this->note() ) );
	}

	/**
	 * One value object by kind.
	 *
	 * @param string $kind Key of self::FIELDS.
	 *
	 * @return object
	 */
	private function make( string $kind ): object {
		if ( 'finding' === $kind ) {
			return $this->finding();
		}
		if ( 'import_report' === $kind ) {
			return $this->report();
		}
		if ( 'translation_note' === $kind ) {
			return $this->note();
		}
		return $this->translation();
	}

	/**
	 * Every field of every value object, one per data set.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	public function every_field(): array {
		$sets = array();
		foreach ( self::FIELDS as $kind => $fields ) {
			foreach ( $fields as $field ) {
				$sets[ $kind . '::' . $field ] = array( $kind, $field );
			}
		}
		return $sets;
	}

	public function test_a_finding_reads_like_a_value_object(): void {
		$finding = $this->finding();

		$this->assertSame( Finding::ADJUSTED, $finding->status );
		$this->assertSame( 'max_ttl_raised', $finding->code );
		$this->assertSame( 'wp_rest_cache_timeout', $finding->subject );
		$this->assertSame( 'The maximum lifetime was raised.', $finding->message );
		$this->assertTrue( $finding->is_problem() );
		$this->assertSame(
			array(
				'status'  => Finding::ADJUSTED,
				'code'    => 'max_ttl_raised',
				'subject' => 'wp_rest_cache_timeout',
				'message' => 'The maximum lifetime was raised.',
			),
			$finding->to_array()
		);
	}

	public function test_a_finding_built_from_its_stored_form_reads_the_same(): void {
		$finding = Finding::from_array( $this->finding()->to_array() );

		$this->assertInstanceOf( Finding::class, $finding );
		$this->assertSame( 'max_ttl_raised', $finding->code );
		$this->assertSame( 'The maximum lifetime was raised.', $finding->message );
	}

	public function test_an_import_report_reads_its_fields_and_counts(): void {
		$report = $this->report();

		$this->assertCount( 2, $report->findings );
		$this->assertSame( 'max_ttl_raised', $report->findings[0]->code );
		$this->assertSame(
			array(
				Finding::IMPORTED    => 1,
				Finding::KEPT        => 0,
				Finding::ADJUSTED    => 1,
				Finding::SKIPPED     => 0,
				Finding::UNSUPPORTED => 0,
			),
			$report->counts
		);
		$this->assertSame( 1, $report->counts[ Finding::ADJUSTED ] );
		$this->assertSame( Import_Report::RESULT_COMPILED, $report->result );
		$this->assertInstanceOf( Validation_Result::class, $report->validation );
		$this->assertFalse( $report->dry_run );
		$this->assertSame( 2, $report->to_array()['counts'][ Finding::IMPORTED ] + $report->to_array()['counts'][ Finding::ADJUSTED ] );
	}

	public function test_an_import_report_without_a_validation_reads_as_not_set(): void {
		$report = new Import_Report( array(), Import_Report::RESULT_DRY_RUN, null, true );

		$this->assertNull( $report->validation );
		$this->assertFalse( isset( $report->validation ) );
		$this->assertTrue( $report->dry_run );
		$this->assertSame( array(), $report->findings );
	}

	public function test_a_translation_note_reads_its_fields(): void {
		$note = $this->note();

		$this->assertSame( Translation_Note::VARY, $note->code );
		$this->assertSame( Translation_Note::SOURCE_HEADERS, $note->source );
		$this->assertSame( 'wp/v2', $note->namespace );
		$this->assertSame( 'posts', $note->endpoint );
		$this->assertSame( array( '/wp/v2/posts' ), $note->routes );
		$this->assertSame( array( 'x-lang' ), $note->values );
	}

	public function test_a_translation_note_defaults_its_routes_and_values_to_empty_lists(): void {
		$note = new Translation_Note( Translation_Note::NO_ROUTE, Translation_Note::SOURCE_ALLOWED, 'myplugin/v1', 'items' );

		$this->assertSame( array(), $note->routes );
		$this->assertSame( array(), $note->values );
		$this->assertSame( 'myplugin/v1', $note->namespace );
	}

	public function test_a_translation_reads_its_rules_and_notes(): void {
		$translation = $this->translation();

		$this->assertSame( array( '/wp/v2/posts' ), array_keys( $translation->rules ) );
		$this->assertSame( 'enabled', $translation->rules['/wp/v2/posts']['status'] );
		$this->assertCount( 1, $translation->notes );
		$this->assertSame( Translation_Note::VARY, $translation->notes[0]->code );
	}

	/**
	 * AC-6: assigning a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider every_field
	 *
	 * @param string $kind  Kind of value object.
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_assigned_from_outside( string $kind, string $field ): void {
		$object = $this->make( $kind );
		$before = $object->$field;

		try {
			$object->$field = 'changed';
			$this->fail( 'An assignment from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . get_class( $object ) . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $object->$field );
	}

	/**
	 * AC-6: unsetting a field from outside throws and leaves the value as it was.
	 *
	 * @dataProvider every_field
	 *
	 * @param string $kind  Kind of value object.
	 * @param string $field Field name.
	 */
	public function test_a_field_cannot_be_unset_from_outside( string $kind, string $field ): void {
		$object = $this->make( $kind );
		$before = $object->$field;

		try {
			unset( $object->$field );
			$this->fail( 'An unset from outside must throw.' );
		} catch ( \Error $e ) {
			$this->assertSame( 'Cannot modify readonly property ' . get_class( $object ) . '::$' . $field, $e->getMessage() );
		}

		$this->assertSame( $before, $object->$field );
	}

	public function test_an_undeclared_field_cannot_be_read(): void {
		$this->expectException( \Error::class );
		$this->expectExceptionMessage( 'Undefined property: ' . Finding::class . '::$nope' );

		$this->finding()->nope;
	}
}
