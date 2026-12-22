<?php
/**
 * Spec builder: capture tree to site spec.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Manifest;
use WeeBuilderPro\CloneEngine\SpecBuilder;

class CloneSpecBuilderTest extends WP_UnitTestCase {

	private function capture(): array {
		return array( 'url' => 'https://example.test/', 'root' => array( 'k' => 'box', 'tag' => 'body', 'c' => array(
			array( 'k' => 'box', 'tag' => 'main', 'p' => '0.0', 'c' => array(
				array( 'k' => 'box', 'tag' => 'header', 'p' => '0.0.0', 'c' => array( array( 'k' => 'image', 'tag' => 'img', 'p' => '0.0.0.0' ), array( 'k' => 'button', 'tag' => 'a', 't' => 'Join', 'p' => '0.0.0.1' ) ) ),
				array( 'k' => 'box', 'tag' => 'section', 'p' => '0.0.1', 'c' => array(
					array( 'k' => 'heading', 'tag' => 'h1', 't' => 'Big title', 'p' => '0.0.1.0' ),
					array( 'k' => 'box', 'tag' => 'div', 'p' => '0.0.1.1', 'c' => array( array( 'k' => 'box', 'tag' => 'div', 'c' => array( array( 'k' => 'text', 'tag' => 'p', 'p' => 'x' ) ) ), array( 'k' => 'text', 'tag' => 'p', 'hid' => 1 ) ) ),
				) ),
			) ),
		) ) );
	}

	public function test_a_lone_wrapper_is_looked_through_and_levels_are_right(): void {
		$spec = SpecBuilder::from_capture( $this->capture() );

		$this->assertIsArray( $spec );
		$page = $spec['pages'][0];
		$this->assertCount( 2, $page['children'] );
		$this->assertSame( 'header', $page['children'][0]['type'] );
		$this->assertSame( 'Big title', $page['children'][1]['children'][0]['name'] );
		$this->assertSame( 'box', $page['children'][1]['children'][1]['type'] );
		$this->assertCount( 1, $page['children'][1]['children'][1]['children'] );
	}

	public function test_the_spec_is_accepted_by_the_manifest(): void {
		$units = Manifest::from_spec( SpecBuilder::from_capture( array( $this->capture() ) ) );

		$this->assertIsArray( $units );
		$this->assertSame( 'page', $units[0]['level'] );
	}

	public function test_empty_captures_are_refused(): void {
		$this->assertIsString( SpecBuilder::from_capture( array() ) );
		$this->assertIsString( SpecBuilder::from_capture( array( 'root' => array( 'c' => array() ) ) ) );
	}
}
