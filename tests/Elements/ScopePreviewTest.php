<?php
/**
 * The editor previews the post the person came from (wee-patch-972).
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Admin\TemplateEntry;
use WeeBuilderPro\Elements\Scope;

class ScopePreviewTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'dashboard' ); // is_admin() => editor preview scope.
		TemplateEntry::hooks();
	}

	public function tear_down(): void {
		unset( $_GET['page'], $_GET['post'], $_GET[ TemplateEntry::PREVIEW_ARG ] );
		Scope::for_document( 0 );
		parent::tear_down();
	}

	public function test_without_a_saved_choice_the_newest_post_is_previewed(): void {
		self::factory()->post->create( array( 'post_title' => 'Older', 'post_date' => '2020-01-01 00:00:00' ) );
		$newest = self::factory()->post->create( array( 'post_title' => 'Newest', 'post_date' => '2021-01-01 00:00:00' ) );

		do_action( 'wee_builder_render_document', 999 );

		$this->assertSame( $newest, Scope::post()->ID );
	}

	public function test_the_post_in_the_editor_url_is_previewed_for_that_template(): void {
		self::factory()->post->create( array( 'post_title' => 'Newest blog post' ) );
		$template = self::factory()->post->create( array( 'post_type' => 'wee_theme_tpl' ) );
		// 1168: older than 'Newest blog post', so the newest-post fallback can never pick it.
		$item     = self::factory()->post->create( array( 'post_title' => 'SceneLab', 'post_date' => '2019-01-01 00:00:00' ) );

		$_GET['page']                         = 'wee-editor';
		$_GET['post']                         = (string) $template;
		$_GET[ TemplateEntry::PREVIEW_ARG ]   = (string) $item;
		TemplateEntry::remember_preview();

		do_action( 'wee_builder_render_document', $template );
		$this->assertSame( $item, Scope::post()->ID );

		do_action( 'wee_builder_render_document', $template + 1 ); // another template: unchanged.
		$this->assertNotSame( $item, Scope::post()->ID );
	}

	public function test_the_admin_bar_url_carries_the_viewed_post(): void {
		$url = TemplateEntry::editor_url( 12, 34 );

		$this->assertStringContainsString( 'page=wee-editor', $url );
		$this->assertStringContainsString( 'post=12', $url );
		$this->assertStringContainsString( 'wee_preview=34', $url );
		$this->assertStringNotContainsString( 'wee_preview', TemplateEntry::editor_url( 12 ) );
	}
}
