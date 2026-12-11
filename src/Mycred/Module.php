<?php
/**
 * myCRED module: loads only when myCRED is active.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Mycred;

use WeeBuilderPro\Elements\Mycred as E;

defined( 'ABSPATH' ) || exit;

final class Module {

	private static bool $hooked = false;

	public static function active(): bool {
		return (bool) apply_filters( 'wee_builder_pro_mycred_active', function_exists( 'mycred' ) && function_exists( 'mycred_get_users_balance' ) );
	}

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 28 );
		add_filter( 'wee_builder_pro_dynamic_tags', array( self::class, 'tags' ) );
	}

	/**
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! self::active() || ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array( new E\MycredBalance(), new E\MycredLeaderboard(), new E\MycredBadges(), new E\MycredRanks(), new E\MycredHistory(), new E\MycredBuyPoints() ) as $element ) {
			$registry->register( $element );
		}
	}

	/**
	 * The logged-in member's balance (never another member's).
	 *
	 * @param mixed $tags Tags.
	 * @return mixed
	 */
	public static function tags( mixed $tags ): mixed {
		if ( ! is_array( $tags ) || ! self::active() ) {
			return $tags;
		}

		$tags['mycred_balance'] = array(
			'slug'    => 'mycred_balance',
			'label'   => __( 'My points balance', 'wee-builder-pro' ),
			'group'   => __( 'myCRED', 'wee-builder-pro' ),
			'returns' => 'text',
			'args'    => array(),
			'resolve' => static function ( array $a, $p ): ?string {
				$user = (int) get_current_user_id();

				return $user > 0 ? (string) mycred_get_users_balance( $user ) : null;
			},
		);

		return $tags;
	}
}
