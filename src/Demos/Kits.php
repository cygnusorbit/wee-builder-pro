<?php
/**
 * Design kits: complete site designs shipped as JSON in assets/kits/<slug>/kit.json.
 *
 * A kit carries design tokens (colours incl. dark values, fonts, sizes), page
 * and header / footer templates, and reusable sections. The Templates page
 * imports a whole kit or one page; the editor's template library lists the
 * kit sections next to the starters. Kits contain neutral placeholder content
 * only.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

use WeeBuilder\Model\Tree;
use WeeBuilder\Templates\Library;

defined( 'ABSPATH' ) || exit;

final class Kits {

	/**
	 * Kits found on disk, shaped like a demo pack.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function load(): array {
		static $cache = null;

		if ( null !== $cache ) {
			return $cache;
		}

		$cache = array();
		$files = glob( WEE_BUILDER_PRO_PATH . 'assets/kits/*/kit.json' );

		foreach ( is_array( $files ) ? $files : array() as $file ) {
			$text = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$kit  = json_decode( $text, true );

			if ( ! is_array( $kit ) || empty( $kit['slug'] ) || ! is_string( $kit['slug'] ) || 1 !== preg_match( '/\A[a-z0-9-]{2,40}\z/', $kit['slug'] ) ) {
				continue;
			}

			$cache[ $kit['slug'] ] = array(
				'slug'        => $kit['slug'],
				'title'       => isset( $kit['title'] ) && is_string( $kit['title'] ) ? $kit['title'] : $kit['slug'],
				'description' => isset( $kit['description'] ) && is_string( $kit['description'] ) ? $kit['description'] : '',
				'category'    => isset( $kit['category'] ) && is_string( $kit['category'] ) ? $kit['category'] : '',
				'tokens'      => isset( $kit['tokens'] ) && is_array( $kit['tokens'] ) ? $kit['tokens'] : array(),
				'pages'       => isset( $kit['pages'] ) && is_array( $kit['pages'] ) ? array_values( $kit['pages'] ) : array(),
				'templates'   => isset( $kit['templates'] ) && is_array( $kit['templates'] ) ? array_values( $kit['templates'] ) : array(),
				'sections'    => isset( $kit['sections'] ) && is_array( $kit['sections'] ) ? array_values( $kit['sections'] ) : array(),
				'posts'       => isset( $kit['posts'] ) && is_array( $kit['posts'] ) ? array_values( $kit['posts'] ) : array(),
				'menus'       => isset( $kit['menus'] ) && is_array( $kit['menus'] ) ? array_values( $kit['menus'] ) : array(),
				'options'     => isset( $kit['options'] ) && is_array( $kit['options'] ) ? $kit['options'] : array(),
				'needs'       => array(),
			);
		}

		return $cache;
	}

	/**
	 * Filter `wee_builder_starter_templates`: add every kit section.
	 *
	 * @param mixed $list Starters so far.
	 * @return mixed
	 */
	public static function starters( $list ) {
		if ( ! is_array( $list ) ) {
			return $list;
		}

		foreach ( self::load() + Exchange::kits() as $slug => $kit ) { // kit-exchange-077
			foreach ( $kit['sections'] as $section ) {
				if ( ! is_array( $section ) || empty( $section['key'] ) || ! is_string( $section['key'] ) || ! isset( $section['tree'] ) ) {
					continue;
				}

				$tree = ( new Tree() )->normalize( $section['tree'] );

				if ( array() === $tree['root'] ) {
					continue;
				}

				$list[] = array(
					'id'        => 'kit-' . $slug . '-' . $section['key'],
					'slug'      => 'kit-' . $slug . '-' . $section['key'],
					'title'     => $kit['title'] . ' · ' . ( isset( $section['title'] ) && is_string( $section['title'] ) ? $section['title'] : $section['key'] ),
					'kind'      => 'section',
					'source'    => 'starter',
					'canDelete' => false,
					'preview'   => Library::preview( $tree ),
					'tree'      => $tree,
				);
			}
		}

		return $list;
	}
}
