<?php
/**
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Abilities\ThemeAbilities;

final class ProThemeAbilitiesTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function test_create_is_inactive_and_has_default_conditions(): void {
		$out = ThemeAbilities::create_template( array( 'type' => 'header', 'title' => 'H' ) );
		$this->assertFalse( $out['active'] );
		$this->assertSame( 'header', $out['type'] );
	}

	public function test_unknown_type_is_an_error(): void {
		$this->assertWPError( ThemeAbilities::create_template( array( 'type' => 'nope' ) ) );
	}

	public function test_activation_needs_confirmation(): void {
		$out = ThemeAbilities::create_template( array( 'type' => 'footer' ) );
		$this->assertWPError( ThemeAbilities::set_active( array( 'id' => $out['id'], 'active' => true ) ) );
		$on = ThemeAbilities::set_active( array( 'id' => $out['id'], 'active' => true, 'confirm_live' => true ) );
		$this->assertTrue( $on['active'] );
		$this->assertWPError( ThemeAbilities::update_template( array( 'id' => $out['id'], 'priority' => 5 ) ) );
	}

	public function test_bad_conditions_warn(): void {
		$out = ThemeAbilities::create_template( array( 'type' => 'header', 'conditions' => array( array( 'type' => 'nope' ) ), 'dry_run' => true ) );
		$this->assertNotEmpty( $out['warnings'] );
	}

	public function test_editor_cannot_manage(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$this->assertFalse( ThemeAbilities::can_manage() );
	}
}
