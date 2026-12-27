<?php
/**
 * Picks the theme template of a type for the current request.
 *
 * Active (published) templates of the type are checked against the context
 * (Conditions\Evaluator). The winner has the lowest priority number, then the
 * most specific matching rule, then the newest id.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Templates;

use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;

defined( 'ABSPATH' ) || exit;

final class Resolver {

	/**
	 * Active templates per type this request: [ id, priority, rules ].
	 *
	 * @var array<string,array<int,array{id:int,priority:int,rules:array<int,array<string,string>>}>>
	 */
	private static array $cache = array();

	/**
	 * Forget the cached lists (after a change, and in tests).
	 */
	public static function flush(): void {
		self::$cache = array();
	}

	/**
	 * Keep the cache honest when a template changes.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'save_post_' . PostType::NAME, array( self::class, 'flush' ) ) ) {
			add_action( 'save_post_' . PostType::NAME, array( self::class, 'flush' ) );
			add_action( 'deleted_post', array( self::class, 'flush' ) );
			add_action( 'trashed_post', array( self::class, 'flush' ) );
		}
	}

	/**
	 * Active templates of a type.
	 *
	 * @param string $type Type slug.
	 * @return array<int,array{id:int,priority:int,rules:array<int,array<string,string>>}>
	 */
	public static function active( string $type ): array {
		if ( ! isset( self::$cache[ $type ] ) ) {
			$ids = get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => 'publish',
					'numberposts'      => 100,
					'fields'           => 'ids',
					'no_found_rows'    => true,
					'suppress_filters' => true,
					'meta_key'         => PostType::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'       => $type, // phpcs:ignore WordPress.DB.SlowDBQuery
				)
			);

			self::$cache[ $type ] = array();

			foreach ( $ids as $id ) {
				self::$cache[ $type ][] = array(
					'id'       => (int) $id,
					'priority' => PostType::priority_of( (int) $id ),
					'rules'    => PostType::rules_of( (int) $id ),
				);
			}
		}

		return self::$cache[ $type ];
	}

	/**
	 * The template chosen for the viewed page in Page Options (Header / Footer tab), 0 when none or not usable.
	 *
	 * @param string                                     $type   header|footer.
	 * @param array<int,array{id:int,priority:int}>      $active Active templates of the type.
	 */
	private static function page_choice( string $type, array $active ): int {
		if ( ! function_exists( 'is_singular' ) || ! is_singular() ) {
			return 0;
		}

		$meta = get_post_meta( (int) get_queried_object_id(), 'weelloow_page_options', true );
		$id   = is_array( $meta ) && isset( $meta[ $type . '_tpl' ] ) ? (int) $meta[ $type . '_tpl' ] : 0;

		if ( $id <= 0 ) {
			return 0;
		}

		foreach ( $active as $item ) {
			if ( (int) $item['id'] === $id ) {
				return $id;
			}
		}

		return 0;
	}

	/**
	 * The template id to use, 0 when none matches.
	 *
	 * @param string                   $type Type slug.
	 * @param array<string,mixed>|null $ctx  Context (the current request when null).
	 */
	public static function pick( string $type, ?array $ctx = null ): int {
		// wee-patch-1387: the template open in the editor is the one its host page shows.
		$editing = null === $ctx && class_exists( '\\WeeBuilder\\Canvas\\PagePreview' ) && method_exists( '\\WeeBuilder\\Canvas\\PagePreview', 'target' ) ? \WeeBuilder\Canvas\PagePreview::target() : 0;

		// wee-patch-1390: the shop page counts as an archive; a page layout being edited fills either.
		$kind = $editing > 0 ? PostType::type_of( $editing ) : '';

		// wee-patch-1397: a card is edited inside the layout that holds its grid.
		if ( 'loop_item' === $kind ) {
			$editing = \WeeBuilderPro\Frontend\CanvasHost::owner( $editing );
			$kind    = $editing > 0 ? PostType::type_of( $editing ) : '';
		}

		if ( $editing > 0 && ( $kind === $type || ( in_array( $kind, PostType::PAGE_TYPES, true ) && in_array( $type, PostType::PAGE_TYPES, true ) ) ) ) {
			return $editing;
		}

		$active = \WeeBuilderPro\Demos\Scopes::narrow( self::active( $type ) ); // wee-patch-983

		if ( null === $ctx && in_array( $type, array( 'header', 'footer' ), true ) ) {
			$chosen = self::page_choice( $type, $active );

			if ( $chosen > 0 ) {
				return $chosen;
			}
		}

		// wee-patch-1209: a layout's section wins over a template's own conditions.
		$placed = Layouts::pick( $type, $ctx );

		if ( $placed > 0 ) {
			return $placed;
		}

		if ( array() === $active ) {
			return 0;
		}

		$ctx   = $ctx ?? Context::current();
		$found = array();

		foreach ( $active as $item ) {
			if ( Evaluator::matches( $item['rules'], $ctx ) ) {
				$found[] = array( $item['priority'], -Evaluator::specificity( $item['rules'], $ctx ), -$item['id'], $item['id'] );
			}
		}

		if ( array() === $found ) {
			return 0;
		}

		sort( $found );

		return $found[0][3];
	}
}
