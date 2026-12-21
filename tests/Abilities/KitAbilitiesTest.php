<?php
/**
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilderPro\Abilities\KitAbilities;
use WeeBuilderPro\Demos\Exchange;
use WeeBuilderPro\Demos\Importer;

final class AbilitiesKitAbilitiesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( Exchange::OPTION );
		delete_option( Importer::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * A builder page with one section.
	 */
	private function builder_page( string $status, string $title ): int {
		$id = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => $status, 'post_title' => $title ) );
		Document::save( $id, array( 'root' => array( array( 'id' => 'a1', 'type' => 'container', 'content' => array(), 'children' => array() ) ) ) );

		return $id;
	}

	public function test_export_includes_drafts_only_when_asked(): void {
		$this->builder_page( 'publish', 'Live page' );
		$this->builder_page( 'draft', 'Draft page' );
		$without = KitAbilities::export_kit( array( 'title' => 'A' ) );
		$with    = KitAbilities::export_kit( array( 'title' => 'B', 'include_drafts' => true ) );
		$this->assertSame( 1, $without['pages'] );
		$this->assertSame( 2, $with['pages'] );
	}

	public function test_export_with_no_pages_errors(): void {
		$r = KitAbilities::export_kit( array( 'title' => 'Empty' ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_pro_kit_empty', $r->get_error_code() );
		$this->assertSame( array(), Exchange::kits() );
	}

	public function test_import_page_creates_draft(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit = KitAbilities::export_kit( array( 'title' => 'K' ) );
		$key = Exchange::kits()[ $kit['slug'] ]['pages'][0]['key'];
		$r   = KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'page', 'key' => $key ) );
		$this->assertSame( 'draft', get_post_status( $r['page_id'] ) );
	}

	public function test_import_kit_needs_confirm(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit = KitAbilities::export_kit( array( 'title' => 'K' ) );
		$r   = KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit' ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_confirm_live', $r->get_error_code() );
	}

	public function test_import_dry_run_writes_nothing(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit    = KitAbilities::export_kit( array( 'title' => 'K' ) );
		$before = wp_count_posts( 'page' )->publish;
		$r      = KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit', 'dry_run' => true ) );
		$this->assertTrue( $r['dry_run'] );
		$this->assertSame( $before, wp_count_posts( 'page' )->publish );
	}

	public function test_second_import_passes_through_demo_done(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit = KitAbilities::export_kit( array( 'title' => 'K' ) );
		KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit', 'confirm_live' => true ) );
		$count = wp_count_posts( 'page' )->publish;
		$r     = KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit', 'confirm_live' => true ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_pro_demo_done', $r->get_error_code() );
		$this->assertSame( $count, wp_count_posts( 'page' )->publish );
	}

	public function test_remove_needs_confirm(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit = KitAbilities::export_kit( array( 'title' => 'K' ) );
		KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit', 'confirm_live' => true ) );
		$r = KitAbilities::remove_kit_import( array( 'slug' => $kit['slug'] ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_confirm_live', $r->get_error_code() );
		$ok = KitAbilities::remove_kit_import( array( 'slug' => $kit['slug'], 'confirm_live' => true ) );
		$this->assertSame( $kit['slug'], $ok['removed'] );
	}

	public function test_delete_kit_only_custom_and_not_imported(): void {
		$this->builder_page( 'publish', 'Home' );
		$kit = KitAbilities::export_kit( array( 'title' => 'K' ) );
		KitAbilities::import_kit( array( 'slug' => $kit['slug'], 'mode' => 'kit', 'confirm_live' => true ) );
		$this->assertSame( 'wee_builder_kit_imported', KitAbilities::delete_kit( array( 'slug' => $kit['slug'] ) )->get_error_code() );
		KitAbilities::remove_kit_import( array( 'slug' => $kit['slug'], 'confirm_live' => true ) );
		$this->assertSame( $kit['slug'], KitAbilities::delete_kit( array( 'slug' => $kit['slug'] ) )['deleted'] );
		$this->assertSame( 'wee_builder_kit_not_custom', KitAbilities::delete_kit( array( 'slug' => 'lattice' ) )->get_error_code() );
	}

	/**
	 * Two imported kits, each with one published template and a front page (wee-patch-923).
	 *
	 * @return array{a:int,b:int,pa:int,pb:int}
	 */
	private function two_imported_kits(): array {
		$mk = static fn( string $type ): int => self::factory()->post->create( array( 'post_type' => \WeeBuilderPro\Templates\PostType::NAME, 'post_status' => 'publish', 'post_title' => $type ) );
		$a  = $mk( 'a header' );
		$b  = $mk( 'b header' );
		$pa = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'A home' ) );
		$pb = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'B home' ) );
		update_option(
			Importer::OPTION,
			array(
				'a' => array( 'pages' => array( $pa ), 'templates' => array( $a ), 'posts' => array(), 'front' => $pa ),
				'b' => array( 'pages' => array( $pb ), 'templates' => array( $b ), 'posts' => array(), 'front' => $pb ),
			)
		);

		return array( 'a' => $a, 'b' => $b, 'pa' => $pa, 'pb' => $pb );
	}

	public function test_switch_kit_needs_confirm_and_an_import(): void {
		$this->two_imported_kits();
		$r = KitAbilities::switch_kit( array( 'slug' => 'a' ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_confirm_live', $r->get_error_code() );
		$r = KitAbilities::switch_kit( array( 'slug' => 'nope', 'confirm_live' => true ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_kit_not_imported', $r->get_error_code() );
	}

	public function test_switch_kit_parks_the_others(): void {
		$k = $this->two_imported_kits();
		$r = KitAbilities::switch_kit( array( 'slug' => 'b', 'confirm_live' => true ) );
		$this->assertSame( 'b', $r['live'] );
		$this->assertSame( array( 'a' ), $r['parked'] );
		$this->assertSame( 'draft', get_post_status( $k['a'] ) );
		$this->assertSame( 'publish', get_post_status( $k['b'] ) );
		$this->assertSame( 'publish', get_post_status( $k['pa'] ), 'pages of a parked kit stay published' );
		$this->assertSame( $k['pb'], (int) get_option( 'page_on_front' ) );
		$this->assertSame( 'b', Importer::live() );
	}

	public function test_switch_back_restores_the_first_kit_exactly(): void {
		$k = $this->two_imported_kits();
		KitAbilities::switch_kit( array( 'slug' => 'b', 'confirm_live' => true ) );
		KitAbilities::switch_kit( array( 'slug' => 'a', 'confirm_live' => true ) );
		$this->assertSame( 'publish', get_post_status( $k['a'] ) );
		$this->assertSame( 'draft', get_post_status( $k['b'] ) );
		$this->assertSame( $k['pa'], (int) get_option( 'page_on_front' ) );
		$this->assertSame( 'a', Importer::live() );
	}

	public function test_switch_kit_is_idempotent_and_keeps_draft_alternatives(): void {
		$k   = $this->two_imported_kits();
		$alt = self::factory()->post->create( array( 'post_type' => \WeeBuilderPro\Templates\PostType::NAME, 'post_status' => 'draft', 'post_title' => 'a alternative' ) );
		$all = get_option( Importer::OPTION );
		$all['a']['templates'][] = $alt;
		update_option( Importer::OPTION, $all );
		KitAbilities::switch_kit( array( 'slug' => 'b', 'confirm_live' => true ) );
		KitAbilities::switch_kit( array( 'slug' => 'b', 'confirm_live' => true ) );
		KitAbilities::switch_kit( array( 'slug' => 'a', 'confirm_live' => true ) );
		$this->assertSame( 'publish', get_post_status( $k['a'] ) );
		$this->assertSame( 'draft', get_post_status( $alt ), 'an alternative the kit saved as a draft stays a draft' );
	}

	public function test_list_kits_reports_the_live_kit(): void {
		$this->two_imported_kits();
		KitAbilities::switch_kit( array( 'slug' => 'a', 'confirm_live' => true ) );
		$this->assertSame( 'a', KitAbilities::list_kits()['live'] );
	}

	public function test_exchange_export_default_unchanged(): void {
		$this->builder_page( 'publish', 'Live page' );
		$this->builder_page( 'draft', 'Draft page' );
		$this->assertCount( 1, Exchange::export( 'X' )['pages'] );
	}
}
