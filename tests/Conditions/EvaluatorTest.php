<?php
/**
 * Display conditions: rule matching, include/exclude, specificity.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;

class EvaluatorTest extends WP_UnitTestCase {

	private static function ctx( array $over = array() ): array {
		return array_merge( Context::blank(), $over );
	}

	private static function rule( string $type, string $value = '', string $mode = 'include' ): array {
		return array( 'mode' => $mode, 'type' => $type, 'value' => $value );
	}

	public function test_entire_site_matches_everything(): void {
		$this->assertTrue( Evaluator::matches( array( self::rule( 'all' ) ), self::ctx() ) );
		$this->assertTrue( Evaluator::matches( array( self::rule( 'all' ) ), self::ctx( array( 'not_found' => true ) ) ) );
	}

	public function test_no_rules_or_only_excludes_never_match(): void {
		$this->assertFalse( Evaluator::matches( array(), self::ctx() ) );
		$this->assertFalse( Evaluator::matches( array( self::rule( 'all', '', 'exclude' ) ), self::ctx() ) );
	}

	public function test_exclude_vetoes_an_include(): void {
		$rules = array( self::rule( 'all' ), self::rule( 'post_type', 'page', 'exclude' ) );

		$this->assertTrue( Evaluator::matches( $rules, self::ctx( array( 'singular' => true, 'post_type' => 'post' ) ) ) );
		$this->assertFalse( Evaluator::matches( $rules, self::ctx( array( 'singular' => true, 'post_type' => 'page' ) ) ) );
	}

	public function test_includes_are_or(): void {
		$rules = array( self::rule( 'front_page' ), self::rule( 'search' ) );

		$this->assertTrue( Evaluator::matches( $rules, self::ctx( array( 'search' => true ) ) ) );
		$this->assertTrue( Evaluator::matches( $rules, self::ctx( array( 'front_page' => true ) ) ) );
		$this->assertFalse( Evaluator::matches( $rules, self::ctx( array( 'singular' => true ) ) ) );
	}

	public function test_each_rule_type(): void {
		$single = self::ctx( array( 'singular' => true, 'post_type' => 'book', 'post_id' => 42, 'terms' => array( 'genre:7' ) ) );

		$this->assertTrue( Evaluator::rule_matches( self::rule( 'post_type', 'book' ), $single ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'post_type', 'page' ), $single ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'post', '42' ), $single ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'post', '43' ), $single ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'term', 'genre:7' ), $single ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'term', 'genre:8' ), $single ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'archive' ), $single ) );

		$archive = self::ctx( array( 'archive' => true, 'post_type' => 'book', 'terms' => array( 'genre:7' ) ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'archive' ), $archive ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'post_type', 'book' ), $archive ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'term', 'genre:7' ), $archive ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'post', '42' ), $archive ) );

		$this->assertTrue( Evaluator::rule_matches( self::rule( 'not_found' ), self::ctx( array( 'not_found' => true ) ) ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'author' ), self::ctx( array( 'author' => true ) ) ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'blog' ), self::ctx( array( 'blog' => true ) ) ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'unknown' ), $single ) );
	}

	public function test_user_rules(): void {
		$in  = self::ctx( array( 'logged_in' => true, 'roles' => array( 'editor' ) ) );
		$out = self::ctx();

		$this->assertTrue( Evaluator::rule_matches( self::rule( 'logged_in' ), $in ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'logged_in' ), $out ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'logged_out' ), $out ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'logged_out' ), $in ) );
		$this->assertTrue( Evaluator::rule_matches( self::rule( 'role', 'editor' ), $in ) );
		$this->assertFalse( Evaluator::rule_matches( self::rule( 'role', 'administrator' ), $in ) );
	}

	public function test_specificity_is_the_best_matching_include(): void {
		$ctx   = self::ctx( array( 'singular' => true, 'post_type' => 'page', 'post_id' => 5 ) );
		$rules = array( self::rule( 'all' ), self::rule( 'post_type', 'page' ), self::rule( 'post', '5' ), self::rule( 'post', '6' ) );

		$this->assertSame( 9, Evaluator::specificity( $rules, $ctx ) );
		$this->assertSame( 1, Evaluator::specificity( array( self::rule( 'all' ), self::rule( 'post', '9' ) ), $ctx ) );
		$this->assertSame( 0, Evaluator::specificity( array( self::rule( 'search' ) ), $ctx ) );
	}

	public function test_specific_author_rule(): void {
		$rules = array( self::rule( 'author_id', '5' ) );

		$this->assertTrue( Evaluator::matches( $rules, self::ctx( array( 'author_id' => 5 ) ) ) );
		$this->assertFalse( Evaluator::matches( $rules, self::ctx( array( 'author_id' => 6 ) ) ) );
		$this->assertFalse( Evaluator::matches( $rules, self::ctx() ) );
	}

	public function test_author_id_comes_from_the_post_and_author_archive(): void {
		$uid  = self::factory()->user->create();
		$post = self::factory()->post->create( array( 'post_author' => $uid ) );

		$this->go_to( get_permalink( $post ) );
		$this->assertSame( $uid, Context::current()['author_id'] );

		$this->go_to( get_author_posts_url( $uid ) );
		$this->assertSame( $uid, Context::current()['author_id'] );
	}
}
