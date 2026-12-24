<?php
/**
 * Kit export / import (JSON).
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilderPro\Demos\Exchange;
use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Templates\PostType;

class ExchangeTest extends WP_UnitTestCase {

	private const TREE = array(
		'version' => 1,
		'root'    => array( array( 'type' => 'container' ) ),
	);

	public function set_up(): void {
		parent::set_up();
		PostType::register();
		delete_option( Exchange::OPTION );
	}

	public function test_export_lists_builder_pages_templates_and_tokens(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'About us', 'post_name' => 'about-us' ) );
		Document::save( $page, self::TREE );
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Plain page' ) );

		$kit = Exchange::export( 'My Design' );

		$this->assertSame( 'my-design', $kit['slug'] );
		$this->assertSame( 'My Design', $kit['title'] );
		$this->assertSame( array( 'about-us' ), array_column( $kit['pages'], 'key' ) );
		$this->assertArrayHasKey( 'colors', $kit['tokens'] );
		$this->assertSame( 1, $kit['format'] );
	}

	public function test_export_then_import_round_trips_and_can_be_imported_as_a_demo(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home' ) );
		Document::save( $page, self::TREE );

		$slug = Exchange::import( (string) wp_json_encode( Exchange::export( 'Round Trip' ) ) );

		$this->assertSame( 'round-trip', $slug );
		$this->assertArrayHasKey( 'round-trip', Importer::packs() );
		$this->assertTrue( Importer::packs()['round-trip']['custom'] );

		$result = Importer::import( 'round-trip', false );

		$this->assertIsArray( $result );
		$this->assertSame( 1, $result['pages'] );
		$this->assertFalse( Exchange::delete( 'round-trip' ), 'not while imported' );
		$this->assertTrue( Importer::remove( 'round-trip' ) );
		$this->assertTrue( Exchange::delete( 'round-trip' ) );
		$this->assertArrayNotHasKey( 'round-trip', Importer::packs() );
	}

	public function test_a_kit_file_brings_menus_rules_priority_and_pictures(): void {
		$png    = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhWpkjwAAAABJRU5ErkJggg==' ); // phpcs:ignore
		$upload = wp_upload_bits( 'kit-pic.png', null, $png );
		$page   = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Pricing', 'post_name' => 'pricing' ) );
		Document::save( $page, array( 'version' => 1, 'root' => array( array( 'type' => 'container', 'children' => array( array( 'type' => 'column', 'children' => array( array( 'type' => 'image', 'content' => array( 'image' => array( 'id' => 999, 'url' => $upload['url'], 'alt' => 'x' ) ) ) ) ) ) ) ) ) );
		$inpage = wp_create_nav_menu( 'Side' );
		$tree   = Document::load( $page );
		$tree['root'][0]['children'][0]['children'][] = array( 'type' => 'nav-menu', 'content' => array( 'menu' => (string) $inpage ) );
		Document::save( $page, $tree );
		update_option( 'page_on_front', $page );
		update_option( 'show_on_front', 'page' );

		$menu = wp_create_nav_menu( 'Main' );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $page, 'menu-item-title' => 'Pricing', 'menu-item-status' => 'publish' ) );
		$head = PostType::create( 'Head', 'header' );
		Document::save( $head, array( 'version' => 1, 'root' => array( array( 'type' => 'container', 'children' => array( array( 'type' => 'column', 'children' => array( array( 'type' => 'nav-menu', 'content' => array( 'menu' => (string) $menu ) ) ) ) ) ) ) ) );
		wp_update_post( array( 'ID' => $head, 'post_status' => 'publish' ) );
		update_post_meta( $head, PostType::META_PRIORITY, 5 );
		update_post_meta( $head, PostType::META_CONDITIONS, wp_slash( wp_json_encode( array( array( 'mode' => 'include', 'type' => 'logged_in', 'value' => '' ) ) ) ) );

		$file = (string) wp_json_encode( Exchange::export( 'Full' ) );
		$this->assertStringContainsString( '{{wee_home}}', $file );

		wp_delete_post( $page, true );
		wp_delete_post( $head, true );
		wp_delete_nav_menu( $menu );
		wp_delete_nav_menu( $inpage );
		wp_delete_file( $upload['file'] );
		update_option( 'page_on_front', 0 );

		$slug = Exchange::import( $file );
		$this->assertIsString( $slug );
		$this->assertIsArray( Importer::import( $slug, true, true ) );

		$front = (int) get_option( 'page_on_front' );
		$this->assertSame( 'pricing', get_post_field( 'post_name', $front ) );
		$image = Document::load( $front )['root'][0]['children'][0]['children'][0]['content']['image'];
		$this->assertGreaterThan( 0, $image['id'] );
		$this->assertFileExists( get_attached_file( $image['id'] ) );

		$side = (int) Document::load( $front )['root'][0]['children'][0]['children'][1]['content']['menu'];
		$this->assertSame( 'Side', (string) wp_get_nav_menu_object( $side )->name );

		$heads = get_posts( array( 'post_type' => PostType::NAME, 'post_status' => 'publish', 'fields' => 'ids' ) );
		$this->assertCount( 1, $heads );
		$this->assertSame( 5, PostType::priority_of( $heads[0] ) );
		$this->assertSame( 'logged_in', PostType::rules_of( $heads[0] )[0]['type'] );
		$new   = (int) Document::load( $heads[0] )['root'][0]['children'][0]['children'][0]['content']['menu'];
		$items = wp_get_nav_menu_items( $new );
		$this->assertSame( array( 'Pricing' ), array_values( wp_list_pluck( $items, 'title' ) ) );
		$this->assertSame( $front, (int) $items[0]->object_id );
	}

	public function test_import_rejects_bad_files(): void {
		foreach ( array( '', 'not json', '[]', '{"title":"x"}', '{"pages":[{"title":"No tree"}]}', '{"format":99,"pages":[]}' ) as $text ) {
			$this->assertWPError( Exchange::import( $text ), $text );
		}

		$this->assertSame( array(), Exchange::kits() );
	}

	public function test_import_keeps_slugs_unique_and_drops_unknown_template_types(): void {
		$file = (string) wp_json_encode(
			array(
				'slug'      => 'studio',
				'title'     => 'Clash',
				'pages'     => array( array( 'key' => 'a', 'title' => 'A', 'tree' => self::TREE ) ),
				'templates' => array( array( 'title' => 'Bad', 'type' => 'nope', 'tree' => self::TREE ), array( 'title' => 'Head', 'type' => 'header', 'tree' => self::TREE ) ),
			)
		);

		$one = Exchange::import( $file );
		$two = Exchange::import( $file );

		$this->assertSame( 'studio', $one );
		$this->assertSame( 'studio-2', $two );
		$this->assertCount( 1, Exchange::kits()['studio']['templates'] );
	}

	public function test_two_pages_of_an_imported_kit_do_not_share_node_ids(): void {
		$file = (string) wp_json_encode(
			array(
				'title' => 'Ids',
				'pages' => array(
					array( 'key' => 'a', 'title' => 'A', 'tree' => self::TREE ),
					array( 'key' => 'b', 'title' => 'B', 'tree' => self::TREE ),
				),
			)
		);

		$slug = Exchange::import( $file );
		$kit  = Exchange::kits()[ $slug ];

		$this->assertNotSame( $kit['pages'][0]['tree']['root'][0]['id'], $kit['pages'][1]['tree']['root'][0]['id'] );
	}
}
