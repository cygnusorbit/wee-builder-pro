<?php
/**
 * Two templates of one type that apply to exactly the same pages are a conflict: the
 * Resolver would break the tie by newest id, so a kit import could silently hide (or lose
 * to) another template. This finds such twins and lets the newest take a clear priority.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Templates;

defined( 'ABSPATH' ) || exit;

final class Conflicts {

	/**
	 * A comparable form of a rule set: order does not matter, and no rules means "everywhere".
	 *
	 * @param array<int,array<string,string>> $rules Clean rules.
	 */
	public static function signature( array $rules ): string {
		$parts = array();

		foreach ( $rules as $rule ) {
			$parts[] = ( $rule['mode'] ?? 'include' ) . ':' . ( $rule['type'] ?? '' ) . ':' . ( $rule['value'] ?? '' );
		}

		if ( array() === $parts ) {
			$parts[] = 'include:all:';
		}

		sort( $parts );

		return implode( '|', $parts );
	}

	/**
	 * Other active templates of the type that apply to the same pages as this rule set.
	 *
	 * @param string                          $type       Type slug.
	 * @param array<int,array<string,string>> $rules      Clean rules.
	 * @param int                             $except_id  Template to leave out.
	 * @return array<int,int> Template id => priority.
	 */
	public static function twins( string $type, array $rules, int $except_id ): array {
		$sig = self::signature( $rules );
		$out = array();

		foreach ( Resolver::active( $type ) as $item ) {
			if ( $item['id'] !== $except_id && self::signature( $item['rules'] ) === $sig ) {
				$out[ $item['id'] ] = $item['priority'];
			}
		}

		return $out;
	}

	/**
	 * Make a template win over its twins by priority, so the outcome never depends on id order.
	 * Other templates are not touched. When a twin already has priority 0 the tie cannot be broken.
	 *
	 * @param int $id Template id (published).
	 * @return array<int,int> Ids of the twins that were passed or that still tie.
	 */
	public static function take_over( int $id ): array {
		Resolver::flush();

		$type  = PostType::type_of( $id );
		$twins = self::twins( $type, PostType::rules_of( $id ), $id );

		if ( array() === $twins ) {
			return array();
		}

		$mine = PostType::priority_of( $id );
		$best = min( $twins );

		if ( $mine >= $best ) {
			update_post_meta( $id, PostType::META_PRIORITY, max( 0, $best - 1 ) );
			Resolver::flush();
		}

		return array_keys( $twins );
	}
}
