<?php
/**
 * Checks display condition rules against a context (Conditions\Context).
 *
 * Include rules are OR'd (at least one must match); one matching exclude
 * rule vetoes the template. A template without include rules never shows.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Conditions;

defined( 'ABSPATH' ) || exit;

final class Evaluator {

	/**
	 * Whether one rule matches.
	 *
	 * @param array{type:string,value:string} $rule Rule.
	 * @param array<string,mixed>             $ctx  Context.
	 */
	public static function rule_matches( array $rule, array $ctx ): bool {
		$value = (string) ( $rule['value'] ?? '' );

		switch ( $rule['type'] ?? '' ) {
			case 'all':
				return true;
			case 'logged_in':
				return true === ( $ctx['logged_in'] ?? false );
			case 'logged_out':
				return true !== ( $ctx['logged_in'] ?? false );
			case 'role':
				return in_array( $value, (array) ( $ctx['roles'] ?? array() ), true );
			case 'archive':
				return true === ( $ctx['archive'] ?? false );
			case 'post_type':
				return '' !== $value && $value === ( $ctx['post_type'] ?? '' ) && ( ( $ctx['singular'] ?? false ) || ( $ctx['archive'] ?? false ) || ( $ctx['blog'] ?? false ) );
			case 'front_page':
				return true === ( $ctx['front_page'] ?? false );
			case 'blog':
				return true === ( $ctx['blog'] ?? false );
			case 'search':
				return true === ( $ctx['search'] ?? false );
			case 'not_found':
				return true === ( $ctx['not_found'] ?? false );
			case 'author':
				return true === ( $ctx['author'] ?? false );
			case 'author_id':
				return (int) $value > 0 && (int) $value === (int) ( $ctx['author_id'] ?? 0 );
			case 'term':
				return in_array( $value, (array) ( $ctx['terms'] ?? array() ), true );
			case 'post':
				return true === ( $ctx['singular'] ?? false ) && (int) $value === (int) ( $ctx['post_id'] ?? 0 );
			case 'demo':
				return '' !== $value && $value === (string) ( $ctx['demo'] ?? '' );
			case 'woo_archive':
			case 'woo_product':
			case 'woo_shop':
			case 'woo_cart':
			case 'woo_checkout':
			case 'woo_account':
			case 'woo_on_sale':
				return true === ( $ctx[ $rule['type'] ] ?? false );
		}

		// Types added by modules: a "none" rule matches when its context flag is true.
		$type  = (string) ( $rule['type'] ?? '' );
		$types = Rules::types();

		return isset( $types[ $type ] ) && 'none' === $types[ $type ]['value'] && true === ( $ctx[ $type ] ?? false );
	}

	/**
	 * Whether a template with these rules shows in this context.
	 *
	 * @param array<int,array<string,string>> $rules Clean rules.
	 * @param array<string,mixed>             $ctx   Context.
	 */
	public static function matches( array $rules, array $ctx ): bool {
		$included = false;

		foreach ( $rules as $rule ) {
			if ( ! self::rule_matches( $rule, $ctx ) ) {
				continue;
			}
			if ( 'exclude' === ( $rule['mode'] ?? 'include' ) ) {
				return false;
			}
			$included = true;
		}

		return $included;
	}

	/**
	 * How specific the matching include rules are (the highest weight), 0 when none.
	 *
	 * @param array<int,array<string,string>> $rules Clean rules.
	 * @param array<string,mixed>             $ctx   Context.
	 */
	public static function specificity( array $rules, array $ctx ): int {
		$types = Rules::types();
		$best  = 0;

		foreach ( $rules as $rule ) {
			if ( 'exclude' !== ( $rule['mode'] ?? 'include' ) && isset( $types[ $rule['type'] ] ) && self::rule_matches( $rule, $ctx ) ) {
				$best = max( $best, $types[ $rule['type'] ]['weight'] );
			}
		}

		return $best;
	}
}
