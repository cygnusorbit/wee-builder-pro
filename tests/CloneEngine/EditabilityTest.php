<?php
/**
 * G2 editability scan.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Editability;

class CloneEditabilityTest extends WP_UnitTestCase {

	public function test_a_clean_tree_has_no_violations(): void {
		$tree = array( 'version' => 1, 'root' => array( array( 'type' => 'container', 'content' => array( 'tag' => 'div' ), 'style' => array( 'desktop' => array( 'padding' => '8px' ) ), 'children' => array( array( 'type' => 'heading', 'content' => array( 'text' => 'Hi' ) ) ) ) ) );

		$this->assertSame( array(), Editability::scan( $tree ) );
	}

	public function test_raw_markup_css_and_classes_are_found_with_their_path(): void {
		$tree = array( 'root' => array(
			array( 'type' => 'container', 'content' => array( 'customCss' => 'a{color:red}' ), 'children' => array( array( 'type' => 'wp-custom-html' ), array( 'type' => 'text', 'content' => array( 'cssClass' => 'hero' ) ) ) ),
		) );

		$v = Editability::scan( $tree );

		$this->assertCount( 3, $v );
		$this->assertStringContainsString( '0.0', $v[1] );
		$this->assertStringContainsString( 'cssClass', $v[2] );
	}
}
