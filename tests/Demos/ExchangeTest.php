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
