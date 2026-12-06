<?php
/**
 * Theme templates: post type, settings and picking the winner for a request.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Admin\EditorPage;
use WeeBuilder\Support\EditAccess;
use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

class ResolverTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		Resolver::flush();
	}

	private function template( string $type, array $rules, int $priority = 10, string $status = 'publish' ): int {
		$id = PostType::create( 'T', $type );
		$this->assertIsInt( $id );
		PostType::save_settings( $id, $type, $priority, $rules );
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		Resolver::flush();

		return $id;
	}

	private static function ctx( array $over = array() ): array {
		return array_merge( Context::blank(), $over );
	}

	public function test_the_pro_tier_is_on_and_the_type_exists(): void {
		$this->assertSame( 'pro', \WeeBuilder\Features\Gate::tier() );
		$this->assertTrue( post_type_exists( PostType::NAME ) );
		$this->assertFalse( get_post_type_object( PostType::NAME )->public );
	}

	public function test_create_sets_defaults_and_rejects_unknown_types(): void {
		$id = PostType::create( 'Main header', 'header' );

		$this->assertSame( 'draft', get_post_status( $id ) );
		$this->assertSame( 'header', PostType::type_of( $id ) );
		$this->assertSame( 10, PostType::priority_of( $id ) );
		$this->assertSame( array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) ), PostType::rules_of( $id ) );
		$this->assertWPError( PostType::create( 'x', 'sidebar' ) );
		$this->assertSame( 'Header', get_the_title( PostType::create( '   ', 'header' ) ) );
	}

	public function test_a_draft_template_is_never_picked(): void {
		$this->template( 'header', array( array( 'type' => 'all' ) ), 10, 'draft' );

		$this->assertSame( 0, Resolver::pick( 'header', self::ctx() ) );
	}

	public function test_a_matching_active_template_is_picked_by_type(): void {
		$header = $this->template( 'header', array( array( 'type' => 'all' ) ) );
		$footer = $this->template( 'footer', array( array( 'type' => 'all' ) ) );

		$this->assertSame( $header, Resolver::pick( 'header', self::ctx() ) );
		$this->assertSame( $footer, Resolver::pick( 'footer', self::ctx() ) );
		$this->assertSame( 0, Resolver::pick( 'sidebar', self::ctx() ) );
	}

	public function test_conditions_decide_where_it_loads(): void {
		$id = $this->template( 'header', array( array( 'type' => 'post_type', 'value' => 'page' ) ) );

		$this->assertSame( $id, Resolver::pick( 'header', self::ctx( array( 'singular' => true, 'post_type' => 'page' ) ) ) );
		$this->assertSame( 0, Resolver::pick( 'header', self::ctx( array( 'singular' => true, 'post_type' => 'post' ) ) ) );
		$this->assertSame( 0, Resolver::pick( 'header', self::ctx( array( 'search' => true ) ) ) );
	}

	public function test_priority_then_specificity_then_newest(): void {
		$site     = $this->template( 'header', array( array( 'type' => 'all' ) ), 10 );
		$specific = $this->template( 'header', array( array( 'type' => 'post', 'value' => '5' ) ), 10 );
		$ctx      = self::ctx( array( 'singular' => true, 'post_type' => 'page', 'post_id' => 5 ) );

		$this->assertSame( $specific, Resolver::pick( 'header', $ctx ), 'specificity wins at equal priority' );

		$urgent = $this->template( 'header', array( array( 'type' => 'all' ) ), 1 );
		$this->assertSame( $urgent, Resolver::pick( 'header', $ctx ), 'a lower priority number wins first' );

		$twin = $this->template( 'header', array( array( 'type' => 'all' ) ), 1 );
		$this->assertSame( $twin, Resolver::pick( 'header', $ctx ), 'the newest wins a full tie' );
		$this->assertNotSame( $site, Resolver::pick( 'header', $ctx ) );
	}

	public function test_current_request_context(): void {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$id   = $this->template( 'header', array( array( 'type' => 'post', 'value' => (string) $page ) ) );

		$this->go_to( get_permalink( $page ) );
		$this->assertSame( $id, Resolver::pick( 'header' ) );

		$this->go_to( home_url( '/?s=nothing' ) );
		$this->assertSame( 0, Resolver::pick( 'header' ) );

		$cat = self::factory()->category->create();
		$tpl = $this->template( 'footer', array( array( 'type' => 'term', 'value' => 'category:' . $cat ) ) );
		$this->go_to( get_category_link( $cat ) );
		$this->assertSame( $tpl, Resolver::pick( 'footer' ) );

		$post = self::factory()->post->create( array( 'post_category' => array( $cat ) ) );
		$this->go_to( get_permalink( $post ) );
		$this->assertSame( $tpl, Resolver::pick( 'footer' ) );
	}

	public function test_user_conditions_follow_the_current_user(): void {
		$id = $this->template( 'header', array( array( 'type' => 'role', 'value' => 'editor' ) ) );

		$this->go_to( home_url( '/' ) );
		$this->assertSame( 0, Resolver::pick( 'header' ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( $id, Resolver::pick( 'header' ) );
	}

	public function test_the_core_editor_can_open_a_template_for_admins_only(): void {
		$id = PostType::create( 'H', 'header' );

		$this->assertTrue( EditAccess::supports( $id ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertFalse( EditAccess::can_edit( $id ) );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertTrue( EditAccess::can_edit( $id ) );
		$this->assertStringContainsString( 'post=' . $id, EditorPage::url( $id ) );

		wp_trash_post( $id );
		$this->assertFalse( EditAccess::supports( $id ) );
	}
}
