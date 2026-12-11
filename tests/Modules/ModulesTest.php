<?php
/**
 * BuddyPress, EDD and myCRED modules: guards and the generic condition hooks.
 *
 * @package WeeBuilderPro
 */

use WeeBuilder\Elements\Registry;
use WeeBuilderPro\Bp\Module as Bp;
use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;
use WeeBuilderPro\Conditions\Rules;
use WeeBuilderPro\Edd\Module as Edd;
use WeeBuilderPro\Mycred\Module as Mycred;

class ModulesTest extends WP_UnitTestCase {

	public function tear_down(): void {
		remove_all_filters( 'wee_builder_pro_condition_types' );
		remove_all_filters( 'wee_builder_pro_condition_context' );
		parent::tear_down();
	}

	public function test_a_module_rule_type_matches_its_context_flag(): void {
		add_filter(
			'wee_builder_pro_condition_types',
			static function ( $types ) {
				$types['x_flag'] = array( 'label' => 'X', 'value' => 'none', 'weight' => 5 );

				return $types;
			}
		);
		add_filter(
			'wee_builder_pro_condition_context',
			static function ( $ctx ) {
				$ctx['x_flag'] = true;

				return $ctx;
			}
		);

		$this->assertArrayHasKey( 'x_flag', Rules::types() );
		$this->assertNotEmpty( Rules::sanitize( array( array( 'mode' => 'include', 'type' => 'x_flag' ) ) ) );
		$this->assertTrue( Evaluator::rule_matches( array( 'type' => 'x_flag', 'value' => '' ), Context::current() ) );
		$this->assertFalse( Evaluator::rule_matches( array( 'type' => 'x_flag', 'value' => '' ), Context::blank() ) );
	}

	public function test_unknown_type_never_matches(): void {
		$this->assertFalse( Evaluator::rule_matches( array( 'type' => 'nope', 'value' => '' ), array( 'nope' => true ) ) );
	}

	public function test_inactive_modules_add_nothing(): void {
		foreach ( array( Bp::class => 'bp_page', Edd::class => 'edd_checkout' ) as $class => $rule ) {
			if ( $class::active() ) {
				continue;
			}

			$this->assertArrayNotHasKey( $rule, Rules::types() );
			$this->assertSame( array( 'a' => 1 ), $class::tags( array( 'a' => 1 ) ) );
			$this->assertSame( array( 'a' => 1 ), $class::context( array( 'a' => 1 ) ) );
		}

		if ( ! Mycred::active() ) {
			$this->assertSame( array( 'a' => 1 ), Mycred::tags( array( 'a' => 1 ) ) );
		}

		if ( ! Bp::active() ) {
			$this->assertNull( Registry::instance()->get( 'bp-members' ) );
		}

		if ( ! Edd::active() ) {
			$this->assertNull( Registry::instance()->get( 'edd-downloads' ) );
		}

		if ( ! Mycred::active() ) {
			$this->assertNull( Registry::instance()->get( 'mycred-balance' ) );
		}
	}

	public function test_registered_when_active(): void {
		$map = array(
			array( Bp::class, array( 'bp-members', 'bp-groups', 'bp-profile-header', 'bp-activity', 'bp-notifications' ), 'community' ),
			array( Edd::class, array( 'edd-price', 'edd-buy', 'edd-downloads', 'edd-checkout', 'edd-account', 'edd-cart' ), 'shop' ),
			array( Mycred::class, array( 'mycred-balance', 'mycred-leaderboard', 'mycred-badges', 'mycred-ranks', 'mycred-history', 'mycred-buy' ), 'community' ),
		);
		$ran = false;

		foreach ( $map as [ $class, $types, $category ] ) {
			if ( ! $class::active() ) {
				continue;
			}

			$ran = true;

			foreach ( $types as $type ) {
				$el = Registry::instance()->get( $type );
				$this->assertNotNull( $el, $type );
				$this->assertSame( $category, $el->category(), $type );
			}
		}

		if ( ! $ran ) {
			$this->markTestSkipped( 'None of the plugins is installed.' );
		}
	}

	public function test_legacy_domain_shim_is_safe_without_buddypress(): void {
		if ( Bp::active() ) {
			$this->markTestSkipped( 'BuddyPress is active.' );
		}

		Bp::legacy_domain();
		$this->assertSame( 'https://example.org/logout', Bp::legacy_domain_filter( 'https://example.org/logout' ) );
	}
}
