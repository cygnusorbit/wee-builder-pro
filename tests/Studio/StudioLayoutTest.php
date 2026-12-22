<?php
/**
 * Studio page markup mirrors the Avada Studio structure.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Studio\Studio;

class StudioLayoutTest extends WP_UnitTestCase {

	public function test_css_defines_the_avada_measured_layout(): void {
		$css = Studio::css();

		$this->assertStringContainsString( '.wee-studio__side{box-sizing:border-box;width:263px', $css );
		$this->assertStringContainsString( 'column-width:270px;column-gap:20px', $css );
		$this->assertStringContainsString( 'border-bottom:3px solid transparent', $css );
		$this->assertStringContainsString( '.wee-studio__item:hover{border-color:', $css );
		$this->assertStringContainsString( 'prefers-reduced-motion', $css );
	}

	public function test_js_filters_by_type_template_and_search(): void {
		$js = Studio::js();

		$this->assertStringContainsString( 'kinds.indexOf(c.dataset.kind)', $js );
		$this->assertStringContainsString( 'c.dataset.kit===kit', $js );
		$this->assertStringContainsString( 'c.dataset.title.indexOf(t)', $js );
	}

	public function test_page_has_tabs_side_list_and_cards(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		ob_start();
		Studio::render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'wee-studio__start', $html );
		$this->assertStringContainsString( 'wee-studio__tabs', $html );
		$this->assertStringNotContainsString( 'type="checkbox"', $html );

		if ( count( Studio::items() ) > 0 ) {
			$this->assertStringContainsString( 'wee-studio__side', $html );
			$this->assertStringContainsString( 'wee-studio__item', $html );
		}
	}
}
