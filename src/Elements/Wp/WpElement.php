<?php
/**
 * Base of the WordPress elements (category "WordPress"): Pages, Archives, Categories, Recent Posts ... wee-patch-877.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

use WeeBuilder\Elements\Core\WidgetBase;

abstract class WpElement extends WidgetBase {

	public function category(): string {
		return 'wordpress';
	}

	/**
	 * Title + title tag fields (every WordPress element has them).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	protected function head_fields( string $title = '' ): array {
		return array(
			$this->f_text( 'title', __( 'Title', 'wee-builder-pro' ), $title ),
			$this->f_select(
				'titleTag',
				__( 'Title tag', 'wee-builder-pro' ),
				array(
					'h2'  => 'H2',
					'h3'  => 'H3',
					'h4'  => 'H4',
					'h5'  => 'H5',
					'h6'  => 'H6',
					'div' => 'div',
					'p'   => 'p',
				),
				'h3'
			),
		);
	}

	/**
	 * List look fields: bullet style, spacing, link colour.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	protected function list_fields(): array {
		return array(
			$this->f_select(
				'listStyle',
				__( 'List style', 'wee-builder-pro' ),
				array(
					'none'    => __( 'None', 'wee-builder-pro' ),
					'disc'    => __( 'Bullets', 'wee-builder-pro' ),
					'decimal' => __( 'Numbers', 'wee-builder-pro' ),
				),
				'none'
			),
			$this->f_number( 'gap', __( 'Space between items', 'wee-builder-pro' ), 8, 0, 60, 'px' ),
			array( 'key' => 'linkColor', 'label' => __( 'Link colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
		);
	}

	/**
	 * Per-node style from the list settings, then the title and the body.
	 *
	 * @param array<string,mixed> $node  Node.
	 * @param string              $slug  Element slug (class suffix).
	 * @param string              $inner Body HTML (the <li> items when $list).
	 * @param bool                $list  Wrap the body in a <ul>.
	 */
	protected function shell( array $node, string $slug, string $inner, bool $list = true ): string {
		if ( '' === trim( $inner ) ) {
			return '';
		}

		$id  = isset( $node['id'] ) ? (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $node['id'] ) : '';
		$css = '';

		if ( '' !== $id && $list ) {
			$sel   = '.wee-n-' . $id;
			$style = $this->pick( $node, 'listStyle', array( 'none', 'disc', 'decimal' ) );
			$gap   = $this->int( $node, 'gap', 8, 0, 60 );
			$css   = $sel . ' .wee-wp__list{margin:0;padding:' . ( 'none' === $style ? '0' : '0 0 0 1.4em' ) . ';list-style:' . $style . '}'
				. $sel . ' .wee-wp__list li{margin:0 0 ' . $gap . 'px}'
				. $sel . ' .wee-wp__list li:last-child{margin-bottom:0}'
				. $sel . ' .wee-wp__list ul{margin:' . $gap . 'px 0 0;padding-left:1.2em;list-style:inherit}';
		}

		$color = $this->string( $node, 'linkColor' );

		if ( '' !== $id && 1 === preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([0-9., %]+\)|var\(--[a-z0-9-]+\))$/i', $color ) ) {
			$css .= '.wee-n-' . $id . ' a{color:' . $color . '}';
		}

		$title = $this->string( $node, 'title' );
		$tag   = $this->pick( $node, 'titleTag', array( 'h3', 'h2', 'h4', 'h5', 'h6', 'div', 'p' ) );
		$head  = '' === $title ? '' : '<' . $tag . ' class="wee-wp__title">' . esc_html( $title ) . '</' . $tag . '>';
		$body  = $list ? '<ul class="wee-wp__list">' . $inner . '</ul>' : $inner;

		return ( '' === $css ? '' : '<style>' . $css . '</style>' ) . '<div class="wee-wp wee-wp--' . esc_attr( $slug ) . '">' . $head . $body . '</div>';
	}

	/**
	 * Comma separated post ids -> clean "1,2,3".
	 */
	protected function ids( string $raw ): string {
		return implode( ',', array_filter( array_map( 'absint', explode( ',', $raw ) ) ) );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'listStyle', 'gap' );
	}
}
