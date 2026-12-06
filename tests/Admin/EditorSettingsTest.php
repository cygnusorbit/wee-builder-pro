<?php
/**
 * Display conditions inside the editor: settings, save and assets.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Admin\DocumentSettings;
use WeeBuilderPro\Admin\ConditionAssets;
use WeeBuilderPro\Admin\EditorSettings;
use WeeBuilderPro\Templates\PostType;

class EditorSettingsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	private function template( string $type ): WP_Post {
		$id = PostType::create( 'T', $type );
		$this->assertIsInt( $id );

		return get_post( $id );
	}

	public function test_conditions_and_priority_fields_for_a_header(): void {
		$post = $this->template( 'header' );
		PostType::save_settings( $post->ID, 'header', 7, array( array( 'mode' => 'include', 'type' => 'search' ) ) );

		$settings = DocumentSettings::for_post( $post );
		$keys     = wp_list_pluck( $settings['fields'], 'key' );

		$this->assertSame( array( 'priority', 'conditions' ), $keys );
		$this->assertSame( 'widget', $settings['fields'][1]['type'] );
		$this->assertSame( EditorSettings::WIDGET, $settings['fields'][1]['widget'] );
		$this->assertSame( 7, $settings['values']->priority );
		$this->assertSame( 'search', $settings['values']->conditions[0]['type'] );
	}

	public function test_loop_item_has_no_conditions(): void {
		$this->assertSame( array(), DocumentSettings::for_post( $this->template( 'loop_item' ) ) );
	}

	public function test_other_post_types_get_nothing(): void {
		$this->assertSame( array(), DocumentSettings::for_post( get_post( self::factory()->post->create() ) ) );
	}

	public function test_save_cleans_rules_and_priority(): void {
		$post = $this->template( 'footer' );

		$saved = DocumentSettings::save(
			$post,
			array(
				'priority'   => 3,
				'conditions' => array(
					array( 'mode' => 'exclude', 'type' => 'post_type', 'value' => 'page' ),
					array( 'mode' => 'include', 'type' => 'post', 'value' => 'abc' ),
					array( 'mode' => 'include', 'type' => 'bogus', 'value' => '' ),
				),
			)
		);

		$this->assertSame( 3, PostType::priority_of( $post->ID ) );
		$this->assertSame( array( array( 'mode' => 'exclude', 'type' => 'post_type', 'value' => 'page' ) ), PostType::rules_of( $post->ID ) );
		$this->assertSame( 3, $saved['values']->priority );
	}

	public function test_save_without_a_field_keeps_the_stored_one(): void {
		$post = $this->template( 'header' );
		PostType::save_settings( $post->ID, 'header', 4, array( array( 'mode' => 'include', 'type' => 'all' ) ) );

		DocumentSettings::save( $post, array( 'priority' => 9 ) );

		$this->assertSame( 9, PostType::priority_of( $post->ID ) );
		$this->assertSame( 'all', PostType::rules_of( $post->ID )[0]['type'] );
	}

	public function test_save_needs_the_capability(): void {
		$post = $this->template( 'header' );
		PostType::save_settings( $post->ID, 'header', 4, array() );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		DocumentSettings::save( $post, array( 'priority' => 99 ) );

		$this->assertSame( 4, PostType::priority_of( $post->ID ) );
	}

	public function test_script_deps_only_for_templates(): void {
		wp_deregister_script( ConditionAssets::PICKER );
		wp_deregister_script( ConditionAssets::CONDITIONS );

		$this->assertSame( array(), EditorSettings::script_deps( array(), get_post( self::factory()->post->create() ) ) );
		$this->assertFalse( wp_script_is( ConditionAssets::CONDITIONS, 'registered' ) );

		$handles = EditorSettings::script_deps( array(), $this->template( 'header' ) );
		$this->assertSame( array( ConditionAssets::CONDITIONS ), $handles );
		$this->assertTrue( wp_script_is( ConditionAssets::CONDITIONS, 'registered' ) );
		$this->assertTrue( wp_script_is( ConditionAssets::PICKER, 'registered' ) );
	}

	public function test_picker_config_is_complete_and_safe(): void {
		$config = ConditionAssets::config();

		$this->assertSame( 'user', array_values( array_filter( $config['types'], fn( $t ) => 'author_id' === $t['type'] ) )[0]['kind'] );
		$this->assertContains( 'administrator', wp_list_pluck( $config['roles'], 'value' ) );
		$this->assertContains( 'page', wp_list_pluck( $config['postTypes'], 'value' ) );
		$this->assertStringContainsString( 'wee-builder-pro/v1', $config['rest'] );
		$this->assertNotSame( '', $config['nonce'] );

		wp_deregister_script( ConditionAssets::PICKER );
		ConditionAssets::register();
		$inline = wp_scripts()->get_data( ConditionAssets::PICKER, 'before' );
		$this->assertStringContainsString( 'window.weeProConditions', implode( '', (array) $inline ) );
	}

	public function test_widget_script_files_exist(): void {
		foreach ( array( 'picker.js', 'conditions.js', 'conditions.css' ) as $file ) {
			$this->assertFileExists( WEE_BUILDER_PRO_PATH . 'assets/' . $file );
		}
		$this->assertStringContainsString( "fieldWidgets[ 'wee-pro-conditions' ]", file_get_contents( WEE_BUILDER_PRO_PATH . 'assets/conditions.js' ) );
	}
}
