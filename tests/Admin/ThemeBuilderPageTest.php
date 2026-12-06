<?php
/**
 * Theme Builder admin screen handlers.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Admin\ThemeBuilderPage;
use WeeBuilderPro\Templates\PostType;

class ThemeBuilderPageTest extends WP_UnitTestCase {

	private int $admin;

	public function set_up(): void {
		parent::set_up();
		$this->admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $this->admin );
		$_POST = array();
		$_REQUEST = array();
		add_filter( 'wp_redirect', array( $this, 'capture_redirect' ), 1 );
		$this->redirect = '';
	}

	public function tear_down(): void {
		$_POST = array();
		$_REQUEST = array();
		parent::tear_down();
	}

	private string $redirect = '';

	public function capture_redirect( $location ) {
		$this->redirect = (string) $location;
		return false; // Stop wp_redirect() sending headers.
	}

	private function post( string $action, array $data ): void {
		$data['_wpnonce'] = wp_create_nonce( $action );
		$_POST            = $data;
		$_REQUEST         = $data;
	}

	public function test_create_makes_a_draft_and_opens_the_editor(): void {
		$this->post( 'wee_tb_create', array( 'title' => 'My header', 'type' => 'header' ) );
		ThemeBuilderPage::handle_create();

		$posts = ThemeBuilderPage::templates();
		$this->assertCount( 1, $posts );
		$this->assertSame( 'draft', $posts[0]->post_status );
		$this->assertSame( 'header', PostType::type_of( $posts[0]->ID ) );
		$this->assertStringContainsString( (string) $posts[0]->ID, $this->redirect );
	}

	public function test_save_stores_type_priority_conditions_and_publishes_when_active(): void {
		$id = PostType::create( 'T', 'header' );
		$this->post(
			'wee_tb_save',
			array(
				'id'       => $id,
				'type'     => 'footer',
				'priority' => '25',
				'active'   => '1',
				'rules'    => array(
					array( 'mode' => 'include', 'type' => 'post_type', 'value' => 'page' ),
					array( 'mode' => 'exclude', 'type' => 'logged_in', 'value' => '' ),
					array( 'mode' => 'include', 'type' => 'bogus', 'value' => 'x' ),
				),
			)
		);
		ThemeBuilderPage::handle_save();

		$this->assertSame( 'publish', get_post_status( $id ) );
		$this->assertSame( 'footer', PostType::type_of( $id ) );
		$this->assertSame( 25, PostType::priority_of( $id ) );
		$this->assertCount( 2, PostType::rules_of( $id ), 'unknown rule type dropped' );
		$this->assertStringContainsString( 'wee_notice=saved', $this->redirect );
	}

	public function test_save_without_active_returns_it_to_draft(): void {
		$id = PostType::create( 'T', 'header' );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		$this->post( 'wee_tb_save', array( 'id' => $id, 'type' => 'header', 'priority' => '10', 'rules' => array() ) );
		ThemeBuilderPage::handle_save();

		$this->assertSame( 'draft', get_post_status( $id ) );
	}

	public function test_save_rejects_a_post_that_is_not_a_template(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->post( 'wee_tb_save', array( 'id' => $page, 'type' => 'header', 'active' => '1' ) );
		ThemeBuilderPage::handle_save();

		$this->assertSame( 'publish', get_post_status( $page ) );
		$this->assertSame( '', (string) get_post_meta( $page, PostType::META_TYPE, true ) );
		$this->assertStringContainsString( 'wee_notice=error', $this->redirect );
	}

	public function test_trash_moves_a_template_to_the_trash(): void {
		$id = PostType::create( 'T', 'footer' );
		$this->post( 'wee_tb_trash', array( 'id' => $id ) );
		ThemeBuilderPage::handle_trash();

		$this->assertSame( 'trash', get_post_status( $id ) );
		$this->assertStringContainsString( 'wee_notice=trashed', $this->redirect );
	}

	public function test_trash_never_touches_other_post_types(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$this->post( 'wee_tb_trash', array( 'id' => $page ) );
		ThemeBuilderPage::handle_trash();

		$this->assertSame( 'publish', get_post_status( $page ) );
	}

	public function test_users_without_the_capability_are_refused(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->post( 'wee_tb_create', array( 'title' => 'x', 'type' => 'header' ) );

		$this->expectException( WPDieException::class );
		ThemeBuilderPage::handle_create();
	}

	public function test_a_bad_nonce_is_refused(): void {
		$_POST = $_REQUEST = array( 'title' => 'x', 'type' => 'header', '_wpnonce' => 'nope' );

		$this->expectException( WPDieException::class );
		ThemeBuilderPage::handle_create();
	}

	public function test_summary_describes_rules(): void {
		$this->assertSame( 'Nowhere', ThemeBuilderPage::summary( array() ) );
		$out = ThemeBuilderPage::summary(
			array(
				array( 'mode' => 'include', 'type' => 'post_type', 'value' => 'page' ),
				array( 'mode' => 'exclude', 'type' => 'front_page', 'value' => '' ),
			)
		);
		$this->assertStringContainsString( 'page', $out );
		$this->assertStringContainsString( 'Not: ', $out );
	}

	public function test_the_screen_renders_cards_with_a_slide_switch(): void {
		PostType::create( 'Shop header', 'header' );
		ob_start();
		ThemeBuilderPage::render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Shop header', $html );
		$this->assertStringContainsString( 'role="switch"', $html );
		$this->assertStringNotContainsString( 'type="checkbox"', $html );
		$this->assertStringContainsString( 'Edit with Wee-Builder', $html );
	}
}
