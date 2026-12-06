<?php
/**
 * Rule sanitizing.
 *
 * @package WeeBuilderPro
 */

use WeeBuilderPro\Conditions\Rules;

class RulesTest extends WP_UnitTestCase {

	public function test_valid_rules_are_kept_and_cleaned(): void {
		$out = Rules::sanitize(
			array(
				array( 'mode' => 'exclude', 'type' => 'post_type', 'value' => ' Page ' ),
				array( 'mode' => 'weird', 'type' => 'all', 'value' => 'ignored' ),
				array( 'type' => 'post', 'value' => '12' ),
				array( 'type' => 'term', 'value' => 'category:3' ),
				array( 'type' => 'role', 'value' => 'Editor' ),
			)
		);

		$this->assertSame(
			array(
				array( 'mode' => 'exclude', 'type' => 'post_type', 'value' => 'page' ),
				array( 'mode' => 'include', 'type' => 'all', 'value' => '' ),
				array( 'mode' => 'include', 'type' => 'post', 'value' => '12' ),
				array( 'mode' => 'include', 'type' => 'term', 'value' => 'category:3' ),
				array( 'mode' => 'include', 'type' => 'role', 'value' => 'editor' ),
			),
			$out
		);
	}

	public function test_bad_rules_are_dropped(): void {
		$out = Rules::sanitize(
			array(
				'not a rule',
				array( 'type' => 'nope' ),
				array( 'type' => 'post_type', 'value' => 'no_such_type' ),
				array( 'type' => 'post', 'value' => 'abc' ),
				array( 'type' => 'post', 'value' => '0' ),
				array( 'type' => 'term', 'value' => 'bad term:1' ),
				array( 'type' => 'term', 'value' => 'category:x' ),
				array( 'type' => array( 'all' ) ),
				array( 'type' => 'role', 'value' => '' ),
			)
		);

		$this->assertSame( array(), $out );
		$this->assertSame( array(), Rules::sanitize( 'x' ) );
		$this->assertSame( array(), Rules::sanitize( null ) );
	}

	public function test_the_number_of_rules_is_limited(): void {
		$many = array_fill( 0, 50, array( 'type' => 'all' ) );

		$this->assertCount( Rules::MAX_RULES, Rules::sanitize( $many ) );
	}
}
