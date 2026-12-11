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
	 * What a pack imported before, as post ids.
	 *
	 * @return array{pages:int[],templates:int[],front:int,prev_front:array{show:string,id:int}|null}|null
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
	 * @return array{pages:int,templates:int}|\WP_Error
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
		$rec    = array( 'pages' => array(), 'templates' => array(), 'front' => 0, 'prev_front' => null, 'prev_tokens' => null, 'menu' => 0 );

		foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) {
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => (string) ( $page['title'] ?? '' ), 'post_name' => sanitize_title( (string) ( $page['title'] ?? '' ) ) ), true );

			if ( is_wp_error( $id ) ) {
				self::remove_ids( $rec );

				return $id;
			}

			$rec['pages'][] = (int) $id;
			update_post_meta( $id, self::META, $slug );
			$saved = Document::save( (int) $id, $page['tree'] ?? array() );

			if ( is_wp_error( $saved ) ) {
				self::remove_ids( $rec );

				return $saved;
			}

			if ( ! empty( $page['front'] ) ) {
				$rec['front'] = (int) $id;
			}
		}

		// wee_pro_kit_menu: a menu of the kit's pages, used by the kit's Nav Menu elements.
		$rec['menu'] = self::create_menu( (string) ( $pack['title'] ?? $slug ), $rec['pages'] );

		foreach ( (array) ( $pack['templates'] ?? array() ) as $tpl ) {
			$id = PostType::create( (string) ( $tpl['title'] ?? '' ), (string) ( $tpl['type'] ?? '' ) );

			if ( is_wp_error( $id ) ) {
				continue;
			}

			$rec['templates'][] = (int) $id;
			update_post_meta( $id, self::META, $slug );
			Document::save( (int) $id, self::with_menu( $tpl['tree'] ?? array(), (int) $rec['menu'] ) );
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}

		if ( $set_front && $rec['front'] > 0 ) {
			$rec['prev_front'] = array( 'show' => (string) get_option( 'show_on_front' ), 'id' => (int) get_option( 'page_on_front' ) );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $rec['front'] );
		}

		if ( $apply_tokens && ! empty( $pack['tokens'] ) && is_array( $pack['tokens'] ) ) {
			$rec['prev_tokens'] = GlobalStyles::get();
			GlobalStyles::save( self::merge_tokens( $rec['prev_tokens'], $pack['tokens'] ) );
		}

		$all          = get_option( self::OPTION, array() );
		$all          = is_array( $all ) ? $all : array();
		$all[ $slug ] = $rec;
		update_option( self::OPTION, $all, false );

		return array( 'pages' => count( $rec['pages'] ), 'templates' => count( $rec['templates'] ) );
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

		if ( ! empty( $rec['menu'] ) ) {
			wp_delete_nav_menu( (int) $rec['menu'] );
		}

		if ( isset( $rec['prev_tokens'] ) && is_array( $rec['prev_tokens'] ) ) {
			GlobalStyles::save( $rec['prev_tokens'] );
		}

		$all = get_option( self::OPTION, array() );
		unset( $all[ $slug ] );
		update_option( self::OPTION, $all, false );

		return true;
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

			$saved = Document::save( (int) $id, $page['tree'] ?? array() );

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
	 * Set `content.menu` on every Nav Menu node that has none.
	 *
	 * @param mixed $node Tree or node.
	 * @return mixed
	 */
	private static function with_menu( $node, int $menu ) {
		if ( $menu <= 0 || ! is_array( $node ) ) {
			return $node;
		}

		if ( ( $node['type'] ?? '' ) === 'nav-menu' && empty( $node['content']['menu'] ) ) {
			$node['content']         = is_array( $node['content'] ?? null ) ? $node['content'] : array();
			$node['content']['menu'] = (string) $menu;
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::with_menu( $value, $menu );
			}
		}

		return $node;
	}

	private static function remove_ids( array $rec ): void {
		foreach ( array_merge( (array) $rec['pages'], (array) $rec['templates'] ) as $id ) {
			if ( '' !== (string) get_post_meta( (int) $id, self::META, true ) ) {
				wp_delete_post( (int) $id, true );
			}
		}
	}
}
