<?php
/**
 * Post Title, Post Content, Featured Image, Post Meta, Archive Title, Breadcrumbs.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Elements\Registry;
use WeeBuilderPro\Elements\Scope;

class ThemeElementsTest extends WP_UnitTestCase {

	private function render( string $type, array $content = array() ): string {
		$el = Registry::instance()->get( $type );
		$this->assertNotNull( $el, $type . ' registered' );

		return $el->render( array( 'id' => 'n_x', 'type' => $type, 'content' => $content ), '' );
	}

	public function test_all_registered_in_theme_category(): void {
		foreach ( array( 'post-title', 'post-content', 'featured-image', 'post-meta', 'archive-title', 'breadcrumbs' ) as $type ) {
			$el = Registry::instance()->get( $type );
			$this->assertNotNull( $el, $type );
			$this->assertSame( 'theme', $el->category() );
		}
	}

	public function test_post_title_on_single(): void {
		$id = self::factory()->post->create( array( 'post_title' => 'Hello <b>there</b>' ) );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'post-title', array( 'tag' => 'h2' ) );
		$this->assertStringStartsWith( '<h2 class="wee-post-title">', $html );
		$this->assertStringNotContainsString( '<b>', $html );
	}

	public function test_post_title_link_and_bad_tag(): void {
		$id = self::factory()->post->create( array( 'post_title' => 'Linked' ) );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'post-title', array( 'tag' => 'script', 'link' => true ) );
		$this->assertStringStartsWith( '<h1', $html );
		$this->assertStringContainsString( 'href="' . esc_url( get_permalink( $id ) ) . '"', $html );
	}

	public function test_post_title_empty_without_post(): void {
		$this->go_to( home_url( '/?s=x' ) );
		$this->assertSame( '', $this->render( 'post-title' ) );
	}

	public function test_post_content_runs_the_content_filter_and_guards_recursion(): void {
		$id = self::factory()->post->create( array( 'post_content' => 'Plain **text**' ) );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'post-content' );
		$this->assertStringContainsString( 'wee-post-content', $html );
		$this->assertStringContainsString( 'Plain', $html );

		// A post that contains the element must not recurse forever.
		add_filter(
			'the_content',
			function ( $c ) {
				return $c . $this->render( 'post-content' );
			},
			1
		);
		$out = $this->render( 'post-content' );
		$this->assertSame( 1, substr_count( $out, 'class="wee-post-content"' ) );
	}

	public function test_featured_image_empty_without_thumbnail(): void {
		$id = self::factory()->post->create();
		$this->go_to( get_permalink( $id ) );
		$this->assertSame( '', $this->render( 'featured-image' ) );
	}

	public function test_featured_image_renders_figure(): void {
		$id  = self::factory()->post->create();
		$att = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $id );
		set_post_thumbnail( $id, $att );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'featured-image', array( 'size' => 'bogus', 'link' => true ) );
		$this->assertStringStartsWith( '<figure class="wee-featured-image"><a href=', $html );
		$this->assertStringContainsString( '<img', $html );
	}

	public function test_post_meta_toggles(): void {
		$user = self::factory()->user->create( array( 'display_name' => 'Ada <i>L</i>' ) );
		$id   = self::factory()->post->create( array( 'post_author' => $user ) );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'post-meta', array( 'author' => true, 'date' => false, 'categories' => true, 'comments' => true, 'separator' => '|' ) );
		$this->assertStringContainsString( 'wee-post-meta__author', $html );
		$this->assertStringNotContainsString( '<i>', $html );
		$this->assertStringNotContainsString( 'wee-post-meta__date', $html );
		$this->assertStringContainsString( 'wee-post-meta__categories', $html );
		$this->assertStringContainsString( 'wee-post-meta__comments', $html );
		$this->assertStringContainsString( '>|<', $html );

		$none = $this->render( 'post-meta', array( 'author' => false, 'date' => false ) );
		$this->assertSame( '', $none );
	}

	public function test_archive_title_variants(): void {
		$this->go_to( home_url( '/?s=needle' ) );
		$this->assertStringContainsString( 'Search results for: needle', $this->render( 'archive-title' ) );

		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertStringContainsString( 'Page not found', $this->render( 'archive-title' ) );

		$cat = self::factory()->category->create( array( 'name' => 'News' ) );
		$this->go_to( get_category_link( $cat ) );
		$with = $this->render( 'archive-title', array( 'prefix' => true ) );
		$no   = $this->render( 'archive-title', array( 'prefix' => false ) );
		$this->assertStringContainsString( 'Category: News', $with );
		$this->assertStringNotContainsString( 'Category:', $no );
		$this->assertStringContainsString( 'News', $no );
	}

	public function test_breadcrumbs_for_a_post_in_a_category(): void {
		$cat = self::factory()->category->create( array( 'name' => 'Guides' ) );
		$id  = self::factory()->post->create( array( 'post_title' => 'How to', 'post_category' => array( $cat ) ) );
		$this->go_to( get_permalink( $id ) );

		$html = $this->render( 'breadcrumbs', array( 'home' => 'Start', 'separator' => '/' ) );
		$this->assertStringContainsString( '<nav class="wee-breadcrumbs"', $html );
		$this->assertStringContainsString( '>Start</a>', $html );
		$this->assertStringContainsString( '>Guides</a>', $html );
		$this->assertStringContainsString( 'aria-current="page">How to</span>', $html );

		$no_current = $this->render( 'breadcrumbs', array( 'current' => false ) );
		$this->assertStringNotContainsString( 'aria-current', $no_current );
	}

	public function test_breadcrumbs_on_404_and_search(): void {
		$this->go_to( home_url( '/?p=999999' ) );
		$this->assertStringContainsString( 'Page not found', $this->render( 'breadcrumbs' ) );

		$this->go_to( home_url( '/?s=abc' ) );
		$this->assertStringContainsString( 'Search results for: abc', $this->render( 'breadcrumbs' ) );
	}

	public function test_scope_in_loop_overrides_the_queried_post(): void {
		$a = self::factory()->post->create( array( 'post_title' => 'Queried' ) );
		$b = get_post( self::factory()->post->create( array( 'post_title' => 'Looped' ) ) );
		$this->go_to( get_permalink( $a ) );

		$html = Scope::in_loop( $b, fn() => $this->render( 'post-title' ) );
		$this->assertStringContainsString( 'Looped', $html );
		$this->assertStringContainsString( 'Queried', $this->render( 'post-title' ) );
	}
}
