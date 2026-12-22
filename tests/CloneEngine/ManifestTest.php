<?php
/**
 * Clone manifest: flattening, bottom-up promotion, coverage, ledger cleaning, run gate.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Manifest;
use WeeBuilderPro\CloneEngine\RunAbilities;
use WeeBuilderPro\CloneEngine\Runs;
use WeeBuilderPro\CloneEngine\Settings;

class CloneManifestTest extends WP_UnitTestCase {

	private function spec(): array {
		return array( 'pages' => array( array( 'name' => 'Home', 'children' => array(
			array( 'name' => 'Hero', 'children' => array( array( 'name' => 'Title', 'type' => 'heading' ), array( 'name' => 'CTA', 'type' => 'button' ) ) ),
			array( 'name' => 'Footer', 'children' => array( array( 'name' => 'Links', 'type' => 'nav' ) ) ),
		) ) ) );
	}

	public function test_spec_is_flattened_with_levels_and_parents(): void {
		$u = Manifest::from_spec( $this->spec() );

		$this->assertCount( 6, $u );
		$this->assertSame( 'page', $u[0]['level'] );
		$this->assertSame( 'section', $u[1]['level'] );
		$this->assertSame( 'u2', $u[2]['parent'] );
		$this->assertSame( 'queued', $u[3]['status'] );
	}

	public function test_bad_specs_are_refused(): void {
		$this->assertIsString( Manifest::from_spec( array() ) );
		$deep = array( 'pages' => array( array( 'children' => array( array( 'children' => array( array( 'children' => array( array( 'children' => array( array() ) ) ) ) ) ) ) ) ) );
		$this->assertIsString( Manifest::from_spec( $deep ) );
	}

	public function test_a_parent_passes_only_after_its_children(): void {
		$u = Manifest::from_spec( $this->spec() );

		$this->assertIsString( Manifest::set_status( $u, 'u2', 'passed' ) );

		$u = Manifest::set_status( $u, 'u3', 'passed' );
		$u = Manifest::set_status( $u, 'u4', 'passed' );
		$u = Manifest::set_status( $u, 'u2', 'passed' );

		$this->assertIsArray( $u );
		$this->assertSame( 'passed', $u[1]['status'] );
		$this->assertIsString( Manifest::set_status( $u, 'u3', 'bogus' ) );
		$this->assertIsString( Manifest::set_status( $u, 'nope', 'mapped' ) );
	}

	public function test_coverage_counts_native_against_fixed_per_section(): void {
		$u = Manifest::from_spec( $this->spec() );
		$u = Manifest::set_status( $u, 'u3', 'mapped', 'catalog' );
		$u = Manifest::set_status( $u, 'u4', 'mapped', 'fix' );

		$c = Manifest::coverage( $u );

		$this->assertSame( 1, $c[0]['native'] );
		$this->assertSame( 1, $c[0]['fixed'] );
		$this->assertSame( 0.5, $c[0]['ratio'] );
		$this->assertNull( $c[1]['ratio'] );
	}

	public function test_gap_rows_are_cleaned(): void {
		$g = Manifest::clean_gap( array( 'gap' => 'No hover control', 'layer' => 'weird', 'status' => 'nope' ) );

		$this->assertSame( 'other', $g['layer'] );
		$this->assertSame( 'open', $g['status'] );
	}

	public function test_runs_need_the_engine_on_and_confirm_live(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		delete_option( Runs::OPTION );

		$this->assertWPError( RunAbilities::create( array( 'run' => 'a1', 'spec' => $this->spec(), 'confirm_live' => true ) ) );

		Settings::save( Settings::sanitize( array( 'enabled' => true ) ) );

		$dry = RunAbilities::create( array( 'run' => 'a1', 'spec' => $this->spec(), 'dry_run' => true ) );
		$this->assertTrue( $dry['dry_run'] );
		$this->assertNull( Runs::get( 'a1' ) );
		$this->assertWPError( RunAbilities::create( array( 'run' => 'a1', 'spec' => $this->spec() ) ) );

		$made = RunAbilities::create( array( 'run' => 'a1', 'spec' => $this->spec(), 'confirm_live' => true ) );
		$this->assertSame( 6, $made['summary']['total'] );
		$this->assertWPError( RunAbilities::create( array( 'run' => 'a1', 'spec' => $this->spec(), 'confirm_live' => true ) ) );

		$gap = RunAbilities::gap_add( array( 'run' => 'a1', 'gap' => array( 'gap' => 'x', 'status' => 'wontfix' ), 'confirm_live' => true ) );
		$this->assertWPError( $gap );
	}
}
