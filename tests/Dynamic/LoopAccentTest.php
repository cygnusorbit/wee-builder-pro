<?php
/**
 * Loop Grid accent colour and item number (patch 346).
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilder\Elements\Registry;
use WeeBuilder\Frontend;
use WeeBuilderPro\Dynamic\Tags;
use WeeBuilderPro\Elements\LoopGrid;
use WeeBuilderPro\Templates\PostType;

class LoopAccentTest extends WP_UnitTestCase {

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

	public function test_safe_color_accepts_colours_and_drops_everything_else(): void {
		$this->assertSame( '#7fb0ff', LoopGrid::safe_color( ' #7fb0ff ' ) );
		$this->assertSame( 'rgb(12, 34, 56)', LoopGrid::safe_color( 'rgb(12, 34, 56)' ) );
		$this->assertSame( 'hsl(200 50% 40%)', LoopGrid::safe_color( 'hsl(200 50% 40%)' ) );
		$this->assertSame( '', LoopGrid::safe_color( 'red;background:url(x)' ) );
		$this->assertSame( '', LoopGrid::safe_color( 'url(javascript:alert(1))' ) );
		$this->assertSame( '', LoopGrid::safe_color( array( '#fff' ) ) );
	}

	public function test_items_get_index_and_accent_from_the_field(): void {
		$a = self::factory()->post->create( array( 'post_title' => 'Alpha', 'post_date' => '2024-01-01 00:00:00' ) );
		$b = self::factory()->post->create( array( 'post_title' => 'Beta', 'post_date' => '2024-01-02 00:00:00' ) );
		update_post_meta( $a, 'accent', '#ff8a70' );
		update_post_meta( $b, 'accent', 'red;background:url(x)' );

		$html = Registry::instance()->get( 'loop-grid' )->render(
			array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'number' => 5, 'orderby' => 'date', 'order' => 'ASC', 'accentField' => 'accent' ) ),
			''
		);

		$this->assertSame( 2, substr_count( $html, 'class="wee-loop-item"' ) );
		$this->assertStringContainsString( 'data-wee-index="1"', $html );
		$this->assertStringContainsString( 'data-wee-index="2"', $html );
		$this->assertSame( 1, substr_count( $html, '--wee-accent:#ff8a70' ) );
		$this->assertStringNotContainsString( 'background:url', $html );
	}

	public function test_protected_fields_are_not_used_for_the_accent(): void {
		$a = self::factory()->post->create( array( 'post_title' => 'Alpha' ) );
		update_post_meta( $a, '_accent', '#ff8a70' );

		$html = Registry::instance()->get( 'loop-grid' )->render(
			array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'accentField' => '_accent' ) ),
			''
		);

		$this->assertStringNotContainsString( '--wee-accent', $html );
	}

	public function test_loop_number_tag_counts_items_and_is_empty_outside_a_loop(): void {
		self::factory()->post->create( array( 'post_title' => 'Alpha', 'post_date' => '2024-01-01 00:00:00' ) );
		self::factory()->post->create( array( 'post_title' => 'Beta', 'post_date' => '2024-01-02 00:00:00' ) );

		$this->assertNull( Tags::resolve( 'loop_number', array() ) );

		$tpl  = PostType::create( 'Numbered', 'loop_item' );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_eeee0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_eeee0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array(
								array(
									'id'       => 'n_eeee0003',
									'type'     => 'heading',
									'content'  => array( 'text' => 'x', 'level' => '3' ),
									'advanced' => array( 'dynamic' => array( 'text' => array( 'tag' => 'loop_number' ) ) ),
								),
							),
						),
					),
				),
			),
		);
		Document::save( $tpl, $tree );
		wp_update_post( array( 'ID' => $tpl, 'post_status' => 'publish' ) );

		$html = Registry::instance()->get( 'loop-grid' )->render(
			array( 'id' => 'n_g', 'type' => 'loop-grid', 'content' => array( 'template' => (string) $tpl, 'number' => 5, 'orderby' => 'date', 'order' => 'ASC' ) ),
			''
		);

		$this->assertStringContainsString( '>01<', $html );
		$this->assertStringContainsString( '>02<', $html );
	}
}
