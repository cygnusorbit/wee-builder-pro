<?php
/**
 * Scoring and gates.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Gates;
use WeeBuilderPro\CloneEngine\Scorer;
use WeeBuilderPro\CloneEngine\Settings;

class CloneScorerTest extends WP_UnitTestCase {

	public function test_colours_are_exact_at_tolerance_zero_and_forms_are_equal(): void {
		$s = Settings::defaults();

		$this->assertTrue( Scorer::g3( array( 'color' => '#ff0000' ), array( 'color' => 'rgb(255, 0, 0)' ), $s )['pass'] );
		$this->assertFalse( Scorer::g3( array( 'color' => '#ff0000' ), array( 'color' => 'rgb(254, 0, 0)' ), $s )['pass'] );
		$this->assertTrue( Scorer::g3( array( 'color' => '#ff0000' ), array( 'color' => 'rgb(254, 0, 0)' ), array( 'tol_colour' => 1 ) + $s )['pass'] );
	}

	public function test_sizes_use_the_px_tolerance_but_font_size_is_exact(): void {
		$s = Settings::defaults();

		$this->assertTrue( Scorer::g3( array( 'paddingTop' => '16px' ), array( 'paddingTop' => '17px' ), $s )['pass'] );
		$this->assertFalse( Scorer::g3( array( 'paddingTop' => '16px' ), array( 'paddingTop' => '18px' ), $s )['pass'] );
		$this->assertFalse( Scorer::g3( array( 'fontSize' => '16px' ), array( 'fontSize' => '17px' ), $s )['pass'] );
		$this->assertTrue( Scorer::g3( array( 'fontFamily' => '"Archivo", sans-serif' ), array( 'fontFamily' => 'archivo' ), $s )['pass'] );
	}

	public function test_missing_values_and_empty_references_fail(): void {
		$s = Settings::defaults();

		$r = Scorer::g3( array( 'color' => '#000', 'margin' => '4px' ), array( 'color' => '#000' ), $s );
		$this->assertFalse( $r['pass'] );
		$this->assertSame( 'margin', $r['diffs'][0]['prop'] );
		$this->assertFalse( Scorer::g3( array(), array(), $s )['pass'] );
	}

	public function test_g4_is_per_view_never_averaged_and_needs_every_wanted_view(): void {
		$s    = Settings::defaults();
		$want = array( '1440:light', '768:light' );

		$ok = Scorer::g4( array( array( 'vw' => 1440, 'match' => 99.5 ), array( 'vw' => 768, 'match' => 99.2 ) ), $s, $want );
		$this->assertTrue( $ok['pass'] );

		$avg = Scorer::g4( array( array( 'vw' => 1440, 'match' => 100 ), array( 'vw' => 768, 'match' => 97 ) ), $s, $want );
		$this->assertFalse( $avg['pass'], 'an average of 98.5 must not hide a failing view' );
		$this->assertSame( array( '768:light' ), $avg['failed'] );

		$gone = Scorer::g4( array( array( 'vw' => 1440, 'match' => 100 ) ), $s, $want );
		$this->assertSame( array( '768:light' ), $gone['missing'] );
		$this->assertFalse( $gone['pass'] );
	}

	public function test_a_mask_without_a_reason_fails_g4(): void {
		$r = Scorer::g4( array( array( 'vw' => 1440, 'match' => 100, 'masks' => array( array( 'selector' => '.hero' ) ) ) ), Settings::defaults(), array( '1440:light' ) );

		$this->assertFalse( $r['pass'] );
		$this->assertNotEmpty( $r['problems'] );
	}

	public function test_not_run_is_never_a_pass_and_a_pass_needs_evidence(): void {
		$this->assertIsString( Gates::record( array(), 'g7', 'pass', '' ) );
		$this->assertIsString( Gates::record( array(), 'g99', 'pass', 'x' ) );

		$book = Gates::record( array(), 'g7', 'pass', 'Chrome, Safari, Firefox, Edge: all four checked' );
		$sum  = Gates::summary( $book );

		$this->assertSame( 1, $sum['passed'] );
		$this->assertContains( 'g1', $sum['not_run'] );
		$this->assertFalse( $sum['complete'] );
	}
}
