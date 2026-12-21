<?php
/**
 * Templates that apply to the same pages must not be left to id order.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Templates\Conflicts;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

class ConflictsTest extends WP_UnitTestCase {

	public function set_up(): void {
		parent::set_up();
		Resolver::flush();
	}

	private function template( string $type, array $rules, int $priority = 10 ): int {
		$id = PostType::create( 'T', $type );
		$this->assertIsInt( $id );
		PostType::save_settings( $id, $type, $priority, $rules );
		wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		Resolver::flush();

		return $id;
	}

	public function test_signature_ignores_order_and_treats_no_rules_as_everywhere(): void {
		$a = array( array( 'mode' => 'include', 'type' => 'archive', 'value' => '' ), array( 'mode' => 'include', 'type' => 'blog', 'value' => '' ) );

		$this->assertSame( Conflicts::signature( $a ), Conflicts::signature( array_reverse( $a ) ) );
		$this->assertSame( Conflicts::signature( array() ), Conflicts::signature( array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) ) ) );
		$this->assertNotSame( Conflicts::signature( $a ), Conflicts::signature( array( $a[0] ) ) );
	}

	public function test_twins_are_same_type_and_same_rules_only(): void {
		$all    = array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) );
		$first  = $this->template( 'header', $all );
		$other  = $this->template( 'footer', $all );
		$narrow = $this->template( 'header', array( array( 'mode' => 'include', 'type' => 'search', 'value' => '' ) ) );
		$new    = $this->template( 'header', $all );

		$this->assertSame( array( $first ), array_keys( Conflicts::twins( 'header', $all, $new ) ) );
		$this->assertNotContains( $other, array_keys( Conflicts::twins( 'header', $all, $new ) ) );
		$this->assertNotContains( $narrow, array_keys( Conflicts::twins( 'header', $all, $new ) ) );
	}

	public function test_newest_template_takes_priority_over_its_twin(): void {
		$all   = array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) );
		$older = $this->template( 'header', $all );
		$newer = $this->template( 'header', $all );

		$this->assertSame( array( $older ), Conflicts::take_over( $newer ) );
		$this->assertSame( 9, PostType::priority_of( $newer ) );
		$this->assertSame( 10, PostType::priority_of( $older ), 'the other template is not changed' );
		$this->assertSame( $newer, Resolver::pick( 'header', array() ) );
	}

	public function test_a_template_without_twins_keeps_its_priority(): void {
		$id = $this->template( 'header', array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) ) );

		$this->assertSame( array(), Conflicts::take_over( $id ) );
		$this->assertSame( 10, PostType::priority_of( $id ) );
	}

	public function test_a_twin_that_already_wins_is_not_beaten_below_zero(): void {
		$all   = array( array( 'mode' => 'include', 'type' => 'all', 'value' => '' ) );
		$older = $this->template( 'header', $all, 0 );
		$newer = $this->template( 'header', $all, 10 );

		$this->assertSame( array( $older ), Conflicts::take_over( $newer ) );
		$this->assertSame( 0, PostType::priority_of( $newer ), 'priority cannot go below 0, so the tie is reported instead' );
	}

	public function test_a_kit_with_two_headers_for_everywhere_keeps_the_second_as_a_draft(): void {
		PostType::register();
		$r = Importer::import( 'wee-blocks', false );

		$this->assertIsArray( $r );
		$this->assertSame( 4, $r['templates'] );
		$this->assertCount( 2, $r['conflicts'], 'one alternative header and one alternative footer' );

		$rec     = Importer::record( 'wee-blocks' );
		$headers = array_values( array_filter( $rec['templates'], static fn( $id ) => 'header' === PostType::type_of( (int) $id ) ) );

		$this->assertSame( 'publish', get_post_status( $headers[0] ) );
		$this->assertSame( 'draft', get_post_status( $headers[1] ) );
		$this->assertSame( $headers[0], Resolver::pick( 'header', array() ) );
	}
}
