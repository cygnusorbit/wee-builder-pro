<?php
/**
 * G1 completeness check.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Completeness;
use WeeBuilderPro\CloneEngine\SpecBuilder;
use WeeBuilderPro\CloneEngine\Settings;

class CloneCompletenessTest extends WP_UnitTestCase {

	private function base(): array {
		return SpecBuilder::from_capture( array( 'url' => 'https://x.test/', 'vw' => 1440, 'root' => array( 'c' => array( array( 'k' => 'heading', 'tag' => 'h1', 't' => 'A', 'p' => '0.0' ) ) ) ) );
	}

	public function test_a_bare_desktop_capture_is_incomplete(): void {
		$r = Completeness::check( $this->base(), Settings::defaults() );

		$this->assertFalse( $r['complete'] );
		$this->assertContains( 'capture 768px light', $r['missing'] );
		$this->assertContains( 'theme layer', $r['missing'] );
		$this->assertContains( 'hover, focus and active states', $r['missing'] );
	}

	public function test_dark_is_required_once_the_site_has_dark_rules(): void {
		$theme = array( array( 'vw' => 1440, 'scheme' => 'light', 'dark_rules' => 3 ) );
		$spec  = SpecBuilder::with_layers( $this->base(), $theme, array() );
		$r     = Completeness::check( $spec, Settings::defaults() );

		$this->assertContains( 'capture 1440px dark', $r['missing'] );
		$this->assertNotContains( 'capture 1440px light', $r['missing'] );
	}

	public function test_everything_captured_is_complete(): void {
		$theme  = array();
		$states = array( array( 'states' => array( array( 'p' => '0.0', 'state' => 'hover', 's' => array( 'color' => 'red' ) ) ) ) );
		foreach ( array( 1440, 768, 390 ) as $w ) {
			$theme[] = array( 'vw' => $w, 'scheme' => 'light', 'dark_rules' => 0 );
		}
		$r = Completeness::check( SpecBuilder::with_layers( $this->base(), $theme, $states ), Settings::defaults() );

		$this->assertTrue( $r['complete'], implode( ', ', $r['missing'] ) );
	}

	public function test_states_join_their_element_by_path(): void {
		$spec = SpecBuilder::with_layers( $this->base(), array(), array( array( 'states' => array( array( 'p' => '0.0', 'state' => 'hover', 's' => array( 'color' => 'red' ) ) ) ) ) );

		$this->assertSame( 'red', $spec['states']['0.0']['hover']['color'] );
	}
}
