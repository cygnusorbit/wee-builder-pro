<?php
/**
 * The parts of an imported website (sections, header, footer, body templates)
 * as Library items. They are copies: editing one does not change the website.
 * They are recorded with the import, so removing the website removes them too.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

use WeeBuilder\Document;
use WeeBuilderPro\Admin\LibraryList;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class LibraryParts {

	public static function hooks(): void {
		add_action( 'admin_init', array( self::class, 'sync' ), 20 );
	}

	/**
	 * Add the parts of every imported website that has none recorded yet.
	 * A part the user deletes is not made again.
	 */
	public static function sync(): void {
		if ( wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$all = get_option( Importer::OPTION, array() );

		foreach ( is_array( $all ) ? $all : array() as $slug => $rec ) {
			if ( is_array( $rec ) && ! isset( $rec['library'] ) ) {
				self::add( (string) $slug, $rec );
			}
		}
	}

	private static function add( string $slug, array $rec ): void {
		$packs = Importer::packs();

		if ( ! isset( $packs[ $slug ] ) ) {
			return;
		}

		// Claimed first, so a second request does not make them twice.
		$rec['library'] = array();
		self::store( $slug, $rec );

		$pack  = (array) $packs[ $slug ];
		$title = (string) ( $pack['title'] ?? $slug );
		$loops = array();

		foreach ( (array) ( $rec['templates'] ?? array() ) as $id ) {
			$post = get_post( (int) $id );

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$loop = 'loop_item' === PostType::type_of( (int) $id );

			if ( $loop ) {
				$loops[ $post->post_title ] = (int) $id;
			}

			self::make( $slug, $post->post_title, $loop ? 'post-card' : 'container', Document::load( (int) $id ), $rec );
		}

		// The menus the import made, so a Nav Menu inside a section keeps working.
		$named = array();
		$ids   = array_values( (array) ( $rec['menus'] ?? array() ) );
		$defs  = array_values( array_filter( (array) ( $pack['menus'] ?? array() ), static fn( $d ): bool => is_array( $d ) && ! empty( $d['key'] ) ) );

		foreach ( $defs as $i => $def ) {
			if ( isset( $ids[ $i ] ) ) {
				$named[ 'kit:' . (string) $def['key'] ] = (string) (int) $ids[ $i ];
			}
		}

		foreach ( (array) ( $pack['sections'] ?? array() ) as $section ) {
			if ( ! is_array( $section ) || empty( $section['tree'] ) ) {
				continue;
			}

			$tree = Importer::resolve_tree( $section['tree'], $rec, $loops, (int) ( $rec['menu'] ?? 0 ), $named );
			self::make( $slug, $title . ' · ' . (string) ( $section['title'] ?? $section['key'] ?? '' ), 'container', $tree, $rec );
		}

		self::store( $slug, $rec );
	}

	private static function make( string $slug, string $title, string $kind, mixed $tree, array &$rec ): void {
		$id = wp_insert_post(
			array(
				'post_type'   => LibraryList::post_type_for( $kind ),
				'post_status' => 'publish',
				'post_title'  => wp_slash( $title ),
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return;
		}

		LibraryList::set_kind( (int) $id, $kind );
		update_post_meta( (int) $id, Importer::META, $slug );

		if ( is_wp_error( Document::save( (int) $id, $tree ) ) ) {
			wp_delete_post( (int) $id, true );
			return;
		}

		$rec['library'][] = (int) $id;
	}

	private static function store( string $slug, array $rec ): void {
		$all = get_option( Importer::OPTION, array() );

		if ( is_array( $all ) && isset( $all[ $slug ] ) ) {
			$all[ $slug ] = $rec;
			update_option( Importer::OPTION, $all, false );
		}
	}
}
