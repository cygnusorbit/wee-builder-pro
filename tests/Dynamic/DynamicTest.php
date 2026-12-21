<?php
/**
 * Dynamic tags, the binder and the Loop Grid.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Admin\EditorConfig;
use WeeBuilder\Document;
use WeeBuilder\Elements\Registry;
use WeeBuilder\Frontend;
use WeeBuilderPro\Dynamic\Binder;
use WeeBuilderPro\Dynamic\Tags;
use WeeBuilderPro\Templates\PostType;

class DynamicTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		Tags::reset();
		$GLOBALS['wp_styles'] = null;
		Frontend::reset();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down(): void {
		Tags::reset();
		Frontend::reset();
		parent::tear_down();
	}

	private function bound( string $type, array $content, array $dynamic, bool $editor = false ): array {
		$node = array( 'id' => 'n_dyn', 'type' => $type, 'content' => $content, 'advanced' => array( 'dynamic' => $dynamic ) );
		$out  = Binder::bind( $node, $editor, Registry::instance()->get( $type ) );
		$this->assertIsArray( $out );

		return $out;
	}

	public function test_editor_lists_the_tags(): void {
		$slugs = wp_list_pluck( EditorConfig::dynamic_tags(), 'slug' );

		foreach ( array( 'post_title', 'post_date', 'featured_image', 'custom_field', 'author_name', 'user_field', 'site_title' ) as $slug ) {
			$this->assertContains( $slug, $slugs );
		}
	}

	public function test_post_title_binds_into_a_heading(): void {
		$id = self::factory()->post->create( array( 'post_title' => 'Bound title' ) );
		$this->go_to( get_permalink( $id ) );

		$node = $this->bound( 'heading', array( 'text' => 'Static' ), array( 'text' => array( 'tag' => 'post_title' ) ) );
		$this->assertSame( 'Bound title', $node['content']['text'] );
	}

	public function test_date_format_arg_and_fallback(): void {
		$id = self::factory()->post->create( array( 'post_date' => '2024-03-05 10:00:00' ) );
		$this->go_to( get_permalink( $id ) );

		$node = $this->bound( 'heading', array(), array( 'text' => array( 'tag' => 'post_date', 'args' => array( 'format' => 'Y' ) ) ) );
		$this->assertSame( '2024', $node['content']['text'] );

		$node = $this->bound( 'heading', array(), array( 'text' => array( 'tag' => 'custom_field', 'args' => array( 'key' => 'nope', 'fallback' => 'Default' ) ) ) );
		$this->assertSame( 'Default', $node['content']['text'] );
	}

	public function test_custom_field_hides_protected_and_private(): void {
		$id = self::factory()->post->create();
		update_post_meta( $id, 'price', '12 USD' );
		update_post_meta( $id, '_secret', 'hidden' );
		$this->go_to( get_permalink( $id ) );

		$this->assertSame( '12 USD', Tags::resolve( 'custom_field', array( 'key' => 'price' ) ) );
		$this->assertNull( Tags::resolve( 'custom_field', array( 'key' => '_secret' ) ) );

		add_filter( 'wee_builder_pro_allow_meta', '__return_true' );
		$this->assertSame( 'hidden', Tags::resolve( 'custom_field', array( 'key' => '_secret' ) ) );
		remove_filter( 'wee_builder_pro_allow_meta', '__return_true' );

		$locked = self::factory()->post->create( array( 'post_password' => 'pw' ) );
		update_post_meta( $locked, 'price', 'locked' );
		$this->go_to( get_permalink( $locked ) );
		$this->assertNull( Tags::resolve( 'custom_field', array( 'key' => 'price' ) ) );
	}

	public function test_user_field_whitelist(): void {
		$uid = self::factory()->user->create( array( 'display_name' => 'Grace', 'user_email' => 'g@example.org' ) );
		wp_set_current_user( $uid );
		$this->go_to( home_url( '/' ) );

		$this->assertSame( 'Grace', Tags::resolve( 'user_field', array( 'field' => 'display_name' ) ) );
		$this->assertNull( Tags::resolve( 'user_field', array( 'field' => 'user_email' ) ) );

		wp_set_current_user( 0 );
		$this->assertSame( 'Guest', Tags::resolve( 'user_field', array( 'field' => 'display_name', 'fallback' => 'Guest' ) ) );
	}

	public function test_text_into_richtext_is_escaped(): void {
		$id = self::factory()->post->create( array( 'post_title' => '<script>x</script>' ) );
		$this->go_to( get_permalink( $id ) );

		$node = $this->bound( 'text', array( 'html' => '<p>old</p>' ), array( 'html' => array( 'tag' => 'post_title' ) ) );
		$this->assertStringNotContainsString( '<script>', $node['content']['html'] );
	}

	public function test_url_binding_is_cleaned(): void {
		$id = self::factory()->post->create();
		$this->go_to( get_permalink( $id ) );

		$node = $this->bound( 'button', array( 'text' => 'Go', 'url' => '#' ), array( 'url' => array( 'tag' => 'post_url' ) ) );
		$this->assertSame( get_permalink( $id ), $node['content']['url'] );
	}

	public function test_image_binding_fills_the_image_array(): void {
		$id  = self::factory()->post->create();
		$att = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg', $id );
		set_post_thumbnail( $id, $att );
		$this->go_to( get_permalink( $id ) );

		$node = $this->bound( 'image', array( 'image' => array() ), array( 'image' => array( 'tag' => 'featured_image' ) ) );
		$this->assertSame( $att, $node['content']['image']['id'] );
		$this->assertStringContainsString( 'canola', $node['content']['image']['url'] );
	}

	public function test_unknown_tag_clears_and_editor_shows_label(): void {
		$this->go_to( home_url( '/' ) );

		$front = $this->bound( 'heading', array( 'text' => 'Static' ), array( 'text' => array( 'tag' => 'nope' ) ) );
		$this->assertSame( '', $front['content']['text'] );

		$editor = $this->bound( 'heading', array( 'text' => 'Static' ), array( 'text' => array( 'tag' => 'post_title' ) ), true );
		$this->assertNotSame( '', $editor['content']['text'] );
	}

	public function test_render_pipeline_uses_the_binding(): void {
		$id = self::factory()->post->create( array( 'post_title' => 'Pipeline' ) );
		$this->go_to( get_permalink( $id ) );

		$tpl = PostType::create( 'Loop', 'loop_item' );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_cccc0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_cccc0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array(
								array(
									'id'       => 'n_cccc0003',
									'type'     => 'heading',
									'content'  => array( 'text' => 'Static', 'level' => '3' ),
									'advanced' => array( 'dynamic' => array( 'text' => array( 'tag' => 'post_title' ) ) ),
								),
							),
						),
					),
				),
			),
		);
		$this->assertIsArray( Document::save( $tpl, $tree ) );
		wp_update_post( array( 'ID' => $tpl, 'post_status' => 'publish' ) );

		$html = Frontend::embed( $tpl, true );
		$this->assertStringContainsString( 'Pipeline', $html );
		$this->assertStringNotContainsString( 'Static', $html );
		$this->assertSame( 'Static', Document::load( $tpl )['root'][0]['children'][0]['children'][0]['content']['text'] );
	}

	public function test_loop_grid_renders_each_post_with_its_own_template_data(): void {
		self::factory()->post->create( array( 'post_title' => 'Alpha', 'post_date' => '2024-01-01 00:00:00' ) );
		self::factory()->post->create( array( 'post_title' => 'Beta', 'post_date' => '2024-01-02 00:00:00' ) );

		$tpl  = PostType::create( 'Card', 'loop_item' );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_dddd0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_dddd0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array(
								array(
									'id'       => 'n_dddd0003',
									'type'     => 'heading',
									'content'  => array( 'text' => 'x', 'level' => '3' ),
									'advanced' => array( 'dynamic' => array( 'text' => array( 'tag' => 'post_title' ) ) ),
								),
							),
						),
					),
				),
			),
		);
		Document::save( $tpl, $tree );
		wp_update_post( array( 'ID' => $tpl, 'post_status' => 'publish' ) );

		$el   = Registry::instance()->get( 'loop-grid' );
		$html = $el->render(
			array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'template' => (string) $tpl, 'number' => 5, 'columns' => 2, 'orderby' => 'date', 'order' => 'ASC' ) ),
			''
		);

		$this->assertStringContainsString( '--wee-cols:2', $html );
		$this->assertSame( 2, substr_count( $html, 'class="wee-loop-item"' ) );
		$this->assertLessThan( strpos( $html, 'Beta' ), strpos( $html, 'Alpha' ) );
	}

	public function test_loop_grid_empty_and_default_card(): void {
		$el = Registry::instance()->get( 'loop-grid' );

		$empty = $el->render( array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'postType' => 'page', 'empty' => 'None here' ) ), '' );
		$this->assertStringContainsString( 'None here', $empty );

		self::factory()->post->create( array( 'post_title' => 'Solo' ) );
		$card = $el->render( array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'columns' => 99, 'number' => 1 ) ), '' );
		$this->assertStringContainsString( 'wee-loop-card', $card );
		$this->assertStringContainsString( 'wee-loop-grid--dense', $card );
	}

	public function test_loop_grid_current_uses_the_main_query(): void {
		$cat = self::factory()->category->create();
		$in  = self::factory()->post->create( array( 'post_title' => 'InCat', 'post_category' => array( $cat ) ) );
		self::factory()->post->create( array( 'post_title' => 'Other' ) );
		$this->go_to( get_category_link( $cat ) );

		$html = Registry::instance()->get( 'loop-grid' )->render( array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'source' => 'current' ) ), '' );
		$this->assertStringContainsString( 'InCat', $html );
		$this->assertStringNotContainsString( 'Other', $html );
		unset( $in );
	}
}
