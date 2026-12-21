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
	 * Base styles shared by the theme elements, printed once per page. wee-patch-465.
	 */
	// wee-patch-876: helpers for settings-driven per-node styles.
	protected function css_id( array $node ): string {
		return isset( $node['id'] ) ? (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $node['id'] ) : '';
	}

	protected function css_num( array $node, string $key ): string {
		$v = $this->content( $node, $key );

		return is_numeric( $v ) && (float) $v > 0 ? rtrim( rtrim( number_format( (float) $v, 2, '.', '' ), '0' ), '.' ) : '';
	}

	protected function css_col( array $node, string $key ): string {
		$v = $this->content( $node, $key );
		$v = is_string( $v ) ? trim( $v ) : '';

		return 1 === preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\)|var\(--[a-z0-9-]+\))$/i', $v ) ? $v : '';
	}

	protected function css_number_field( string $key, string $label, float $default, float $min, float $max, float $step, string $unit ): array {
		return array( 'key' => $key, 'label' => $label, 'type' => 'number', 'min' => $min, 'max' => $max, 'step' => $step, 'unit' => $unit, 'default' => $default );
	}

	protected static function base_css(): string {
		static $printed = false;

		if ( $printed ) {
			return '';
		}

		$printed = true;

		return '<style>.wee-breadcrumbs__list{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin:0;padding:0;list-style:none}.wee-breadcrumbs__item{display:inline-flex;align-items:center;gap:6px;margin:0;padding:0;list-style:none}.wee-breadcrumbs__item::marker{content:\'\'}.wee-breadcrumbs a{color:inherit;text-decoration:none}.wee-breadcrumbs a:hover{text-decoration:underline}.wee-breadcrumbs__sep{opacity:.5}.wee-post-meta{white-space:normal}.wee-post-meta--stacked{display:flex;flex-direction:column;align-items:center;gap:13.5px}.wee-post-meta__row{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:0 .55em}.wee-post-meta__line2{font-size:.8em}.wee-post-meta__avatar{border-radius:50%;object-fit:cover;background:#fff;display:block}.wee-author-box{display:flex;flex-direction:column;gap:13.5px;box-sizing:border-box}.wee-author-box__avatar{width:140px;height:160px;object-fit:cover;border:5px solid var(--wee-ab-accent,currentColor);box-sizing:border-box;display:block}.wee-author-box__body{display:flex;flex-direction:column;gap:13.5px;align-items:flex-start}.wee-author-box__name{margin:0;font-size:32px;line-height:1.2;font-weight:800;color:inherit}.wee-author-box__bio{margin:0;font-size:18px;line-height:1.8;color:inherit}.wee-author-box__btn{display:inline-block;padding:13.5px 27px;border:2px solid currentColor;color:inherit;text-decoration:none;font-size:18px;line-height:1.4}.wee-author-box__btn:hover{opacity:.8}.wee-comments{box-sizing:border-box}.wee-comments__title,.wee-comments .comment-reply-title{margin:0 0 20px;font-size:18px;line-height:1.8;font-weight:800;display:block}.wee-comments ol,.wee-comments ul{margin:0 0 30px;padding:0;list-style:none}.wee-comments .comment-body{margin:0 0 20px}.wee-comments form{display:flex;flex-direction:column;gap:16px}.wee-comments form p{margin:0;display:flex;flex-direction:column;gap:6px}.wee-comments label{font-weight:700}.wee-comments input[type=text],.wee-comments input[type=email],.wee-comments input[type=url],.wee-comments textarea{width:100%;box-sizing:border-box;padding:12px 14px;font:inherit;border:1px solid #cfcfd2;background:#fff;color:#1a191b}.wee-comments .submit{align-self:flex-start;padding:13.5px 27px;border:0;background:var(--wee-color-primary,#1dbe61);color:#fff;font:inherit;font-weight:800;cursor:pointer}.wee-post-nav{display:flex;justify-content:space-between;gap:30px}.wee-post-nav a{display:block;text-decoration:none;color:inherit;max-width:48%}.wee-post-nav__next{margin-left:auto;text-align:right}.wee-post-nav__label{display:block;font-size:14px;line-height:1.4;font-weight:700;color:var(--wee-color-primary,#1dbe61)}.wee-post-nav__title{margin:4px 0 0;font-size:18px;line-height:1.4;font-weight:800;color:inherit}/* wee-patch-869 wee-patch-873 */.wee-loop-pagination ul{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:40px 0 0;padding:0;list-style:none}.wee-loop-pagination li{margin:0;padding:0;list-style:none}.wee-loop-pagination .page-numbers{display:inline-flex;min-width:40px;height:40px;align-items:center;justify-content:center;padding:0 12px;border:1px solid var(--wee-color-line,#e3e6ec);border-radius:8px;color:inherit;text-decoration:none}.wee-loop-pagination .page-numbers.current{background:var(--wee-color-primary,#3b6cff);border-color:var(--wee-color-primary,#3b6cff);color:#fff}.wee-loop-pagination a.page-numbers:hover{background:var(--wee-color-surface,#f6f7f9)}</style>';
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
