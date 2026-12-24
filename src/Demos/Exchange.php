<?php
/**
 * Kit exchange: export this site's design as a kit JSON file and import a
 * kit file from another site. Imported kits are kept in an option and appear
 * next to the bundled kits on the Templates page.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

use WeeBuilder\Document;
use WeeBuilder\Model\Tree;
use WeeBuilder\Style\GlobalStyles;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class Exchange {

	public const OPTION    = 'wee_pro_custom_kits';
	public const MAX_BYTES = 67108864; // wee-patch-1205: the file carries its pictures.
	public const MAX_ITEMS = 60;
	public const FORMAT    = 1;

	/**
	 * Slug from a title (a-z, 0-9, dash; 2-40 characters).
	 */
	public static function slug_from( string $title ): string {
		$slug = trim( substr( sanitize_title( $title ), 0, 40 ), '-' );

		return strlen( $slug ) >= 2 ? $slug : 'my-kit';
	}

	/**
	 * This site's builder pages, templates and tokens as a kit.
	 *
	 * @param string   $title    Kit title ('' = site name).
	 * @param string[] $statuses Page statuses to include (wee-patch-429; default published only).
	 * @return array<string,mixed>
	 */
	public static function export( string $title, array $statuses = array( 'publish' ) ): array {
		$title = trim( sanitize_text_field( $title ) );
		$title = '' !== $title ? $title : ( '' !== (string) get_bloginfo( 'name' ) ? (string) get_bloginfo( 'name' ) : 'My kit' );
		$front = (int) get_option( 'page_on_front' );
		$pages = array();
		$used  = array();
		$keys  = array(); // wee-patch-1205

		foreach ( get_posts( array( 'post_type' => 'page', 'post_status' => $statuses, 'numberposts' => self::MAX_ITEMS, 'orderby' => 'menu_order title', 'order' => 'ASC' ) ) as $post ) {
			if ( ! Document::is_enabled( (int) $post->ID ) ) {
				continue;
			}

			$key = sanitize_key( $post->post_name );
			$key = '' !== $key && ! isset( $used[ $key ] ) ? $key : 'page-' . $post->ID;

			$used[ $key ] = true;
			$keys[ (int) $post->ID ] = $key;
			$pages[]      = array( 'key' => $key, 'slug' => $post->post_name, 'title' => $post->post_title, 'front' => (int) $post->ID === $front, 'tree' => Document::load( (int) $post->ID ) );
		}

		$templates = array();

		foreach ( get_posts( array( 'post_type' => PostType::NAME, 'post_status' => array( 'publish', 'draft' ), 'numberposts' => self::MAX_ITEMS, 'orderby' => 'title', 'order' => 'ASC' ) ) as $post ) {
			$type = PostType::type_of( (int) $post->ID );

			if ( '' === $type ) {
				continue;
			}

			$templates[] = array( 'title' => $post->post_title, 'type' => $type, 'conditions' => PostType::rules_of( (int) $post->ID ), 'priority' => PostType::priority_of( (int) $post->ID ), 'status' => $post->post_status, 'tree' => Document::load( (int) $post->ID ) );
		}

		$kit = array(
			'format'      => self::FORMAT,
			'slug'        => self::slug_from( $title ),
			'title'       => $title,
			'category'    => 'Exported',
			'description' => '',
			'tokens'      => GlobalStyles::get(),
			'pages'       => $pages,
			'templates'   => $templates,
			'sections'    => array(),
		);

		return Bundle::pack( $kit, $keys ); // wee-patch-1205
	}

	/**
	 * Custom kits, shaped like a demo pack.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function kits(): array {
		$all = get_option( self::OPTION, array() );
		$out = array();

		foreach ( is_array( $all ) ? $all : array() as $slug => $kit ) {
			if ( is_string( $slug ) && is_array( $kit ) ) {
				$out[ $slug ] = $kit + array( 'custom' => true, 'needs' => array() );
			}
		}

		return $out;
	}

	/**
	 * Validate a kit file and keep it.
	 *
	 * @param string $text JSON text.
	 * @return string|\WP_Error The slug it was stored under.
	 */
	public static function import( string $text ): string|\WP_Error {
		if ( '' === $text || strlen( $text ) > self::MAX_BYTES ) {
			return new \WP_Error( 'wee_pro_kit_size', __( 'The kit file is empty or too large.', 'wee-builder-pro' ) );
		}

		$data = json_decode( $text, true );

		if ( ! is_array( $data ) || ( isset( $data['format'] ) && (int) $data['format'] > self::FORMAT ) || ( ! isset( $data['pages'] ) && ! isset( $data['templates'] ) ) ) {
			return new \WP_Error( 'wee_pro_kit_format', __( 'This is not a Wee-Builder kit file.', 'wee-builder-pro' ) );
		}

		$data  = Bundle::unpack( $data ); // wee-patch-1205
		$title = isset( $data['title'] ) && is_string( $data['title'] ) ? trim( sanitize_text_field( $data['title'] ) ) : '';
		$title = '' !== $title ? $title : __( 'Imported kit', 'wee-builder-pro' );
		$kit   = array(
			'slug'        => '',
			'title'       => $title,
			'category'    => isset( $data['category'] ) && is_string( $data['category'] ) ? sanitize_text_field( $data['category'] ) : '',
			'description' => isset( $data['description'] ) && is_string( $data['description'] ) ? sanitize_text_field( $data['description'] ) : '',
			'tokens'      => isset( $data['tokens'] ) && is_array( $data['tokens'] ) ? $data['tokens'] : array(),
			'pages'       => array(),
			'templates'   => array(),
			'sections'    => array(),
			'menus'       => isset( $data['menus'] ) && is_array( $data['menus'] ) ? array_values( $data['menus'] ) : array(),
			'options'     => isset( $data['options'] ) && is_array( $data['options'] ) ? $data['options'] : array(),
		);
		$keys  = array();

		$kit_values = static function ( $schema, $type ) use ( $kit, $data ) { // wee-patch-1205
			foreach ( is_array( $schema ) ? $schema : array() as $i => $field ) {
				if ( 'menu' === ( $field['key'] ?? '' ) ) {
					foreach ( $kit['menus'] as $menu ) {
						if ( is_array( $menu ) && ! empty( $menu['key'] ) ) {
							$schema[ $i ]['options'][ 'kit:' . $menu['key'] ] = (string) ( $menu['title'] ?? $menu['key'] );
						}
					}
				}

				if ( 'template' === ( $field['key'] ?? '' ) && in_array( $type, array( 'loop-grid', 'product-loop' ), true ) ) {
					foreach ( is_array( $data['templates'] ?? null ) ? $data['templates'] : array() as $tpl ) {
						if ( is_array( $tpl ) && 'loop_item' === ( $tpl['type'] ?? '' ) && is_string( $tpl['title'] ?? null ) ) {
							$schema[ $i ]['options'][ 'kit:' . sanitize_text_field( $tpl['title'] ) ] = sanitize_text_field( $tpl['title'] );
						}
					}
				}
			}

			return $schema;
		};
		add_filter( 'wee_builder_element_schema', $kit_values, 10, 2 );

		foreach ( array_slice( isset( $data['pages'] ) && is_array( $data['pages'] ) ? array_values( $data['pages'] ) : array(), 0, self::MAX_ITEMS ) as $i => $page ) {
			if ( ! is_array( $page ) || ! isset( $page['tree'] ) ) {
				continue;
			}

			$key          = isset( $page['key'] ) && is_string( $page['key'] ) ? sanitize_key( $page['key'] ) : '';
			$key          = '' !== $key && ! isset( $keys[ $key ] ) ? $key : 'page-' . ( $i + 1 );
			$keys[ $key ] = true;
			$kit['pages'][] = array(
				'key'   => $key,
				'slug'  => isset( $page['slug'] ) && is_string( $page['slug'] ) ? sanitize_title( $page['slug'] ) : '',
				'title' => isset( $page['title'] ) && is_string( $page['title'] ) ? sanitize_text_field( $page['title'] ) : $key,
				'front' => ! empty( $page['front'] ),
				'tree'  => ( new Tree() )->seed( 'k' . $key )->normalize( $page['tree'] ),
			);
		}

		$types = PostType::types();

		foreach ( array_slice( isset( $data['templates'] ) && is_array( $data['templates'] ) ? array_values( $data['templates'] ) : array(), 0, self::MAX_ITEMS ) as $t => $tpl ) {
			if ( ! is_array( $tpl ) || ! isset( $tpl['tree'] ) || ! isset( $tpl['type'] ) || ! is_string( $tpl['type'] ) || ! array_key_exists( $tpl['type'], $types ) ) {
				continue;
			}

			$kit['templates'][] = array(
				'title' => isset( $tpl['title'] ) && is_string( $tpl['title'] ) ? sanitize_text_field( $tpl['title'] ) : $types[ $tpl['type'] ],
				'type'  => $tpl['type'],
				'conditions' => isset( $tpl['conditions'] ) && is_array( $tpl['conditions'] ) ? $tpl['conditions'] : array(),
				'priority'   => isset( $tpl['priority'] ) ? max( 0, min( 1000, (int) $tpl['priority'] ) ) : PostType::DEFAULT_PRIORITY,
				'status'     => ( $tpl['status'] ?? '' ) === 'draft' ? 'draft' : 'publish',
				'tree'  => ( new Tree() )->seed( 'kt' . $t )->normalize( $tpl['tree'] ),
			);
		}

		foreach ( array_slice( isset( $data['sections'] ) && is_array( $data['sections'] ) ? array_values( $data['sections'] ) : array(), 0, self::MAX_ITEMS ) as $section ) {
			if ( is_array( $section ) && isset( $section['key'], $section['tree'] ) && is_string( $section['key'] ) && '' !== sanitize_key( $section['key'] ) ) {
				$kit['sections'][] = array(
					'key'   => sanitize_key( $section['key'] ),
					'title' => isset( $section['title'] ) && is_string( $section['title'] ) ? sanitize_text_field( $section['title'] ) : sanitize_key( $section['key'] ),
					'tree'  => ( new Tree() )->seed( 'ks' . sanitize_key( $section['key'] ) )->normalize( $section['tree'] ),
				);
			}
		}

		remove_filter( 'wee_builder_element_schema', $kit_values ); // wee-patch-1205

		if ( array() === $kit['pages'] && array() === $kit['templates'] ) {
			return new \WP_Error( 'wee_pro_kit_empty', __( 'The kit has no pages or templates.', 'wee-builder-pro' ) );
		}

		$base = self::slug_from( isset( $data['slug'] ) && is_string( $data['slug'] ) && '' !== $data['slug'] ? $data['slug'] : $title );
		$slug = $base;
		$all  = get_option( self::OPTION, array() );
		$all  = is_array( $all ) ? $all : array();
		$n    = 2;

		while ( isset( $all[ $slug ] ) || isset( Kits::load()[ $slug ] ) ) {
			$slug = substr( $base, 0, 36 ) . '-' . $n;
			++$n;
		}

		$kit['slug']  = $slug;
		$all[ $slug ] = $kit;
		update_option( self::OPTION, $all, false );

		return $slug;
	}

	/**
	 * Forget a custom kit (not while its demo is imported).
	 */
	public static function delete( string $slug ): bool {
		$all = get_option( self::OPTION, array() );

		if ( ! is_array( $all ) || ! isset( $all[ $slug ] ) || null !== Importer::record( $slug ) ) {
			return false;
		}

		unset( $all[ $slug ] );
		update_option( self::OPTION, $all, false );

		return true;
	}
}
