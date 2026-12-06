<?php
/**
 * Header and footer templates replace the theme's template parts.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilderPro\Frontend\ThemeParts;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

class ThemePartsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		$GLOBALS['wp_styles'] = null;
		Frontend::reset();
		Resolver::flush();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down(): void {
		$GLOBALS['wp_styles'] = null;
		Frontend::reset();
		Resolver::flush();
		parent::tear_down();
	}

	private static function block( string $slug = 'header', string $area = '' ): array {
		return array( 'blockName' => 'core/template-part', 'attrs' => array_filter( array( 'slug' => $slug, 'area' => $area ) ) );
	}

	private function built_template( string $type, array $rules ): int {
		$id = PostType::create( 'T', $type );
		PostType::save_settings( $id, $type, 10, $rules );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_aaaa0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_aaaa0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array( array( 'id' => 'n_aaaa0003', 'type' => 'heading', 'content' => array( 'text' => 'Pro ' . $type, 'level' => '2' ) ) ),
						),
					),
				),
			),
		);
		$this->assertIsArray( Document::save( $id, $tree ) );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		Resolver::flush();

		return $id;
	}

	public function test_the_filter_is_hooked(): void {
		$this->assertSame( 10, has_filter( 'render_block_core/template-part', array( ThemeParts::class, 'filter' ) ) );
	}

	public function test_part_type_comes_from_the_area_or_the_slug(): void {
		$this->assertSame( 'header', ThemeParts::part_type( self::block( 'x', 'header' ) ) );
		$this->assertSame( 'footer', ThemeParts::part_type( self::block( 'footer' ) ) );
		$this->assertSame( '', ThemeParts::part_type( self::block( 'sidebar' ) ) );
		$this->assertSame( '', ThemeParts::part_type( array( 'blockName' => 'core/template-part' ) ) );
	}

	public function test_a_matching_header_replaces_the_theme_header(): void {
		$this->built_template( 'header', array( array( 'type' => 'all' ) ) );
		$this->go_to( home_url( '/' ) );

		$out = apply_filters( 'render_block_core/template-part', '<header>THEME</header>', self::block(), null );

		$this->assertStringStartsWith( '<header class="wp-block-template-part wee-theme-part wee-theme-header">', $out );
		$this->assertStringContainsString( 'Pro header', $out );
		$this->assertStringNotContainsString( 'THEME', $out );
		$this->assertTrue( wp_style_is( Frontend::HANDLE, 'enqueued' ) );
	}

	public function test_footer_uses_a_footer_tag_and_only_where_conditions_match(): void {
		$this->built_template( 'footer', array( array( 'type' => 'search' ) ) );

		$this->go_to( home_url( '/' ) );
		$this->assertSame( '<footer>THEME</footer>', ThemeParts::filter( '<footer>THEME</footer>', self::block( 'footer' ) ), 'no match: the theme footer stays' );

		$this->go_to( home_url( '/?s=x' ) );
		$out = ThemeParts::filter( '<footer>THEME</footer>', self::block( 'footer' ) );
		$this->assertStringStartsWith( '<footer class="wp-block-template-part wee-theme-part wee-theme-footer">', $out );
		$this->assertStringContainsString( 'Pro footer', $out );
	}

	public function test_other_parts_and_a_missing_design_are_left_alone(): void {
		$this->built_template( 'header', array( array( 'type' => 'all' ) ) );
		$this->go_to( home_url( '/' ) );

		$this->assertSame( 'SIDE', ThemeParts::filter( 'SIDE', self::block( 'sidebar' ) ) );
		$this->assertSame( 'SIDE', ThemeParts::filter( 'SIDE', null ) );

		// Active and matching, but no Wee-Builder design saved: keep the theme part.
		$id = PostType::create( 'Empty', 'footer' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		Resolver::flush();
		$this->assertSame( 'KEEP', ThemeParts::filter( 'KEEP', self::block( 'footer' ) ) );
	}

	public function test_the_site_editor_and_admin_are_never_touched(): void {
		$this->built_template( 'header', array( array( 'type' => 'all' ) ) );
		$this->go_to( home_url( '/' ) );

		set_current_screen( 'dashboard' );
		$this->assertSame( 'THEME', ThemeParts::filter( 'THEME', self::block() ) );
		set_current_screen( 'front' );
	}

	public function test_the_opt_out_filter_wins(): void {
		$this->built_template( 'header', array( array( 'type' => 'all' ) ) );
		$this->go_to( home_url( '/' ) );
		add_filter( 'wee_builder_pro_replace_part', '__return_false' );

		$this->assertSame( 'THEME', ThemeParts::filter( 'THEME', self::block() ) );
	}

	public function test_nothing_is_replaced_without_the_pro_tier(): void {
		$this->built_template( 'header', array( array( 'type' => 'all' ) ) );
		$this->go_to( home_url( '/' ) );
		add_filter( 'wee_builder_tier', fn() => 'free', 99 );

		$this->assertSame( 'THEME', ThemeParts::filter( 'THEME', self::block() ) );
	}
}
