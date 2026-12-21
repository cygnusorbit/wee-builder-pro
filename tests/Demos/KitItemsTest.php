<?php
/**
 * Kit sample records (patch 347): Items, import and removal.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Demos\Items;
use WeeBuilderPro\Templates\PostType;

class KitItemsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		PostType::register();
		Items::register();
		add_filter(
			'wee_builder_pro_demo_packs',
			static function ( array $packs ): array {
				$packs['items-kit'] = array(
					'slug'  => 'items-kit',
					'title' => 'Items kit',
					'pages' => array(
						array(
							'key'   => 'home',
							'title' => 'Items home',
							'tree'  => array( 'version' => 1, 'root' => array( array( 'id' => 'n_kit0000a', 'type' => 'container', 'children' => array( array( 'id' => 'n_kit0000b', 'type' => 'column', 'children' => array( array( 'id' => 'n_kit00001', 'type' => 'loop-grid', 'content' => array( 'template' => 'kit:Card', 'postType' => 'wee_item' ) ) ) ) ) ) ) ),
						),
					),
					'templates' => array(
						array( 'title' => 'Card', 'type' => 'loop_item', 'tree' => array( 'version' => 1, 'root' => array() ) ),
						array( 'title' => 'Item page', 'type' => 'single', 'conditions' => array( array( 'mode' => 'include', 'type' => 'post_type', 'value' => 'wee_item' ) ), 'tree' => array( 'version' => 1, 'root' => array() ) ),
					),
					'posts' => array(
						array( 'title' => 'Alpha', 'slug' => 'alpha', 'order' => 2, 'meta' => array( 'accent' => '#ff8a70', '_hidden' => 'x' ), 'terms' => array( Items::GROUP => array( 'Draw' ) ) ),
						array( 'title' => 'Beta', 'order' => 1 ),
						array( 'title' => 'Gone', 'type' => 'no_such_type' ),
					),
				);

				return $packs;
			}
		);
	}

	public function test_items_type_and_group_exist_and_support_menu_order(): void {
		$this->assertTrue( post_type_exists( Items::TYPE ) );
		$this->assertTrue( taxonomy_exists( Items::GROUP ) );
		$this->assertTrue( post_type_supports( Items::TYPE, 'page-attributes' ) );
	}

	public function test_import_creates_records_with_meta_terms_and_order(): void {
		$r = Importer::import( 'items-kit', false );

		$this->assertIsArray( $r );
		$this->assertSame( 2, $r['posts'], 'unknown types are skipped' );

		$posts = get_posts( array( 'post_type' => Items::TYPE, 'orderby' => 'menu_order', 'order' => 'ASC', 'numberposts' => 10 ) );

		$this->assertSame( array( 'Beta', 'Alpha' ), wp_list_pluck( $posts, 'post_title' ) );
		$this->assertSame( '#ff8a70', get_post_meta( $posts[1]->ID, 'accent', true ) );
		$this->assertSame( '', get_post_meta( $posts[1]->ID, '_hidden', true ), 'private fields are not imported' );
		$this->assertSame( array( 'Draw' ), wp_get_object_terms( $posts[1]->ID, Items::GROUP, array( 'fields' => 'names' ) ) );
	}

	public function test_remove_deletes_the_imported_records_only(): void {
		$own = self::factory()->post->create( array( 'post_type' => Items::TYPE, 'post_title' => 'Mine' ) );

		Importer::import( 'items-kit', false );
		$this->assertTrue( Importer::remove( 'items-kit' ) );

		$left = get_posts( array( 'post_type' => Items::TYPE, 'numberposts' => 10, 'fields' => 'ids' ) );

		$this->assertSame( array( $own ), $left );
	}

	public function test_kit_loop_token_becomes_the_imported_template_id(): void {
		Importer::import( 'items-kit', false );

		$rec  = Importer::record( 'items-kit' );
		$tpl  = 0;
		foreach ( $rec['templates'] as $id ) {
			if ( 'loop_item' === PostType::type_of( (int) $id ) ) {
				$tpl = (int) $id;
			}
		}

		$this->assertGreaterThan( 0, $tpl );
		$tree = \WeeBuilder\Document::load( (int) $rec['pages'][0] );

		$this->assertSame( (string) $tpl, $tree['root'][0]['children'][0]['children'][0]['content']['template'] );
	}

	public function test_kit_template_conditions_are_stored(): void {
		Importer::import( 'items-kit', false );

		foreach ( Importer::record( 'items-kit' )['templates'] as $id ) {
			if ( 'single' === PostType::type_of( (int) $id ) ) {
				$rules = json_decode( (string) get_post_meta( (int) $id, PostType::META_CONDITIONS, true ), true );

				$this->assertSame( 'post_type', $rules[0]['type'] );
				$this->assertSame( 'wee_item', $rules[0]['value'] );

				return;
			}
		}

		$this->fail( 'single template not imported' );
	}
}
