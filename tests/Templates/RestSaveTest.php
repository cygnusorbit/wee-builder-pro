<?php
/**
 * A theme template can be saved through the Core document REST route.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Templates\PostType;

class RestSaveTest extends WP_UnitTestCase {

	public function test_admin_can_save_a_template_design(): void {
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$id = PostType::create( 'T', 'header' );

		$request = new WP_REST_Request( 'POST', '/wee-builder/v1/document/' . $id );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( array( 'tree' => array( 'version' => 1, 'root' => array() ) ) ) );

		$this->assertSame( 200, rest_get_server()->dispatch( $request )->get_status() );
		$wp_rest_server = null;
	}

	public function test_an_editor_cannot_save_a_template_design(): void {
		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init', $wp_rest_server );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id = PostType::create( 'T', 'header' );

		$request = new WP_REST_Request( 'POST', '/wee-builder/v1/document/' . $id );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( array( 'tree' => array( 'version' => 1, 'root' => array() ) ) ) );

		$this->assertContains( rest_get_server()->dispatch( $request )->get_status(), array( 401, 403 ) );
		$wp_rest_server = null;
	}
}
