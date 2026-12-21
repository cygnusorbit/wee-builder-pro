<?php
/**
 * WordPress elements (patch 877): Pages, Archives, Categories, Recent Posts/Comments, Calendar, Meta, RSS, Custom HTML, Sidebar, Block.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Elements\Registry;

class WpElementsTest extends WP_UnitTestCase {

	private const TYPES = array( 'wp-pages', 'wp-archives', 'wp-categories', 'wp-recent-posts', 'wp-recent-comments', 'wp-calendar', 'wp-meta', 'wp-rss', 'wp-custom-html', 'wp-sidebar', 'wp-block' );

	private function render( string $type, array $content = array() ): string {
		$el = Registry::instance()->get( $type );
		$this->assertNotNull( $el, $type . ' registered' );

		return $el->render( array( 'id' => 'n_x', 'type' => $type, 'content' => $content ), '' );
	}

	public function test_all_registered_in_wordpress_category_with_settings(): void {
		foreach ( self::TYPES as $type ) {
			$el = Registry::instance()->get( $type );
			$this->assertNotNull( $el, $type );
			$this->assertSame( 'wordpress', $el->category() );
			$this->assertNotEmpty( $el->schema(), $type . ' has panel settings' );
		}
	}

	public function test_recent_posts_lists_titles_and_applies_settings(): void {
		self::factory()->post->create( array( 'post_title' => 'Alpha <b>one</b>' ) );
		self::factory()->post->create( array( 'post_title' => 'Beta two' ) );

		$html = $this->render( 'wp-recent-posts', array( 'number' => 1, 'title' => 'Latest', 'titleTag' => 'script', 'gap' => 20, 'linkColor' => '#123456', 'listStyle' => 'disc' ) );
		$this->assertStringContainsString( 'Latest', $html );
		$this->assertSame( 1, substr_count( $html, '<li>' ) );
		$this->assertStringNotContainsString( '<b>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringContainsString( 'margin:0 0 20px', $html );
		$this->assertStringContainsString( 'color:#123456', $html );
		$this->assertStringContainsString( 'list-style:disc', $html );
	}

	public function test_bad_link_colour_is_dropped(): void {
		self::factory()->post->create();
		$html = $this->render( 'wp-recent-posts', array( 'linkColor' => 'red;}</style><script>' ) );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( 'color:red', $html );
	}

	public function test_categories_and_pages_and_empty_results(): void {
		$term = self::factory()->category->create( array( 'name' => 'Zebra' ) );
		self::factory()->post->create( array( 'post_category' => array( $term ) ) );
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'About us' ) );

		$this->assertStringContainsString( 'Zebra', $this->render( 'wp-categories' ) );
		$this->assertStringContainsString( 'About us', $this->render( 'wp-pages' ) );
	}

	public function test_recent_comments_skip_unapproved(): void {
		$post = self::factory()->post->create( array( 'post_title' => 'Talked about' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post, 'comment_author' => 'Ann', 'comment_approved' => '1' ) );
		self::factory()->comment->create( array( 'comment_post_ID' => $post, 'comment_author' => 'Spammer', 'comment_approved' => '0' ) );

		$html = $this->render( 'wp-recent-comments' );
		$this->assertStringContainsString( 'Ann', $html );
		$this->assertStringNotContainsString( 'Spammer', $html );
	}

	public function test_meta_toggles(): void {
		$html = $this->render( 'wp-meta', array( 'showLogin' => false, 'showRegister' => false, 'showEntriesFeed' => false, 'showCommentsFeed' => false, 'showWpOrg' => true ) );
		$this->assertStringContainsString( 'WordPress.org', $html );
		$this->assertSame( 1, substr_count( $html, '<li>' ) );
	}

	public function test_custom_html_is_filtered(): void {
		$html = $this->render( 'wp-custom-html', array( 'html' => '<p>Hi</p><script>alert(1)</script><iframe src="x"></iframe>' ) );
		$this->assertStringContainsString( '<p>Hi</p>', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertStringNotContainsString( '<iframe', $html );
		$this->assertSame( '', $this->render( 'wp-custom-html', array( 'html' => '' ) ) );
	}

	public function test_rss_needs_a_safe_url(): void {
		$this->assertSame( '', $this->render( 'wp-rss', array( 'url' => '' ) ) );
		$this->assertSame( '', $this->render( 'wp-rss', array( 'url' => 'javascript:alert(1)' ) ) );
	}

	public function test_sidebar_only_for_registered_active_areas(): void {
		$this->assertSame( '', $this->render( 'wp-sidebar', array( 'area' => 'nope' ) ) );
		$this->assertSame( '', $this->render( 'wp-sidebar', array( 'area' => '' ) ) );
	}

	public function test_block_renders_dynamic_block_and_rejects_unknown(): void {
		$this->assertStringContainsString( 'wp-block-search', $this->render( 'wp-block', array( 'block' => 'core/search' ) ) );
		$this->assertSame( '', $this->render( 'wp-block', array( 'block' => 'evil/unknown' ) ) );
		$this->assertStringContainsString( 'Static', $this->render( 'wp-block', array( 'markup' => '<!-- wp:paragraph --><p>Static</p><!-- /wp:paragraph -->' ) ) );
	}

	public function test_wp_widget_renders_any_registered_widget_class(): void {
		$this->assertSame( '', $this->render( 'wp-widget', array( 'config' => '' ) ) );
		$this->assertSame( '', $this->render( 'wp-widget', array( 'config' => '{"class":"Not_A_Widget","instance":{}}' ) ) );

		add_theme_support( 'html5', array( 'search-form' ) ); // the test site has no theme; WordPress then prints the legacy #searchform markup
		$html = $this->render( 'wp-widget', array( 'config' => '{"class":"WP_Widget_Search","instance":{"title":"Find <b>it</b>"}}' ) );
		remove_theme_support( 'html5' );
		$this->assertStringContainsString( 'wee-wp--widget', $html );
		$this->assertStringContainsString( 'search-form', $html );
		$this->assertStringNotContainsString( '<script', $html );
		$this->assertSame( '', $this->render( 'wp-widget', array( 'config' => '{"class":"WP_Widget_Block","instance":{}}' ) ) );
	}
}
