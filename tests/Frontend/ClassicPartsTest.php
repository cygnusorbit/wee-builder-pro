<?php
/**
 * Header and footer templates for classic (non-block) themes.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilderPro\Frontend\ClassicParts;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

class ClassicPartsTest extends WP_UnitTestCase {

	private $saved_filters = array();

	public function set_up(): void {
		parent::set_up();
		global $wp_filter;
		foreach ( array( 'wp_head', 'wp_footer' ) as $hook ) {
			$this->saved_filters[ $hook ] = isset( $wp_filter[ $hook ] ) ? clone $wp_filter[ $hook ] : null;
		}
		$GLOBALS['wp_styles'] = null;
		Frontend::reset();
		Resolver::flush();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		add_filter( 'wee_builder_pro_classic_mode', '__return_true' );
	}

	public function tear_down(): void {
		global $wp_filter;
		foreach ( $this->saved_filters as $hook => $saved ) {
			if ( null === $saved ) {
				unset( $wp_filter[ $hook ] );
			} else {
				$wp_filter[ $hook ] = $saved;
			}
		}
		remove_filter( 'wee_builder_pro_classic_mode', '__return_true' );
		Frontend::reset();
		Resolver::flush();
		parent::tear_down();
	}

	private function built( string $type, string $text ): int {
		$id = PostType::create( 'T', $type );
		PostType::save_settings( $id, $type, 10, array( array( 'type' => 'all' ) ) );
		$tree = array(
			'version' => 1,
			'root'    => array(
				array(
					'id'       => 'n_eeee0001',
					'type'     => 'container',
					'content'  => array(),
					'children' => array(
						array(
							'id'       => 'n_eeee0002',
							'type'     => 'column',
							'content'  => array( 'width' => '1_1' ),
							'children' => array( array( 'id' => 'n_eeee0003', 'type' => 'heading', 'content' => array( 'text' => $text, 'level' => '2' ) ) ),
						),
					),
				),
			),
		);
		Document::save( $id, $tree );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		Resolver::flush();

		return $id;
	}

	public function test_applies_follows_the_filter(): void {
		$this->go_to( home_url( '/' ) );
		$this->assertTrue( ClassicParts::applies() );

		remove_filter( 'wee_builder_pro_classic_mode', '__return_true' );
		add_filter( 'wee_builder_pro_classic_mode', '__return_false' );
		$this->assertFalse( ClassicParts::applies() );
		remove_filter( 'wee_builder_pro_classic_mode', '__return_false' );
	}

	public function test_nothing_printed_without_a_template(): void {
		$this->go_to( home_url( '/' ) );

		ob_start();
		ClassicParts::header();
		ClassicParts::footer();
		$out = ob_get_clean();

		$this->assertSame( '', $out );
	}

	public function test_header_prints_document_start_and_the_design(): void {
		// A block theme has no header.php, so WordPress falls back to its compat file (and says so).
		if ( '' === locate_template( 'header.php' ) ) {
			$this->setExpectedDeprecated( 'Theme without header.php' );
		}

		$this->built( 'header', 'Classic header' );
		$this->go_to( home_url( '/' ) );

		ob_start();
		ClassicParts::header();
		$out = ob_get_clean();

		$this->assertStringContainsString( '<!DOCTYPE html>', $out );
		$this->assertStringContainsString( 'wee-theme-header', $out );
		$this->assertStringContainsString( 'Classic header', $out );
		$this->assertFalse( has_action( 'wp_head' ), 'the theme header must not print wp_head again' );
	}

	public function test_footer_prints_the_design_and_closes_the_document(): void {
		if ( '' === locate_template( 'footer.php' ) ) {
			$this->setExpectedDeprecated( 'Theme without footer.php' );
		}

		// Fires with any theme: the footer prints the block skip link.
		$this->setExpectedDeprecated( 'the_block_template_skip_link' );
		$this->built( 'footer', 'Classic footer' );
		$this->go_to( home_url( '/' ) );

		ob_start();
		ClassicParts::footer();
		$out = ob_get_clean();

		$this->assertStringContainsString( 'wee-theme-footer', $out );
		$this->assertStringContainsString( 'Classic footer', $out );
		$this->assertStringEndsWith( "</body>\n</html>", trim( $out ) );
	}

	public function test_veto_filter_keeps_the_theme_part(): void {
		$this->built( 'footer', 'Never' );
		$this->go_to( home_url( '/' ) );
		add_filter( 'wee_builder_pro_replace_part', '__return_false' );

		ob_start();
		ClassicParts::footer();
		$out = ob_get_clean();
		remove_filter( 'wee_builder_pro_replace_part', '__return_false' );

		$this->assertSame( '', $out );
	}
}
