<?php
/**
 * Demo scopes: routing, link prefix, template narrowing, the demo condition.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;
use WeeBuilderPro\Demos\Importer;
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

	public function test_overlay_takes_kit_options_and_colours_for_fields_that_exist_only(): void {
		$known = array( 'header' => array( 'sticky' => '' ), 'colors' => array( 'primary' => '', 'dark_primary' => '', 'dark_primary_on' => '' ) );
		$pack  = array(
			'options' => array( 'header' => array( 'sticky' => '1', 'nope' => '1' ), 'ghost' => array( 'x' => '1' ) ),
			'tokens'  => array( 'colors' => array(
				array( 'slug' => 'primary', 'value' => '#112233', 'dark' => '#445566' ),
				array( 'slug' => 'accent', 'value' => '#ffffff' ),
				array( 'slug' => 'text', 'value' => 'red' ),
			) ),
		);

		$this->assertSame(
			array( 'header' => array( 'sticky' => '1' ), 'colors' => array( 'primary' => '#112233', 'dark_primary' => '#445566', 'dark_primary_on' => '1' ) ),
			Importer::overlay_values( $pack, $known )
		);
	}

	public function test_overlay_of_a_kit_with_no_options_is_empty(): void {
		$this->assertSame( array(), Importer::overlay_values( array( 'slug' => 'x' ), array( 'colors' => array( 'primary' => '' ) ) ) );
	}

	public function test_merge_options_changes_only_the_listed_fields(): void {
		$site    = array( 'header' => array( 'sticky' => '0', 'height' => '80' ), 'colors' => array( 'primary' => '#000000' ) );
		$overlay = array( 'header' => array( 'sticky' => '1' ), 'colors' => array( 'primary' => '#112233' ), 'extras' => array( 'a' => '1' ) );

		$this->assertSame(
			array( 'header' => array( 'sticky' => '1', 'height' => '80' ), 'colors' => array( 'primary' => '#112233' ), 'extras' => array( 'a' => '1' ) ),
			Scopes::merge_options( $site, $overlay )
		);
		$this->assertSame( $site, Scopes::merge_options( $site, array() ) );
	}

	public function test_prefix_path_moves_site_root_links_into_the_demo(): void {
		$this->assertSame( '/pop/about', Scopes::prefix_path( '/about', '', 'pop' ) );
		$this->assertSame( '/pop/', Scopes::prefix_path( '/', '', 'pop' ) );
		$this->assertSame( '/pop/shop/?a=1#x', Scopes::prefix_path( '/shop/?a=1#x', '', 'pop' ) );
		$this->assertSame( '/pop/popular', Scopes::prefix_path( '/popular', '', 'pop' ) );
	}

	public function test_prefix_path_leaves_other_links_alone(): void {
		$this->assertSame( '/pop/about', Scopes::prefix_path( '/pop/about', '', 'pop' ) );
		$this->assertSame( '/pop', Scopes::prefix_path( '/pop', '', 'pop' ) );
		$this->assertSame( '/pop?a=1', Scopes::prefix_path( '/pop?a=1', '', 'pop' ) );
		$this->assertSame( '//cdn.example.com/x', Scopes::prefix_path( '//cdn.example.com/x', '', 'pop' ) );
		$this->assertSame( 'about', Scopes::prefix_path( 'about', '', 'pop' ) );
		$this->assertSame( '#top', Scopes::prefix_path( '#top', '', 'pop' ) );
		$this->assertSame( '/wp-json/wp/v2/posts', Scopes::prefix_path( '/wp-json/wp/v2/posts', '', 'pop' ) );
		$this->assertSame( '/about', Scopes::prefix_path( '/about', '', '' ) );
	}

	public function test_prefix_path_keeps_the_sites_own_folder_first(): void {
		$this->assertSame( '/site/pop/shop/', Scopes::prefix_path( '/site/shop/', '/site', 'pop' ) );
		$this->assertSame( '/site/pop/', Scopes::prefix_path( '/site', '/site', 'pop' ) );
		$this->assertSame( '/site/pop/shop/', Scopes::prefix_path( '/site/pop/shop/', '/site', 'pop' ) );
		$this->assertSame( '/site/wp-admin/', Scopes::prefix_path( '/site/wp-admin/', '/site', 'pop' ) );
	}

	public function test_two_scopes_can_have_different_headers_at_once(): void {
		$active = array( array( 'id' => 10 ), array( 'id' => 20 ) );
		$owners = array( 10 => 'demo-1', 20 => 'demo-2' );

		$this->assertSame( 10, Scopes::narrow_with( $active, $owners, 'demo-1' )[0]['id'] );
		$this->assertSame( 20, Scopes::narrow_with( $active, $owners, 'demo-2' )[0]['id'] );
	}
}
