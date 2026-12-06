<?php
/**
 * Lookup endpoint for the condition pickers.
 *
 * @package WeeBuilderPro
 */

class LookupTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down(): void {
		global $wp_rest_server;
		$wp_rest_server = null;
		parent::tear_down();
	}

	private function get( array $params ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/wee-builder-pro/v1/lookup' );
		foreach ( $params as $k => $v ) {
			$request->set_param( $k, $v );
		}

		return rest_do_request( $request );
	}

	public function test_requires_theme_options_capability(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertSame( 403, $this->get( array( 'kind' => 'post' ) )->get_status() );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->get( array( 'kind' => 'post' ) )->get_status() );
	}

	public function test_rejects_unknown_kind(): void {
		$this->assertSame( 400, $this->get( array( 'kind' => 'meta' ) )->get_status() );
	}

	public function test_post_search_and_label(): void {
		$id = self::factory()->post->create( array( 'post_title' => 'Zebra crossing guide' ) );
		self::factory()->post->create( array( 'post_title' => 'Other' ) );

		$found = $this->get( array( 'kind' => 'post', 'q' => 'Zebra' ) )->get_data();
		$this->assertCount( 1, $found );
		$this->assertSame( (string) $id, $found[0]['value'] );

		$label = $this->get( array( 'kind' => 'post', 'value' => (string) $id ) )->get_data();
		$this->assertSame( 'Zebra crossing guide', $label[0]['label'] );

		$this->assertSame( array(), $this->get( array( 'kind' => 'post', 'value' => 'abc' ) )->get_data() );
	}

	public function test_term_search_uses_taxonomy_colon_id(): void {
		$cat = self::factory()->category->create( array( 'name' => 'Quokkas' ) );

		$found = $this->get( array( 'kind' => 'term', 'q' => 'Quok' ) )->get_data();
		$this->assertSame( 'category:' . $cat, $found[0]['value'] );

		$label = $this->get( array( 'kind' => 'term', 'value' => 'category:' . $cat ) )->get_data();
		$this->assertSame( 'Quokkas', $label[0]['label'] );

		$this->assertSame( array(), $this->get( array( 'kind' => 'term', 'value' => 'bad value' ) )->get_data() );
	}

	public function test_user_search_never_returns_emails(): void {
		$uid = self::factory()->user->create( array( 'display_name' => 'Nikola Tesla', 'user_email' => 'secret@example.org' ) );

		$found = $this->get( array( 'kind' => 'user', 'q' => 'Nikola' ) )->get_data();
		$this->assertSame( (string) $uid, $found[0]['value'] );
		$this->assertStringNotContainsString( 'secret@example.org', wp_json_encode( $found ) );

		$this->assertSame( 'Nikola Tesla', $this->get( array( 'kind' => 'user', 'value' => (string) $uid ) )->get_data()[0]['label'] );
	}
}
