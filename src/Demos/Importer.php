<?php
/**
 * Demo importer: pages and templates from a pack, recorded so the import
 * can be removed again. Existing content is never touched.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

use WeeBuilder\Document;
use WeeBuilder\Style\GlobalStyles;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class Importer {

	public const OPTION = 'wee_pro_demo_imports';
	public const META   = '_wee_demo_pack';
	public const LIVE   = 'wee_pro_kit_live'; // wee-patch-923: slug of the kit whose templates, homepage and posts page are in use.

	/**
	 * Placeholder images made during this import, by spec hash. wee-patch-462.
	 *
	 * @var array<string,array{id:int,url:string,alt:string}>
	 */
	private static array $media = array();

	/**
	 * Packs: slug => pack.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function packs(): array {
		$out = array();

		foreach ( glob( __DIR__ . '/Packs/*.php' ) ?: array() as $file ) {
			$pack = include $file;

			if ( is_array( $pack ) && isset( $pack['slug'] ) ) {
				$out[ (string) $pack['slug'] ] = $pack;
			}
		}

		/**
		 * Filter the demo packs (add your own).
		 *
		 * @param array<string,array<string,mixed>> $out Packs.
		 */
		$out = array_merge( $out, Kits::load(), Exchange::kits() ); // kit-exchange-077
		$out = apply_filters( 'wee_builder_pro_demo_packs', $out );

		return is_array( $out ) ? $out : array();
	}

	/**
	 * A kit tree with its menus, loop items and pictures filled in. wee-patch-1243.
	 */
	public static function resolve_tree( mixed $tree, array &$rec, array $loops, int $menu, array $named ): mixed {
		return self::with_media( self::with_loops( self::with_menu( $tree, $menu, $named ), $loops ), $rec );
	}

	/**
	 * What a pack imported before, as post ids.
	 *
	 * @return array{pages:int[],templates:int[],posts?:int[],front:int,prev_front:array{show:string,id:int}|null}|null
	 */
	public static function record( string $slug ): ?array {
		$all = get_option( self::OPTION, array() );

		return is_array( $all ) && isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Import a pack.
	 *
	 * @param string $slug      Pack slug.
	 * @param bool   $set_front Make the pack's front page the homepage.
	 * @return array{pages:int,templates:int,posts:int}|\WP_Error
	 */
	public static function import( string $slug, bool $set_front, bool $apply_tokens = false ): array|\WP_Error {
		$packs = self::packs();

		if ( ! isset( $packs[ $slug ] ) ) {
			return new \WP_Error( 'wee_pro_demo_unknown', __( 'Unknown demo.', 'wee-builder-pro' ) );
		}

		if ( null !== self::record( $slug ) ) {
			return new \WP_Error( 'wee_pro_demo_done', __( 'This demo is already imported. Remove it first to import again.', 'wee-builder-pro' ) );
		}

		$pack   = $packs[ $slug ];
		self::$media = array(); // wee-patch-462
		$rec    = array( 'media' => array(), 'pages' => array(), 'templates' => array(), 'posts' => array(), 'front' => 0, 'prev_front' => null, 'prev_tokens' => null, 'menu' => 0, 'menus' => array() );

		// Loop item templates first: a Loop Grid in a page may name one as "kit:<title>".
		$loops = self::import_loop_templates( (array) ( $pack['templates'] ?? array() ), $slug, $rec );

		$keymap = array();

		foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) {
			// wee-patch-855: a kit page may name its slug; a foreign page holding it steps aside (restored on remove).
			$want = ! empty( $page['slug'] ) ? sanitize_title( (string) $page['slug'] ) : sanitize_title( (string) ( $page['title'] ?? '' ) );

			if ( ! empty( $page['slug'] ) ) {
				$held = get_page_by_path( $want, OBJECT, 'page' );

				if ( $held instanceof \WP_Post && '' === (string) get_post_meta( $held->ID, self::META, true ) ) {
					wp_update_post( array( 'ID' => $held->ID, 'post_name' => wp_unique_post_slug( $want . '-prev', $held->ID, $held->post_status, 'page', 0 ) ) );
					$rec['swaps'][] = array( 'id' => (int) $held->ID, 'slug' => $want );

					if ( (int) get_option( 'page_for_posts' ) === (int) $held->ID ) {
						$rec['prev_posts_page'] = (int) $held->ID;
						update_option( 'page_for_posts', 0 );
					}
				}
			}

			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => (string) ( $page['title'] ?? '' ), 'post_name' => $want ), true );

			if ( is_wp_error( $id ) ) {
				self::remove_ids( $rec );

				return $id;
			}

			$rec['pages'][] = (int) $id;

			if ( ! empty( $page['key'] ) ) {
				$keymap[ (string) $page['key'] ] = (int) $id;
			}

			update_post_meta( $id, self::META, $slug );
			$saved = Document::save( (int) $id, self::with_media( self::with_loops( $page['tree'] ?? array(), $loops ), $rec ) );

			if ( is_wp_error( $saved ) ) {
				self::remove_ids( $rec );

				return $saved;
			}

			if ( ! empty( $page['front'] ) ) {
				$rec['front'] = (int) $id;
			}
		}

		// wee_pro_kit_menu: a menu of the kit's pages, used by the kit's Nav Menu elements.
		$rec['menu'] = empty( $pack['menus'] ) ? self::create_menu( (string) ( $pack['title'] ?? $slug ), $rec['pages'] ) : 0; // wee-patch-1205

		// Named menus a kit defines (items, optional sub-items); a Nav Menu names one as "kit:<key>".
		$named = self::create_named_menus( (array) ( $pack['menus'] ?? array() ), $keymap, $rec );

		foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) { // wee-patch-1205: a Nav Menu inside a page.
			if ( array() !== $named && ! empty( $page['key'] ) && isset( $keymap[ (string) $page['key'] ] ) ) {
				$id = $keymap[ (string) $page['key'] ];
				if ( false !== strpos( (string) wp_json_encode( $page['tree'] ?? array() ), '"menu":"kit:' ) ) {
					Document::save( $id, self::with_menu( self::with_media( self::with_loops( $page['tree'], $loops ), $rec ), 0, $named ) );
				}
			}
		}

		foreach ( (array) ( $pack['templates'] ?? array() ) as $tpl ) {
			if ( 'loop_item' === ( $tpl['type'] ?? '' ) ) {
				continue; // Made above.
			}

			$id = PostType::create( (string) ( $tpl['title'] ?? '' ), (string) ( $tpl['type'] ?? '' ) );

			if ( is_wp_error( $id ) ) {
				continue;
			}

			$rec['templates'][] = (int) $id;
			update_post_meta( $id, self::META, $slug );

			if ( ! empty( $tpl['conditions'] ) && is_array( $tpl['conditions'] ) ) {
				$rules = \WeeBuilderPro\Conditions\Rules::sanitize( $tpl['conditions'] );

				if ( array() !== $rules ) {
					update_post_meta( $id, PostType::META_CONDITIONS, wp_slash( wp_json_encode( $rules ) ) );
				}
			}

			Document::save( (int) $id, self::with_media( self::with_loops( self::with_menu( $tpl['tree'] ?? array(), (int) $rec['menu'], $named ), $loops ), $rec ) );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' === ( $tpl['status'] ?? '' ) ? 'draft' : 'publish' ) );

			if ( isset( $tpl['priority'] ) ) { // wee-patch-1205
				update_post_meta( $id, PostType::META_PRIORITY, (int) $tpl['priority'] );
				\WeeBuilderPro\Templates\Resolver::flush();
			}

			if ( 'draft' === ( $tpl['status'] ?? '' ) ) {
				continue; // A draft takes nothing over.
			}

			// wee-patch-717: a template with the same type and conditions as another active one must win by priority, not by id.
			// wee-patch-718: the kit's own alternatives (two headers for everywhere) stay as drafts, so the first one listed is the live one.
			$siblings = array_values( array_intersect( array_keys( \WeeBuilderPro\Templates\Conflicts::twins( (string) ( $tpl['type'] ?? '' ), \WeeBuilderPro\Templates\PostType::rules_of( (int) $id ), (int) $id ) ), array_diff( $rec['templates'], array( (int) $id ) ) ) );

			if ( array() !== $siblings ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				\WeeBuilderPro\Templates\Resolver::flush();
				$rec['conflicts'][] = (string) ( $tpl['title'] ?? '' ) . ' is an alternative to ' . implode( ', ', array_map( 'get_the_title', $siblings ) ) . ' and was saved as a draft';
				continue;
			}

			$twins = \WeeBuilderPro\Templates\Conflicts::take_over( (int) $id );

			if ( array() !== $twins ) {
				$rec['conflicts'][] = (string) ( $tpl['title'] ?? '' ) . ' replaces ' . implode( ', ', array_map( 'get_the_title', $twins ) );
			}
		}

		// Theme Options a kit sets (e.g. Options > Header > Sticky header, or Advanced > Post Types > Portfolio); the
		// previous values come back on removal. Applied before the sample posts: those may need a type the options switch on.
		$scoped = Scopes::has_scope( $slug ) && $slug !== (string) get_option( self::LIVE, '' ); // wee-patch-1183: a demo's options and colours apply only inside it.

		if ( ! $scoped && ! empty( $pack['options'] ) && is_array( $pack['options'] ) ) {
			$rec['prev_options'] = self::apply_kit_options( $pack['options'] );
			self::refresh_types();
		}

		$rec['posts'] = self::import_posts( (array) ( $pack['posts'] ?? array() ), $slug, $rec );

		if ( $set_front && $rec['front'] > 0 ) {
			$rec['prev_front'] = array( 'show' => (string) get_option( 'show_on_front' ), 'id' => (int) get_option( 'page_on_front' ) );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $rec['front'] );
		}

		if ( $apply_tokens && ! $scoped && ! empty( $pack['tokens'] ) && is_array( $pack['tokens'] ) ) {
			$rec['prev_tokens'] = GlobalStyles::get();
			GlobalStyles::save( self::merge_tokens( $rec['prev_tokens'], $pack['tokens'] ) );
			$rec['prev_colours'] = self::apply_kit_colours( $pack['tokens'] );
		}

		$all          = get_option( self::OPTION, array() );
		$all          = is_array( $all ) ? $all : array();
		$all[ $slug ] = $rec;
		update_option( self::OPTION, $all, false );

		$result = array( 'pages' => count( $rec['pages'] ), 'templates' => count( $rec['templates'] ), 'posts' => count( $rec['posts'] ) );

		if ( ! empty( $rec['conflicts'] ) ) {
			$result['conflicts'] = $rec['conflicts'];
		}

		return $result;
	}

	/**
	 * Slug of the live kit ('' when none was chosen). wee-patch-923.
	 */
	public static function live(): string {
		$live = get_option( self::LIVE, '' );

		return is_string( $live ) && null !== self::record( $live ) ? $live : '';
	}

	/**
	 * Template ids of a kit that are published now.
	 *
	 * @param array<string,mixed> $rec Import record.
	 * @return int[]
	 */
	private static function live_templates( array $rec ): array {
		$out = array();

		foreach ( (array) ( $rec['templates'] ?? array() ) as $id ) {
			if ( 'publish' === get_post_status( (int) $id ) ) {
				$out[] = (int) $id;
			}
		}

		return $out;
	}

	/**
	 * Take a kit out of use without deleting anything: remember its live templates, make them drafts,
	 * and remember its posts page. Its pages stay published (their slugs never collide).
	 */
	public static function park( string $slug ): bool {
		$all = get_option( self::OPTION, array() );

		if ( ! is_array( $all ) || ! isset( $all[ $slug ] ) || ! is_array( $all[ $slug ] ) ) {
			return false;
		}

		$rec  = $all[ $slug ];
		$live = self::live_templates( $rec );

		if ( array() !== $live ) {
			$rec['live'] = $live;
		}

		foreach ( $live as $id ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
		}

		$posts_page = (int) get_option( 'page_for_posts' );

		if ( $posts_page > 0 && in_array( $posts_page, array_map( 'intval', (array) ( $rec['pages'] ?? array() ) ), true ) ) {
			$rec['posts_page'] = $posts_page;
		}

		$all[ $slug ] = $rec;
		update_option( self::OPTION, $all, false );
		\WeeBuilderPro\Templates\Resolver::flush();

		return true;
	}

	/**
	 * Make one imported kit the live one: every other imported kit is parked, this kit's remembered
	 * templates are published again, and its homepage and posts page are put back.
	 *
	 * @return array{live:string,parked:string[],published:int,front:int}|\WP_Error
	 */
	public static function switch_to( string $slug, bool $set_pages = true ): array|\WP_Error {
		$all = get_option( self::OPTION, array() );

		if ( ! is_array( $all ) || ! isset( $all[ $slug ] ) || ! is_array( $all[ $slug ] ) ) {
			return new \WP_Error( 'wee_builder_kit_not_imported', __( 'Import this kit first.', 'wee-builder-pro' ), array( 'status' => 404 ) );
		}

		$parked = array();

		foreach ( array_keys( $all ) as $other ) {
			if ( (string) $other !== $slug && ! Scopes::has_scope( (string) $other ) && self::park( (string) $other ) ) { // wee-patch-984: scoped kits stay published.
				$parked[] = (string) $other;
			}
		}

		$all = get_option( self::OPTION, array() );
		$rec = is_array( $all ) && isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ? $all[ $slug ] : array();
		$n   = 0;

		foreach ( (array) ( $rec['live'] ?? array() ) as $id ) {
			if ( get_post( (int) $id ) && \WeeBuilderPro\Templates\PostType::NAME === get_post_type( (int) $id ) ) {
				wp_update_post( array( 'ID' => (int) $id, 'post_status' => 'publish' ) );
				++$n;
			}
		}

		$front = $set_pages ? (int) ( $rec['front'] ?? 0 ) : 0;

		if ( $front > 0 && get_post( $front ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front );
		}

		$mine = $set_pages ? (int) ( $rec['posts_page'] ?? 0 ) : 0;

		if ( $mine > 0 && get_post( $mine ) ) {
			update_option( 'page_for_posts', $mine );
		} elseif ( $set_pages ) {
			$current = (int) get_option( 'page_for_posts' );

			foreach ( $all as $other => $orec ) {
				if ( (string) $other !== $slug && is_array( $orec ) && $current > 0 && in_array( $current, array_map( 'intval', (array) ( $orec['pages'] ?? array() ) ), true ) ) {
					update_option( 'page_for_posts', 0 );
				}
			}
		}

		update_option( self::LIVE, $slug, false );
		\WeeBuilderPro\Templates\Resolver::flush();

		return array( 'live' => $slug, 'parked' => $parked, 'published' => $n, 'front' => $front );
	}

	/**
	 * Remove what a pack imported (permanently, only its own posts).
	 */
	public static function remove( string $slug ): bool {
		$rec = self::record( $slug );

		if ( null === $rec ) {
			return false;
		}

		if ( $rec['front'] > 0 && (int) get_option( 'page_on_front' ) === $rec['front'] ) {
			$prev = $rec['prev_front'];
			update_option( 'show_on_front', is_array( $prev ) && '' !== $prev['show'] ? $prev['show'] : 'posts' );
			update_option( 'page_on_front', is_array( $prev ) ? (int) $prev['id'] : 0 );
		}

		self::remove_ids( $rec );

		foreach ( (array) ( $rec['swaps'] ?? array() ) as $swap ) { // wee-patch-855
			if ( is_array( $swap ) && get_post( (int) $swap['id'] ) ) {
				wp_update_post( array( 'ID' => (int) $swap['id'], 'post_name' => wp_unique_post_slug( (string) $swap['slug'], (int) $swap['id'], 'publish', 'page', 0 ) ) );
			}
		}

		if ( ! empty( $rec['prev_posts_page'] ) && 0 === (int) get_option( 'page_for_posts' ) && get_post( (int) $rec['prev_posts_page'] ) ) {
			update_option( 'page_for_posts', (int) $rec['prev_posts_page'] );
		}

		if ( ! empty( $rec['menu'] ) ) {
			wp_delete_nav_menu( (int) $rec['menu'] );
		}

		foreach ( (array) ( $rec['menus'] ?? array() ) as $menu_id ) {
			wp_delete_nav_menu( (int) $menu_id );
		}

		if ( isset( $rec['prev_tokens'] ) && is_array( $rec['prev_tokens'] ) ) {
			GlobalStyles::save( $rec['prev_tokens'] );
		}

		if ( ! empty( $rec['prev_options'] ) && is_array( $rec['prev_options'] ) && class_exists( '\\WeeCore\\Options\\Store' ) ) {
			\WeeCore\Options\Store::save_all( $rec['prev_options'] );
		}

		if ( ! empty( $rec['prev_colours'] ) && is_array( $rec['prev_colours'] ) && class_exists( '\\WeeCore\\Options\\Store' ) ) {
			\WeeCore\Options\Store::save_all( array( 'colors' => $rec['prev_colours'] ) );
		}

		$all = get_option( self::OPTION, array() );
		unset( $all[ $slug ] );
		update_option( self::OPTION, $all, false );

		if ( get_option( self::LIVE, '' ) === $slug ) { // wee-patch-923
			delete_option( self::LIVE );
		}

		return true;
	}

	/**
	 * Writes a kit's light palette into Options > Colors, which is what the
	 * site actually outputs (Options colours override the builder tokens).
	 * Returns the previous values so removing the kit can restore them.
	 *
	 * @param array<string,mixed> $tokens Kit tokens.
	 * @return array<string,string>       Previous Options colours (empty when untouched).
	 */
	/**
	 * Save a kit's theme options: [ section => [ field => value ] ]. Only fields that exist are written.
	 * Returns the previous values in the same shape (for restoring).
	 *
	 * @param array<string,mixed> $options Kit options.
	 * @return array<string,array<string,string>>
	 */
	/**
	 * Pure (wee-patch-1183): the Theme Options a kit sets, [ section => [ field => value ] ], limited to fields that exist in $all.
	 *
	 * @param array<string,mixed>                $options Kit options.
	 * @param array<string,array<string,mixed>> $all     Fields that exist (section => field => anything).
	 * @return array<string,array<string,string>>
	 */
	public static function option_values( array $options, array $all ): array {
		$new = array();

		foreach ( $options as $section => $fields ) {
			if ( ! is_string( $section ) || ! is_array( $fields ) || ! isset( $all[ $section ] ) || ! is_array( $all[ $section ] ) ) {
				continue;
			}

			foreach ( $fields as $id => $value ) {
				if ( ! is_string( $id ) || ! is_scalar( $value ) || ! array_key_exists( $id, $all[ $section ] ) ) {
					continue;
				}

				$new[ $section ][ $id ] = (string) $value;
			}
		}

		return $new;
	}

	/**
	 * Pure (wee-patch-1183): the Options > Colors values a kit's light palette sets (and its dark colour when the options have a
	 * dark slot), id => value, limited to colours that exist in $all['colors'].
	 *
	 * @param array<string,mixed>                $tokens Kit tokens.
	 * @param array<string,array<string,mixed>> $all    Fields that exist.
	 * @return array<string,string>
	 */
	public static function colour_values( array $tokens, array $all ): array {
		if ( empty( $tokens['colors'] ) || ! is_array( $tokens['colors'] ) ) {
			return array();
		}

		$map = array( 'bg' => 'background', 'surface' => 'surface', 'text' => 'text', 'muted' => 'muted', 'line' => 'line', 'primary' => 'primary', 'secondary' => 'secondary', 'accent' => 'accent', 'light' => 'light' );
		$new = array();

		foreach ( $tokens['colors'] as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['slug'], $item['value'], $map[ $item['slug'] ] ) ) {
				continue;
			}

			$id = $map[ $item['slug'] ];

			if ( ! isset( $all['colors'][ $id ] ) || ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $item['value'] ) ) {
				continue;
			}

			$new[ $id ] = (string) $item['value'];

			// wee-patch-469: the kit's dark colour, when the options have a dark slot for this colour.
			if ( isset( $item['dark'], $all['colors'][ 'dark_' . $id ] ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $item['dark'] ) ) {
				$new[ 'dark_' . $id ]         = (string) $item['dark'];
				$new[ 'dark_' . $id . '_on' ] = '1';
			}
		}

		return $new;
	}

	/**
	 * Pure (wee-patch-1183): everything a kit sets in Theme Options, options and colours together, in the Store's shape.
	 *
	 * @param array<string,mixed>                $pack Kit pack.
	 * @param array<string,array<string,mixed>> $all  Fields that exist.
	 * @return array<string,array<string,string>>
	 */
	public static function overlay_values( array $pack, array $all ): array {
		$out = self::option_values( isset( $pack['options'] ) && is_array( $pack['options'] ) ? $pack['options'] : array(), $all );

		foreach ( self::colour_values( isset( $pack['tokens'] ) && is_array( $pack['tokens'] ) ? $pack['tokens'] : array(), $all ) as $id => $value ) {
			$out['colors'][ $id ] = $value;
		}

		return $out;
	}

	private static function apply_kit_options( array $options ): array {
		if ( ! class_exists( '\\WeeCore\\Options\\Store' ) ) {
			return array();
		}

		$all  = \WeeCore\Options\Store::values();
		$new  = self::option_values( $options, $all );
		$prev = array();

		foreach ( $new as $section => $fields ) {
			foreach ( array_keys( $fields ) as $id ) {
				$prev[ $section ][ $id ] = (string) $all[ $section ][ $id ];
			}
		}

		if ( array() !== $new ) {
			\WeeCore\Options\Store::save_all( $new );
		}

		return $prev;
	}

	private static function apply_kit_colours( array $tokens ): array {
		if ( ! class_exists( '\\WeeCore\\Options\\Store' ) || empty( $tokens['colors'] ) || ! is_array( $tokens['colors'] ) ) {
			return array();
		}

		$all  = \WeeCore\Options\Store::values();
		$new  = self::colour_values( $tokens, $all );
		$prev = array();

		foreach ( array_keys( $new ) as $id ) {
			$prev[ $id ] = (string) ( $all['colors'][ $id ] ?? '' );
		}

		if ( array() !== $new ) {
			\WeeCore\Options\Store::save_all( array( 'colors' => $new ) );
		}

		return $prev;
	}

	/**
	 * wee-patch-1183: a kit that has just become its own demo stops styling the whole site. Takes back what its import wrote
	 * site-wide (options, colours, tokens), but only fields that still hold the kit's value, so a change made later is kept.
	 * Inside the demo the same values come from the overlay (Scopes::options). Returns how many fields were put back.
	 *
	 * @param string $slug Kit slug.
	 */
	public static function release_globals( string $slug ): int {
		$rec  = self::record( $slug );
		$pack = self::packs()[ $slug ] ?? null;

		if ( null === $rec || ! is_array( $pack ) || ! class_exists( '\\WeeCore\\Options\\Store' ) ) {
			return 0;
		}

		$now  = \WeeCore\Options\Store::values();
		$kit  = self::overlay_values( $pack, $now );
		$prev = isset( $rec['prev_options'] ) && is_array( $rec['prev_options'] ) ? $rec['prev_options'] : array();

		foreach ( isset( $rec['prev_colours'] ) && is_array( $rec['prev_colours'] ) ? $rec['prev_colours'] : array() as $id => $value ) {
			$prev['colors'][ $id ] = $value;
		}

		$back = array();
		$n    = 0;

		foreach ( $prev as $section => $fields ) {
			foreach ( (array) $fields as $id => $value ) {
				if ( isset( $kit[ $section ][ $id ], $now[ $section ][ $id ] ) && (string) $kit[ $section ][ $id ] === (string) $now[ $section ][ $id ] ) {
					$back[ $section ][ $id ] = (string) $value;
					++$n;
				}
			}
		}

		if ( array() !== $back ) {
			\WeeCore\Options\Store::save_all( $back );
		}

		if ( isset( $rec['prev_tokens'] ) && is_array( $rec['prev_tokens'] ) && ! empty( $pack['tokens'] ) && is_array( $pack['tokens'] )
			&& GlobalStyles::get() == self::merge_tokens( $rec['prev_tokens'], $pack['tokens'] ) ) { // phpcs:ignore Universal.Operators.StrictComparisons -- same tokens, order irrelevant.
			GlobalStyles::save( $rec['prev_tokens'] );
		}

		$all = get_option( self::OPTION, array() );

		if ( is_array( $all ) && isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ) {
			unset( $all[ $slug ]['prev_options'], $all[ $slug ]['prev_colours'], $all[ $slug ]['prev_tokens'] ); // removing the kit must not put them back a second time.
			update_option( self::OPTION, $all, false );
		}

		return $n;
	}

	/**
	 * Kit tokens over the site's: same slug is replaced, new slugs are added,
	 * everything else the site had stays.
	 *
	 * @param array<string,mixed> $current Site tokens.
	 * @param array<string,mixed> $kit     Kit tokens.
	 * @return array<string,mixed>
	 */
	public static function merge_tokens( array $current, array $kit ): array {
		foreach ( array( 'colors', 'fonts', 'sizes' ) as $kind ) {
			$list = isset( $current[ $kind ] ) && is_array( $current[ $kind ] ) ? $current[ $kind ] : array();

			foreach ( isset( $kit[ $kind ] ) && is_array( $kit[ $kind ] ) ? $kit[ $kind ] : array() as $item ) {
				if ( ! is_array( $item ) || empty( $item['slug'] ) ) {
					continue;
				}

				$found = false;

				foreach ( $list as $i => $existing ) {
					if ( is_array( $existing ) && ( $existing['slug'] ?? '' ) === $item['slug'] ) {
						$list[ $i ] = $item;
						$found      = true;
						break;
					}
				}

				if ( ! $found ) {
					$list[] = $item;
				}
			}

			$current[ $kind ] = array_values( $list );
		}

		return $current;
	}

	/**
	 * Import one page of a pack (as a draft the visitor can open and edit).
	 *
	 * @return int|\WP_Error New page ID.
	 */
	public static function import_page( string $slug, string $key ): int|\WP_Error {
		$packs = self::packs();

		if ( ! isset( $packs[ $slug ] ) ) {
			return new \WP_Error( 'wee_pro_demo_unknown', __( 'Unknown demo.', 'wee-builder-pro' ) );
		}

		foreach ( (array) ( $packs[ $slug ]['pages'] ?? array() ) as $page ) {
			if ( ! is_array( $page ) || ( $page['key'] ?? '' ) !== $key ) {
				continue;
			}

			$title = (string) ( $page['title'] ?? '' );
			$id    = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => $title, 'post_name' => sanitize_title( $title ) ), true );

			if ( is_wp_error( $id ) ) {
				return $id;
			}

			$single_rec = array( 'media' => array() ); // wee-patch-462
			$saved = Document::save( (int) $id, self::with_media( self::with_loops( $page['tree'] ?? array(), self::single_page_loops( $slug, (array) ( $packs[ $slug ]['templates'] ?? array() ) ) ), $single_rec ) );

			if ( is_wp_error( $saved ) ) {
				wp_delete_post( (int) $id, true );

				return $saved;
			}

			return (int) $id;
		}

		return new \WP_Error( 'wee_pro_demo_page', __( 'Unknown page.', 'wee-builder-pro' ) );
	}

	/**
	 * @param array<string,mixed> $rec Record.
	 */
	/**
	 * Navigation menu of a kit's pages (in order). Returns the menu id, 0 when
	 * it could not be made.
	 *
	 * @param string $title Kit title.
	 * @param int[]  $pages Page ids.
	 */
	private static function create_menu( string $title, array $pages ): int {
		if ( ! function_exists( 'wp_create_nav_menu' ) ) {
			return 0;
		}

		$name = $title . ' menu';
		$menu = wp_create_nav_menu( $name );

		if ( is_wp_error( $menu ) ) {
			$menu = wp_create_nav_menu( $name . ' ' . wp_generate_password( 4, false ) );
		}

		if ( is_wp_error( $menu ) ) {
			return 0;
		}

		foreach ( $pages as $page_id ) {
			wp_update_nav_menu_item(
				(int) $menu,
				0,
				array(
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => (int) $page_id,
					'menu-item-status'    => 'publish',
				)
			);
		}

		return (int) $menu;
	}

	/**
	 * Menus a kit defines: [ { key, title, items: [ { label, page?|url?, children?: [...] } ] } ].
	 * Returns "kit:<key>" => menu id (as string); the ids are recorded for removal.
	 *
	 * @param array<int,mixed>   $defs   Menu definitions.
	 * @param array<string,int>  $keymap Page key => page id.
	 * @param array<string,mixed> $rec   Import record.
	 * @return array<string,string>
	 */
	public static function create_named_menus( array $defs, array $keymap, array &$rec ): array {
		$out = array();

		if ( ! function_exists( 'wp_create_nav_menu' ) ) {
			return $out;
		}

		foreach ( $defs as $def ) {
			if ( ! is_array( $def ) || empty( $def['key'] ) ) {
				continue;
			}

			$name = (string) ( $def['title'] ?? $def['key'] );
			$menu = wp_create_nav_menu( $name );

			if ( is_wp_error( $menu ) ) {
				$menu = wp_create_nav_menu( $name . ' ' . wp_generate_password( 4, false ) );
			}

			if ( is_wp_error( $menu ) ) {
				continue;
			}

			self::add_menu_items( (int) $menu, (array) ( $def['items'] ?? array() ), $keymap, 0 );
			$rec['menus'][]                       = (int) $menu;
			$out[ 'kit:' . (string) $def['key'] ] = (string) (int) $menu;
		}

		return $out;
	}

	/**
	 * Add menu items (recursively for children).
	 *
	 * @param array<int,mixed>  $items  Items.
	 * @param array<string,int> $keymap Page key => page id.
	 */
	private static function add_menu_items( int $menu, array $items, array $keymap, int $parent ): void {
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$args = array(
				'menu-item-title'     => (string) ( $item['label'] ?? '' ),
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent,
			);

			if ( ! empty( $item['class'] ) ) {
				$args['menu-item-classes'] = sanitize_html_class( (string) $item['class'] );
			}

			if ( ! empty( $item['page'] ) && isset( $keymap[ (string) $item['page'] ] ) ) {
				$args['menu-item-type']      = 'post_type';
				$args['menu-item-object']    = 'page';
				$args['menu-item-object-id'] = (int) $keymap[ (string) $item['page'] ];
			} else {
				$args['menu-item-type'] = 'custom';
				$args['menu-item-url']  = esc_url_raw( (string) ( $item['url'] ?? '#' ) );
			}

			$id = wp_update_nav_menu_item( $menu, 0, $args );

			if ( ! is_wp_error( $id ) && ! empty( $item['children'] ) && is_array( $item['children'] ) ) {
				self::add_menu_items( $menu, $item['children'], $keymap, (int) $id );
			}
		}
	}

	/**
	 * Set `content.menu` on every Nav Menu node that has none.
	 *
	 * @param mixed $node Tree or node.
	 * @return mixed
	 */
	public static function with_menu( $node, int $menu, array $named = array() ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}

		if ( in_array( $node['type'] ?? '', array( 'nav-menu', 'off-canvas' ), true ) ) { // wee-patch-1205
			$current = $node['content']['menu'] ?? '';

			if ( is_string( $current ) && isset( $named[ $current ] ) ) {
				$node['content']['menu'] = (string) $named[ $current ];
			} elseif ( $menu > 0 && empty( $current ) && 'nav-menu' === $node['type'] ) {
				$node['content']         = is_array( $node['content'] ?? null ) ? $node['content'] : array();
				$node['content']['menu'] = (string) $menu;
			}
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::with_menu( $value, $menu, $named );
			}
		}

		return $node;
	}

	/**
	 * Loop item templates for a single imported page: the ones this kit already made (found by title),
	 * or new ones, tagged with the kit so removing the kit removes them.
	 *
	 * @param string           $slug      Pack slug.
	 * @param array<int,mixed> $templates Kit templates.
	 * @return array<string,int>
	 */
	private static function single_page_loops( string $slug, array $templates ): array {
		$map = array();

		foreach ( $templates as $tpl ) {
			if ( ! is_array( $tpl ) || 'loop_item' !== ( $tpl['type'] ?? '' ) ) {
				continue;
			}

			$title = (string) ( $tpl['title'] ?? '' );
			$found = get_posts(
				array(
					'post_type'   => PostType::NAME,
					'post_status' => 'any',
					'title'       => $title,
					'meta_key'    => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'  => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery
					'numberposts' => 1,
					'fields'      => 'ids',
				)
			);

			if ( array() !== $found ) {
				$map[ $title ] = (int) $found[0];
				continue;
			}

			$rec = array( 'templates' => array() );
			$one = self::import_loop_templates( array( $tpl ), $slug, $rec );

			if ( isset( $one[ $title ] ) ) {
				$map[ $title ] = $one[ $title ];
			}
		}

		return $map;
	}

	/**
	 * Create the kit's loop item templates; returns title => id.
	 *
	 * @param array<int,mixed>    $templates Kit templates.
	 * @param string              $slug      Pack slug.
	 * @param array<string,mixed> $rec       Record (ids are added to `templates`).
	 * @return array<string,int>
	 */
	private static function import_loop_templates( array $templates, string $slug, array &$rec ): array {
		$map = array();

		foreach ( $templates as $tpl ) {
			if ( ! is_array( $tpl ) || 'loop_item' !== ( $tpl['type'] ?? '' ) ) {
				continue;
			}

			$title = (string) ( $tpl['title'] ?? '' );
			$id    = PostType::create( $title, 'loop_item' );

			if ( is_wp_error( $id ) ) {
				continue;
			}

			$rec['templates'][] = (int) $id;
			$map[ $title ]      = (int) $id;
			update_post_meta( $id, self::META, $slug );
			Document::save( (int) $id, self::with_media( $tpl['tree'] ?? array(), $rec ) );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}

		return $map;
	}

	/**
	 * Swap "kit:<title>" in a Loop Grid's `template` for the imported loop item template id.
	 *
	 * @param mixed              $node  Tree or node.
	 * @param array<string,int>  $loops Title => id.
	 * @return mixed
	 */
	private static function with_loops( $node, array $loops ) {
		if ( array() === $loops || ! is_array( $node ) ) {
			return $node;
		}

		if ( in_array( ( $node['type'] ?? '' ), array( 'loop-grid', 'product-loop' ), true ) && isset( $node['content']['template'] ) && is_string( $node['content']['template'] ) && 0 === strpos( $node['content']['template'], 'kit:' ) ) {
			$title = substr( $node['content']['template'], 4 );

			$node['content']['template'] = isset( $loops[ $title ] ) ? (string) $loops[ $title ] : '';
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::with_loops( $value, $loops );
			}
		}

		return $node;
	}

	/**
	 * Register the post types and taxonomies the options now ask for, in this same request.
	 */
	private static function refresh_types(): void {
		if ( ! class_exists( '\\WeeCore\\Options\\Registry' ) || ! class_exists( '\\WeeCore\\Options\\Features' ) ) {
			return;
		}

		\WeeCore\Options\Registry::flush();
		\WeeCore\Options\Features::reset();
		\WeeCore\Options\Features::run();
	}

	/**
	 * Sample records of a kit (items, or any public type that exists on the site).
	 * Each: type (default wee_item), title, slug, excerpt, content, order, meta{key:value}, terms{taxonomy:[names]}.
	 * Custom fields that WordPress keeps private (leading underscore) are skipped.
	 *
	 * @param array<int,mixed> $items Records.
	 * @param string           $slug  Pack slug.
	 * @return int[] New post ids.
	 */
	private static function import_posts( array $items, string $slug, array &$rec = array() ): array {
		$ids = array();

		foreach ( array_slice( $items, 0, 200 ) as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$type  = sanitize_key( (string) ( $item['type'] ?? Items::TYPE ) );
			$title = sanitize_text_field( (string) ( $item['title'] ?? '' ) );

			if ( '' === $title || ! post_type_exists( $type ) ) {
				continue;
			}

			$id = wp_insert_post(
				array(
					'post_type'    => $type,
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_name'    => sanitize_title( (string) ( $item['slug'] ?? $title ) ),
					'post_excerpt' => wp_kses_post( (string) ( $item['excerpt'] ?? '' ) ),
					'post_content' => wp_kses_post( (string) ( $item['content'] ?? '' ) ),
					'menu_order'   => (int) ( $item['order'] ?? 0 ),
					'post_date'    => ! empty( $item['date'] ) && false !== strtotime( (string) $item['date'] ) ? gmdate( 'Y-m-d H:i:s', strtotime( (string) $item['date'] . ' 09:00:00' ) ) : current_time( 'mysql' ),
				),
				true
			);

			if ( is_wp_error( $id ) ) {
				continue;
			}

			$ids[] = (int) $id;
			update_post_meta( $id, self::META, $slug );

			// A generated featured image: "thumbnail": {"w":1200,"h":800,"color":"#3b6cff","label":"..."}. wee-patch-462.
			if ( ! empty( $item['thumbnail'] ) && is_array( $item['thumbnail'] ) ) {
				$img = self::make_placeholder( $item['thumbnail'], $rec );

				if ( ! empty( $img['id'] ) ) {
					set_post_thumbnail( (int) $id, (int) $img['id'] );
				}
			}

			if ( 'post' === $type && ! empty( $item['categories'] ) && is_array( $item['categories'] ) ) { // wee-patch-855
				wp_set_object_terms( (int) $id, array_map( 'sanitize_text_field', array_slice( array_map( 'strval', $item['categories'] ), 0, 5 ) ), 'category' );
			}

			foreach ( (array) ( $item['meta'] ?? array() ) as $key => $value ) {
				if ( is_string( $key ) && '' !== $key && ! is_protected_meta( $key, 'post' ) && is_scalar( $value ) ) {
					update_post_meta( $id, sanitize_key( $key ), sanitize_text_field( (string) $value ) );
				}
			}

			foreach ( (array) ( $item['terms'] ?? array() ) as $taxonomy => $names ) {
				if ( is_string( $taxonomy ) && taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( $type, $taxonomy ) ) {
					wp_set_object_terms( $id, array_map( 'sanitize_text_field', array_map( 'strval', (array) $names ) ), $taxonomy );
				}
			}
		}

		return $ids;
	}

	/**
	 * Replace every image value written as {"placeholder": {w,h,color,label,alt}} with a generated
	 * Media Library image ({id,url,alt}). Ids are kept in $rec['media'] so removing the kit deletes them. wee-patch-462.
	 *
	 * @param mixed               $node Tree or node.
	 * @param array<string,mixed> $rec  Import record.
	 * @return mixed
	 */
	private static function with_media( $node, array &$rec ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}

		if ( 1 === count( $node ) && isset( $node['placeholder'] ) && is_array( $node['placeholder'] ) ) {
			return self::make_placeholder( $node['placeholder'], $rec );
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::with_media( $value, $rec );
			}
		}

		return $node;
	}

	/**
	 * One generated placeholder image; the same spec is made once per import.
	 *
	 * @param array<string,mixed> $spec w, h, color, label, alt.
	 * @param array<string,mixed> $rec  Import record.
	 * @return array{id:int,url:string,alt:string}
	 */
	private static function make_placeholder( array $spec, array &$rec ): array {
		$input = array(
			'width'  => (int) ( $spec['w'] ?? 1200 ),
			'height' => (int) ( $spec['h'] ?? 800 ),
			'color'  => (string) ( $spec['color'] ?? '#cccccc' ),
			'label'  => (string) ( $spec['label'] ?? '' ),
			'alt'    => (string) ( $spec['alt'] ?? '' ),
		);
		$key   = md5( (string) wp_json_encode( $input ) );
		$empty = array( 'id' => 0, 'url' => '', 'alt' => $input['alt'] );

		if ( isset( self::$media[ $key ] ) ) {
			return self::$media[ $key ];
		}

		if ( ! class_exists( '\\WeeBuilder\\Abilities\\MediaAbilities' ) ) {
			return $empty;
		}

		$made = \WeeBuilder\Abilities\MediaAbilities::create_placeholder_image( $input );

		if ( is_wp_error( $made ) || ! is_array( $made ) || empty( $made['id'] ) ) {
			return $empty; // No GD or no upload folder: the image stays an empty slot.
		}

		$rec['media'][] = (int) $made['id'];

		self::$media[ $key ] = array(
			'id'  => (int) $made['id'],
			'url' => (string) $made['url'],
			'alt' => '' !== $input['alt'] ? $input['alt'] : $input['label'],
		);

		return self::$media[ $key ];
	}

	private static function remove_ids( array $rec ): void {
		foreach ( (array) ( $rec['media'] ?? array() ) as $mid ) { // wee-patch-462
			if ( '1' === (string) get_post_meta( (int) $mid, '_wee_placeholder', true ) ) {
				wp_delete_attachment( (int) $mid, true );
			}
		}

		foreach ( array_merge( (array) $rec['pages'], (array) $rec['templates'], (array) ( $rec['posts'] ?? array() ), (array) ( $rec['library'] ?? array() ) ) as $id ) {
			if ( '' !== (string) get_post_meta( (int) $id, self::META, true ) ) {
				wp_delete_post( (int) $id, true );
			}
		}
	}
}
