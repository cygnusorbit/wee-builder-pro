<?php
/**
 * Single / archive / search / 404 templates replace the page body.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilderPro\Frontend\PageTemplates;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

class PageTemplatesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		$GLOBALS['wp_styles'] = null;
		Frontend::reset();
		Resolver::flush();
		PageTemplates::reset();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down(): void {
		PageTemplates::reset();
		Frontend::reset();
		Resolver::flush();
		parent::tear_down();
	}

	private function built( string $type, ?array $rules = null, string $text = 'Body' ): int {
		$rules = $rules ?? array( array( 'type' => 'all' ) );
		$id = PostType::create( 'T', $type );
		PostType::save_settings( $id, $type, 10, $rules );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_bbbb0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_bbbb0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array( array( 'id' => 'n_bbbb0003', 'type' => 'heading', 'content' => array( 'text' => $text, 'level' => '2' ) ) ),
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

	public function test_kind_follows_the_main_query(): void {
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( 'search', PageTemplates::kind() );

		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertSame( 'error_404', PageTemplates::kind() );

		$post = self::factory()->post->create();
		$this->go_to( get_permalink( $post ) );
		$this->assertSame( 'single', PageTemplates::kind() );

		$cat = self::factory()->category->create();
		$this->go_to( get_category_link( $cat ) );
		$this->assertSame( 'archive', PageTemplates::kind() );
	}

	public function test_no_template_means_theme_template(): void {
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( 0, PageTemplates::template_id() );
		$this->assertSame( '/x/index.php', PageTemplates::include_template( '/x/index.php' ) );
	}

	public function test_matching_template_is_picked(): void {
		$id = $this->built( 'search' );
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( $id, PageTemplates::template_id() );
	}

	public function test_template_of_another_kind_is_ignored(): void {
		$this->built( 'archive' );
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( 0, PageTemplates::template_id() );
	}

	public function test_filter_can_veto_replacement(): void {
		$this->built( 'search' );
		add_filter( 'wee_builder_pro_replace_page', '__return_false' );
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( 0, PageTemplates::template_id() );
		remove_filter( 'wee_builder_pro_replace_page', '__return_false' );
	}

	public function test_compose_keeps_header_and_footer_parts(): void {
		$this->go_to( home_url( '/?s=abc' ) );
		$original = '<!-- wp:template-part {"slug":"header","tagName":"header"} /--><!-- wp:post-content /--><!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
		$out      = PageTemplates::compose( $original );

		$this->assertStringContainsString( '"slug":"header"', $out );
		$this->assertStringContainsString( '"slug":"footer"', $out );
		$this->assertStringContainsString( '[wee_pro_body]', $out );
		$this->assertStringNotContainsString( 'wp:post-content', $out );
		$this->assertLessThan( strpos( $out, '[wee_pro_body]' ), strpos( $out, 'header' ) );
	}

	public function test_compose_without_parts_still_has_body(): void {
		$this->go_to( home_url( '/?s=abc' ) );
		$out = PageTemplates::compose( '<!-- wp:post-content /-->' );

		$this->assertSame( 1, substr_count( $out, '[wee_pro_body]' ) );
		$this->assertStringNotContainsString( 'template-part', $out );
	}

	public function test_shortcode_renders_the_design_only_when_active(): void {
		$id = $this->built( 'search', null, 'Found it' );
		$this->assertSame( '', PageTemplates::shortcode() );

		$this->go_to( home_url( '/?s=abc' ) );
		$GLOBALS['_wp_current_template_content'] = '';
		$ref = new ReflectionProperty( PageTemplates::class, 'active' );
		$ref->setAccessible( true );
		$ref->setValue( null, $id );

		$this->assertStringContainsString( 'Found it', PageTemplates::shortcode() );
	}

	public function test_classic_theme_gets_body_template_file(): void {
		$id = $this->built( 'search' );
		$this->go_to( home_url( '/?s=abc' ) );

		if ( wp_is_block_theme() ) {
			$this->markTestSkipped( 'Block theme active.' );
		}

		$file = PageTemplates::include_template( '/x/index.php' );
		$this->assertSame( WEE_BUILDER_PRO_PATH . 'templates/body.php', $file );
		$this->assertSame( $id, PageTemplates::active() );
	}

	public function test_fallback_template_fills_a_page_no_rule_matches(): void {
		$id = $this->built( 'search', array( array( 'type' => 'front_page' ) ) );
		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertSame( 0, PageTemplates::template_id(), 'no rule matches the search page' );

		$use = static fn( $current, $kind ) => 'search' === $kind ? $id : $current;
		add_filter( 'wee_builder_pro_fallback_template', $use, 10, 2 );
		$this->assertSame( $id, PageTemplates::template_id() );
		remove_filter( 'wee_builder_pro_fallback_template', $use, 10 );
	}

	public function test_fallback_template_is_only_used_for_its_own_kind(): void {
		$id = $this->built( 'archive', array( array( 'type' => 'front_page' ) ) );
		$this->go_to( home_url( '/?s=abc' ) );

		$use = static fn( $current, $kind ) => 'archive' === $kind ? $id : $current;
		add_filter( 'wee_builder_pro_fallback_template', $use, 10, 2 );
		$this->assertSame( 0, PageTemplates::template_id() );
		remove_filter( 'wee_builder_pro_fallback_template', $use, 10 );
	}

	public function test_a_matching_rule_wins_over_the_fallback(): void {
		$rule     = $this->built( 'search' );
		$fallback = $this->built( 'search', array( array( 'type' => 'front_page' ) ) );
		$this->go_to( home_url( '/?s=abc' ) );

		$use = static fn() => $fallback;
		add_filter( 'wee_builder_pro_fallback_template', $use, 10, 2 );
		$this->assertSame( $rule, PageTemplates::template_id() );
		remove_filter( 'wee_builder_pro_fallback_template', $use, 10 );
	}
}
