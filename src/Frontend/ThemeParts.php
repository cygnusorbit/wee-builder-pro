<?php
/**
 * Puts the matching header and footer templates in place of the theme's.
 *
 * Block themes only (the template part block): when a header or footer
 * template matches the request, its Wee-Builder markup replaces the output of
 * the theme's header or footer part. The site editor, REST requests and admin
 * screens are left alone. A theme or site can opt out with the filter
 * `wee_builder_pro_replace_part`. Needs the `theme_builder` feature (Pro).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Frontend;

use WeeBuilder\Features\Gate;
use WeeBuilder\Frontend;
use WeeBuilderPro\Templates\Resolver;

defined( 'ABSPATH' ) || exit;

final class ThemeParts {

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'render_block_core/template-part', array( self::class, 'filter' ) ) ) {
			add_filter( 'render_block_core/template-part', array( self::class, 'filter' ), 10, 2 );
			// wee-patch-1386: the editor offers "Edit Header" / "Edit Footer" on these.
			add_filter(
				'wee_builder_part_area',
				static function ( $area, $id ) {
					$type = \WeeBuilderPro\Templates\PostType::type_of( (int) $id );

					return in_array( $type, array( 'header', 'footer' ), true ) ? $type : $area;
				},
				10,
				2
			);
		}
	}

	/**
	 * The part type ('header' or 'footer') of a template part block, '' for others.
	 *
	 * @param array<string,mixed> $block Parsed block.
	 */
	public static function part_type( array $block ): string {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		$area  = isset( $attrs['area'] ) && is_string( $attrs['area'] ) ? $attrs['area'] : '';
		$slug  = isset( $attrs['slug'] ) && is_string( $attrs['slug'] ) ? $attrs['slug'] : '';

		foreach ( array( $area, $slug ) as $name ) {
			if ( 'header' === $name || 'footer' === $name ) {
				return $name;
			}
		}

		return '';
	}

	/**
	 * `render_block_core/template-part` filter.
	 *
	 * @param mixed $content Rendered block.
	 * @param mixed $block   Parsed block.
	 * @return mixed
	 */
	/** wee-patch-1209: the Page Title Bar section follows the header. */
	public static function title_bar(): string {
		$id   = Resolver::pick( 'title_bar' );
		$html = $id > 0 ? Frontend::embed( $id ) : '';

		return '' === $html ? '' : '<div class="wee-theme-part wee-theme-title-bar">' . $html . '</div>';
	}

	public static function filter( mixed $content, mixed $block = null ): mixed {
		if ( ! is_array( $block ) || is_admin() || wp_is_serving_rest_request() || is_feed() ) {
			return $content;
		}

		$type = self::part_type( $block );

		if ( '' === $type || ! Gate::allows( 'theme_builder' ) ) {
			return $content;
		}

		$id    = Resolver::pick( $type );
		$after = 'header' === $type && is_string( $content ) ? self::title_bar() : '';

		/**
		 * Filters whether a theme template replaces the theme's part.
		 *
		 * @param bool   $replace Whether to replace.
		 * @param string $type    'header' or 'footer'.
		 * @param int    $id      The matching theme template (0 when none).
		 */
		if ( 0 === $id || ! apply_filters( 'wee_builder_pro_replace_part', true, $type, $id ) ) {
			return '' === $after ? $content : $content . $after;
		}

		$html = Frontend::embed( $id );

		if ( '' === $html ) {
			return '' === $after ? $content : $content . $after;
		}

		$tag = 'header' === $type ? 'header' : 'footer';

		return '<' . $tag . ' class="wp-block-template-part wee-theme-part wee-theme-' . $type . '">' . $html . '</' . $tag . '>' . $after;
	}
}
