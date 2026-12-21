<?php
/**
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Abilities\ItemAbilities;
use WeeBuilderPro\Demos\Items;

final class AbilitiesItemAbilitiesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		Items::register();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function test_new_item_is_draft(): void {
		$r = ItemAbilities::save_item( array( 'title' => 'Thing' ) );
		$this->assertSame( 'draft', $r['status'] );
	}

	public function test_publish_needs_confirm(): void {
		$r = ItemAbilities::save_item( array( 'title' => 'Thing', 'status' => 'publish' ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_confirm_live', $r->get_error_code() );
		$ok = ItemAbilities::save_item( array( 'title' => 'Thing', 'status' => 'publish', 'confirm_live' => true ) );
		$this->assertSame( 'publish', $ok['status'] );
	}

	public function test_update_of_published_item_needs_confirm(): void {
		$made = ItemAbilities::save_item( array( 'title' => 'Live', 'status' => 'publish', 'confirm_live' => true ) );
		$r    = ItemAbilities::save_item( array( 'id' => $made['id'], 'title' => 'Changed' ) );
		$this->assertWPError( $r );
		$this->assertSame( 'Live', get_the_title( $made['id'] ) );
	}

	public function test_bad_accent_dropped_with_warning(): void {
		$r = ItemAbilities::save_item( array( 'title' => 'Thing', 'accent' => 'url(javascript:x)' ) );
		$this->assertNotEmpty( $r['warnings'] );
		$this->assertSame( '', (string) get_post_meta( $r['id'], 'accent', true ) );
		$this->assertSame( 'draft', $r['status'] );
	}

	public function test_tags_truncated_with_warning(): void {
		$r = ItemAbilities::save_item( array( 'title' => 'Thing', 'tags' => str_repeat( 'a', 300 ) ) );
		$this->assertNotEmpty( $r['warnings'] );
		$this->assertSame( 200, strlen( (string) get_post_meta( $r['id'], 'tags', true ) ) );
	}

	public function test_restore_puts_back_previous_title(): void {
		$made = ItemAbilities::save_item( array( 'title' => 'First' ) );
		ItemAbilities::save_item( array( 'id' => $made['id'], 'title' => 'Second' ) );
		ItemAbilities::restore_item( array( 'id' => $made['id'] ) );
		$this->assertSame( 'First', get_the_title( $made['id'] ) );
	}

	public function test_contributor_cannot_publish(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'contributor' ) ) );
		$r = ItemAbilities::save_item( array( 'title' => 'Thing', 'status' => 'publish', 'confirm_live' => true ) );
		$this->assertWPError( $r );
		$this->assertSame( 'wee_builder_forbidden', $r->get_error_code() );
	}

	public function test_list_filters_by_group(): void {
		ItemAbilities::save_item( array( 'title' => 'In', 'groups' => array( 'Apps' ) ) );
		ItemAbilities::save_item( array( 'title' => 'Out', 'groups' => array( 'Press' ) ) );
		$r = ItemAbilities::list_items( array( 'group' => 'apps' ) );
		$this->assertSame( array( 'In' ), array_column( $r['items'], 'title' ) );
	}
}
