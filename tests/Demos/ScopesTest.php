<?php
/**
 * Demo scopes: routing, link prefix, template narrowing, the demo condition.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;
use WeeBuilderPro\Demos\Scopes;

class ScopesTest extends WP_UnitTestCase {

	public function test_split_path_finds_the_scope_and_strips_it(): void {
		$this->assertSame( array( 'slug' => 'demo-1', 'path' => '/' ), Scopes::split_path( '/demo-1/', '', array( 'demo-1' ) ) );
		$this->assertSame( array( 'slug' => 'demo-1', 'path' => '/' ), Scopes::split_path( '/demo-1', '', array( 'demo-1' ) ) );
		$this->assertSame( array( 'slug' => 'demo-2', 'path' => '/blog/post/' ), Scopes::split_path( '/demo-2/blog/post/', '', array( 'demo-1', 'demo-2' ) ) );
	}

	public function test_split_path_leaves_other_paths_and_respects_a_subfolder_home(): void {
		$this->assertSame( array( 'slug' => '', 'path' => '/about/' ), Scopes::split_path( '/about/', '', array( 'demo-1' ) ) );
		$this->assertSame( array( 'slug' => '', 'path' => '/demo-10/' ), Scopes::split_path( '/demo-10/', '', array( 'demo-1' ) ) );
		$this->assertSame( array( 'slug' => 'demo-1', 'path' => '/site/shop/' ), Scopes::split_path( '/site/demo-1/shop/', '/site', array( 'demo-1' ) ) );
	}

	public function test_narrow_keeps_the_demos_own_templates_inside_it(): void {
		$active = array( array( 'id' => 1 ), array( 'id' => 2 ), array( 'id' => 3 ) );
		$owners = array( 2 => 'demo-1', 3 => 'demo-2' );

		$this->assertSame( array( array( 'id' => 2 ) ), Scopes::narrow_with( $active, $owners, 'demo-1' ) );
		$this->assertSame( array( array( 'id' => 1 ) ), Scopes::narrow_with( $active, $owners, '' ) );
	}

	public function test_narrow_falls_back_to_site_templates_when_the_demo_has_none(): void {
		$active = array( array( 'id' => 1 ), array( 'id' => 3 ) );

		$this->assertSame( array( array( 'id' => 1 ) ), Scopes::narrow_with( $active, array( 3 => 'demo-2' ), 'demo-1' ) );
		$this->assertSame( $active, Scopes::narrow_with( $active, array(), 'demo-1' ) );
	}

	public function test_demo_condition_matches_only_its_scope(): void {
		$rule = array( 'mode' => 'include', 'type' => 'demo', 'value' => 'demo-1' );

		$this->assertTrue( Evaluator::matches( array( $rule ), array_merge( Context::blank(), array( 'demo' => 'demo-1' ) ) ) );
		$this->assertFalse( Evaluator::matches( array( $rule ), array_merge( Context::blank(), array( 'demo' => 'demo-2' ) ) ) );
		$this->assertFalse( Evaluator::matches( array( $rule ), Context::blank() ) );
	}

	public function test_two_scopes_can_have_different_headers_at_once(): void {
		$active = array( array( 'id' => 10 ), array( 'id' => 20 ) );
		$owners = array( 10 => 'demo-1', 20 => 'demo-2' );

		$this->assertSame( 10, Scopes::narrow_with( $active, $owners, 'demo-1' )[0]['id'] );
		$this->assertSame( 20, Scopes::narrow_with( $active, $owners, 'demo-2' )[0]['id'] );
	}
}
