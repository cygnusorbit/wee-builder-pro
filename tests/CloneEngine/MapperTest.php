<?php
/**
 * Clone mapper.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\CloneEngine\Manifest;
use WeeBuilderPro\CloneEngine\Mapper;

class CloneMapperTest extends WP_UnitTestCase {

	private function units(): array {
		return Manifest::from_spec( array( 'pages' => array( array( 'name' => 'Home', 'children' => array(
			array( 'name' => 'Top', 'type' => 'header', 'children' => array( array( 'name' => 'Nav', 'type' => 'nav' ) ) ),
			array( 'name' => 'Hero', 'type' => 'section', 'children' => array( array( 'name' => 'T', 'type' => 'heading' ), array( 'name' => 'Q', 'type' => 'testimonials' ), array( 'name' => 'Z', 'type' => 'hologram-viewer' ), array( 'name' => 'C', 'type' => 'breadcrumb' ) ) ),
		) ) ) ) );
	}

	private function catalog(): array {
		return array( 'container' => 'Container', 'heading' => 'Heading', 'button' => 'Button', 'nav-menu' => 'Nav menu', 'testimonial' => 'Testimonial', 'text' => 'Text', 'link-list' => 'Link list' );
	}

	public function test_units_map_in_the_documented_order(): void {
		$r   = Mapper::map( $this->units(), $this->catalog(), array(), 80, true );
		$by  = array_column( $r['report'], null, 'unit' );

		$this->assertSame( 'page', $by['u1']['outcome'] );
		$this->assertSame( 'theme', $by['u2']['outcome'] );   // header is a theme template.
		$this->assertSame( 'alias', $by['u3']['outcome'] );   // nav -> nav-menu.
		$this->assertSame( 'alias', $by['u4']['outcome'] );   // section -> container.
		$this->assertSame( 'catalog', $by['u5']['outcome'] ); // heading.
		$this->assertSame( 'fuzzy', $by['u6']['outcome'] );   // testimonials ~ testimonial.
		$this->assertSame( 'gap', $by['u7']['outcome'] );
		$this->assertSame( 'theme', $by['u8']['outcome'] );   // breadcrumb stays a theme option.
	}

	public function test_gaps_are_written_once_and_fixed_rows_become_hints(): void {
		$r = Mapper::map( $this->units(), $this->catalog(), array( array( 'gap' => 'hologram-viewer element added', 'status' => 'fixed', 'patch' => '777' ) ), 80, true );

		$this->assertCount( 1, $r['new_gaps'] );
		$this->assertSame( 'gap', $r['units'][6]['status'] );
		$this->assertStringContainsString( '777', array_column( $r['report'], null, 'unit' )['u7']['hint'] );

		$again = Mapper::map( $r['units'], $this->catalog(), $r['new_gaps'], 80, true );
		$this->assertSame( array(), $again['report'], 'only queued units are mapped' );
	}

	public function test_blocking_can_be_off_but_only_through_settings(): void {
		$r = Mapper::map( $this->units(), $this->catalog() + array( 'breadcrumb' => 'Breadcrumb' ), array(), 80, false );

		$this->assertSame( 'catalog', array_column( $r['report'], null, 'unit' )['u8']['outcome'] );
	}

	public function test_a_high_score_threshold_turns_fuzzy_into_a_gap(): void {
		$r = Mapper::map( $this->units(), $this->catalog(), array(), 100, true );

		$this->assertSame( 'gap', array_column( $r['report'], null, 'unit' )['u6']['outcome'] );
	}

	public function test_theme_via_counts_as_native_in_coverage(): void {
		$u = Manifest::from_spec( array( 'pages' => array( array( 'children' => array( array( 'type' => 'header', 'children' => array( array( 'type' => 'nav' ) ) ) ) ) ) ) );
		$u = Manifest::set_status( $u, 'u3', 'mapped', 'theme' );

		$this->assertIsArray( $u );
		$this->assertSame( 1, Manifest::coverage( $u )[0]['native'] );
	}
}
