<?php
/**
 * Base of the theme-builder elements (category "Theme").
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WeeBuilder\Elements\Element;

defined( 'ABSPATH' ) || exit;

abstract class ThemeElement extends Element {

	public function category(): string {
		return 'theme';
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'align' );
	}

	/**
	 * A heading-like tag from a select value.
	 *
	 * @param string $tag     Raw tag.
	 * @param string $default Default.
	 */
	protected static function tag( string $tag, string $default = 'h1' ): string {
		return in_array( $tag, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span' ), true ) ? $tag : $default;
	}

	/**
	 * Options for a tag select.
	 *
	 * @return array<string,string>
	 */
	protected static function tag_options(): array {
		return array(
			'h1'   => 'H1',
			'h2'   => 'H2',
			'h3'   => 'H3',
			'h4'   => 'H4',
			'h5'   => 'H5',
			'h6'   => 'H6',
			'div'  => 'div',
			'p'    => 'p',
			'span' => 'span',
		);
	}
}
