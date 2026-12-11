<?php
/**
 * Demo importer.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Templates\PostType;

class DemosTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		PostType::register();
	}

	public function test_bundled_packs_are_valid(): void {
		$packs = Importer::packs();

		$this->assertArrayHasKey( 'studio', $packs );
		$this->assertArrayHasKey( 'storefront', $packs );

		foreach ( $packs as $pack ) {
			foreach ( $pack['pages'] as $page ) {
				$this->assertSame( 1, $page['tree']['version'] );
				$this->assertNotEmpty( $page['tree']['root'] );
			}
		}
	}

	public function test_import_creates_builder_pages_and_templates(): void {
		$r = Importer::import( 'studio', true );

		$this->assertIsArray( $r );
		$this->assertSame( 3, $r['pages'] );
		$this->assertSame( 2, $r['templates'] );

		$rec = Importer::record( 'studio' );
		$home = $rec['front'];

		$this->assertSame( 'publish', get_post_status( $home ) );
		$this->assertTrue( Document::is_enabled( $home ) );
		$this->assertSame( $home, (int) get_option( 'page_on_front' ) );
		$this->assertSame( 'page', get_option( 'show_on_front' ) );
		$this->assertSame( 'header', PostType::type_of( $rec['templates'][0] ) );
		$this->assertSame( 'publish', get_post_status( $rec['templates'][0] ), 'demo templates are live' );
	}

	public function test_import_twice_is_refused_and_does_not_duplicate(): void {
		Importer::import( 'storefront', false );
		$count = wp_count_posts( 'page' )->publish;

		$this->assertWPError( Importer::import( 'storefront', false ) );
		$this->assertSame( $count, wp_count_posts( 'page' )->publish );
		$this->assertNotSame( 'page', get_option( 'show_on_front' ) );
	}

	public function test_remove_deletes_only_imported_posts_and_restores_homepage(): void {
		$mine = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Mine' ) );
		update_option( 'show_on_front', 'posts' );

		Importer::import( 'studio', true );
		$rec = Importer::record( 'studio' );

		$this->assertTrue( Importer::remove( 'studio' ) );
		$this->assertNull( get_post( $rec['pages'][0] ) );
		$this->assertNull( get_post( $rec['templates'][0] ) );
		$this->assertNotNull( get_post( $mine ) );
		$this->assertSame( 'posts', get_option( 'show_on_front' ) );
		$this->assertNull( Importer::record( 'studio' ) );
		$this->assertFalse( Importer::remove( 'studio' ) );
	}

	public function test_unknown_pack_errors(): void {
		$this->assertWPError( Importer::import( 'nope', false ) );
	}
}
