<?php
/**
 * Popup display conditions.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Elements\Extended\Popup;

class PopupConditionsTest extends WP_UnitTestCase {

	private function html( array $content = array() ): string {
		return ( new Popup() )->render( array( 'id' => 'n_00000001', 'type' => 'popup', 'content' => $content ), '' );
	}

	public function test_defaults_show_everywhere(): void {
		$html = $this->html();

		$this->assertStringContainsString( 'data-wee-popup', $html );
		$this->assertStringContainsString( 'data-devices="desktop,tablet,mobile"', $html );
		$this->assertStringContainsString( 'data-visitor="all"', $html );
		$this->assertStringNotContainsString( 'data-urlmatch', $html );
	}

	public function test_audience_guests_and_members(): void {
		wp_set_current_user( 0 );
		$this->assertNotSame( '', $this->html( array( 'audience' => 'guests' ) ) );
		$this->assertSame( '', $this->html( array( 'audience' => 'members' ) ) );

		wp_set_current_user( self::factory()->user->create() );
		$this->assertSame( '', $this->html( array( 'audience' => 'guests' ) ) );
		$this->assertNotSame( '', $this->html( array( 'audience' => 'members' ) ) );
	}

	public function test_devices_visitor_and_url_become_data_attributes(): void {
		$html = $this->html( array( 'dev_tablet' => false, 'visitor' => 'new', 'urlmatch' => '/pricing' ) );

		$this->assertStringContainsString( 'data-devices="desktop,mobile"', $html );
		$this->assertStringContainsString( 'data-visitor="new"', $html );
		$this->assertStringContainsString( 'data-urlmatch="/pricing"', $html );
		$this->assertStringContainsString( 'data-visitor="all"', $this->html( array( 'visitor' => 'evil' ) ) );
	}

	public function test_date_range_uses_site_time(): void {
		$yesterday = gmdate( 'Y-m-d', time() - 2 * DAY_IN_SECONDS );
		$tomorrow  = gmdate( 'Y-m-d', time() + 2 * DAY_IN_SECONDS );

		$this->assertNotSame( '', $this->html( array( 'from' => $yesterday, 'until' => $tomorrow ) ) );
		$this->assertSame( '', $this->html( array( 'from' => $tomorrow ) ), 'not yet' );
		$this->assertSame( '', $this->html( array( 'until' => $yesterday ) ), 'already over' );
		$this->assertNotSame( '', $this->html( array( 'from' => 'junk', 'until' => '2020-13' ) ), 'bad dates are ignored' );
	}
}
