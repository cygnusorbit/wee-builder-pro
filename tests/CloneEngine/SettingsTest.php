<?php
/**
 * Clone Engine settings: defaults, locks, cleaning, restore, abilities.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Abilities;
use WeeBuilderPro\CloneEngine\Settings;

class CloneSettingsTest extends WP_UnitTestCase {

	public function test_defaults_are_safe(): void {
		$d = Settings::defaults();

		$this->assertFalse( $d['enabled'] );
		$this->assertSame( '1440,768,390', $d['breakpoints'] );
		$this->assertSame( 99, $d['visual_threshold'] );
	}

	public function test_locked_fields_cannot_be_changed(): void {
		$clean = Settings::sanitize( array( 'build_drafts' => false, 'theme_first' => false, 'owner_signoff' => false ) );

		$this->assertTrue( $clean['build_drafts'] );
		$this->assertTrue( $clean['theme_first'] );
		$this->assertTrue( $clean['owner_signoff'] );
	}

	public function test_numbers_are_clamped_and_unknown_keys_dropped(): void {
		$clean = Settings::sanitize( array( 'visual_threshold' => 50, 'tol_px' => 99, 'bogus' => 1, 'dummy_text' => 'nope' ) );

		$this->assertSame( 90, $clean['visual_threshold'] );
		$this->assertSame( 10, $clean['tol_px'] );
		$this->assertSame( 'lorem', $clean['dummy_text'] );
		$this->assertArrayNotHasKey( 'bogus', $clean );
	}

	public function test_breakpoints_are_cleaned(): void {
		$this->assertSame( '1440,768,390', Settings::clean_breakpoints( 'abc' ) );
		$this->assertSame( '1920,1024,375', Settings::clean_breakpoints( '375, 1920, 1024, 99999' ) );
	}

	public function test_update_needs_confirm_live_and_dry_run_saves_nothing(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$dry = Abilities::update_settings( array( 'settings' => array( 'enabled' => true ), 'dry_run' => true ) );
		$this->assertTrue( $dry['dry_run'] );
		$this->assertFalse( Settings::get()['enabled'] );

		$this->assertWPError( Abilities::update_settings( array( 'settings' => array( 'enabled' => true ) ) ) );

		$done = Abilities::update_settings( array( 'settings' => array( 'enabled' => true, 'theme_first' => false ), 'confirm_live' => true ) );
		$this->assertTrue( Settings::get()['enabled'] );
		$this->assertContains( 'enabled', $done['changed'] );
		$this->assertNotEmpty( $done['warnings'] );
	}

	public function test_restore_brings_back_the_previous_settings(): void {
		Settings::save( Settings::sanitize( array( 'max_pages' => 20 ) ) );
		Settings::save( Settings::sanitize( array( 'max_pages' => 30 ) ) );

		$this->assertSame( 30, Settings::get()['max_pages'] );
		$this->assertTrue( Settings::restore() );
		$this->assertSame( 20, Settings::get()['max_pages'] );
	}
}
