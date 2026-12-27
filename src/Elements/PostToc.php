<?php
/**
 * Table of Contents: links to the headings of the post in scope. wee-patch-876.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class PostToc extends ThemeElement {

	public function type(): string {
		return 'post-toc';
	}

	public function label(): string {
		return __( 'Table of Contents', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Headings', 'wee-builder-pro' ) => array(
					'levels' => array( 1, __( 'Levels', 'wee-builder-pro' ) ),
				),
				__( 'Text', 'wee-builder-pro' ) => array(
					'fontSize' => array( 2, __( 'Size', 'wee-builder-pro' ) ),
					'lineHeight' => array( 2, __( 'Line height', 'wee-builder-pro' ) ),
					'fontWeight' => array( 2, __( 'Weight', 'wee-builder-pro' ) ),
					'subWeight' => array( 2, __( 'H3 weight', 'wee-builder-pro' ) ),
					'gap' => array( 2, __( 'Spacing', 'wee-builder-pro' ) ),
					'indent' => array( 2, __( 'H3 indent', 'wee-builder-pro' ) ),
					'color' => array( 1, '' ),
				),
			),
			array(),
			array(
				'levels' => array(
					'h2' => __( 'H2 only', 'wee-builder-pro' ),
					'h2h3' => __( 'H2 and H3', 'wee-builder-pro' ),
				),
			),
		);
	}

	protected function raw_schema(): array {
		return array(
			array(
				'key'     => 'levels',
				'label'   => __( 'Headings', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'h2'   => __( 'Heading 2 only', 'wee-builder-pro' ),
					'h2h3' => __( 'Heading 2 and 3', 'wee-builder-pro' ),
				),
				'default' => 'h2h3',
			),
			$this->css_number_field( 'fontSize', __( 'Text size', 'wee-builder-pro' ), 18, 8, 60, 1, 'px' ),
			$this->css_number_field( 'fontWeight', __( 'Weight', 'wee-builder-pro' ), 800, 100, 900, 100, '' ),
			$this->css_number_field( 'subWeight', __( 'Weight of heading 3 links', 'wee-builder-pro' ), 500, 100, 900, 100, '' ),
			$this->css_number_field( 'lineHeight', __( 'Line height', 'wee-builder-pro' ), 1.8, 1, 3, 0.1, '' ),
			$this->css_number_field( 'gap', __( 'Space between links', 'wee-builder-pro' ), 13.5, 0, 60, 0.5, 'px' ),
			$this->css_number_field( 'indent', __( 'Indent of heading 3 links', 'wee-builder-pro' ), 13.5, 0, 80, 0.5, 'px' ),
			array( 'key' => 'color', 'label' => __( 'Link colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$html = PostContent::body( $post );

		if ( '' === $html ) {
			return '';
		}

		$pattern = 'h2' === $this->string( $node, 'levels' ) ? '[2]' : '[23]';
		$items   = '';

		if ( preg_match_all( '#<h(' . $pattern . ')\b[^>]*\bid="([^"]+)"[^>]*>(.*?)</h\1>#is', $html, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $h ) {
				$items .= '<li class="wee-toc2__item wee-toc2__item--h' . (int) $h[1] . '"><a href="#' . esc_attr( $h[2] ) . '">' . esc_html( wp_strip_all_tags( $h[3] ) ) . '</a></li>';
			}
		}

		if ( '' === $items ) {
			return '';
		}

		return $this->css( $node ) . '<nav class="wee-toc2" aria-label="' . esc_attr__( 'Table of contents', 'wee-builder-pro' ) . '"><ol class="wee-toc2__list">' . $items . '</ol></nav>';
	}

	private function css( array $node ): string {
		$id = $this->css_id( $node );

		if ( '' === $id ) {
			return '';
		}

		$s   = '.wee-n-' . $id;
		$num = function ( string $key, string $fallback ) use ( $node ): string {
			$v = $this->css_num( $node, $key );

			return '' !== $v ? $v : $fallback;
		};
		$col = $this->css_col( $node, 'color' );
		$a   = 'display:inline;padding:0;border:0;text-decoration:none;font-size:' . $num( 'fontSize', '18' ) . 'px;line-height:' . $num( 'lineHeight', '1.8' ) . ';font-weight:' . $num( 'fontWeight', '800' ) . ';color:' . ( '' !== $col ? $col : 'var(--wee-color-primary,currentColor)' ) . ';';

		return '<style>' . $s . ' .wee-toc2__list{display:flex;flex-direction:column;gap:' . $num( 'gap', '13.5' ) . 'px;list-style:none;margin:0;padding:0}'
			. $s . ' .wee-toc2__item{margin:0;padding:0;list-style:none}'
			. $s . ' .wee-toc2__item a{' . $a . '}'
			. $s . ' .wee-toc2__item a:hover{text-decoration:underline}'
			. $s . ' .wee-toc2__item--h3{padding-left:' . $num( 'indent', '13.5' ) . 'px}'
			. $s . ' .wee-toc2__item--h3 a{font-weight:' . $num( 'subWeight', '500' ) . '}</style>';
	}

	public function placeholder( array $node ): string {
		return __( 'Table of Contents', 'wee-builder-pro' );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'fontSize', 'fontWeight', 'lineHeight', 'gap', 'subWeight', 'indent' );
	}
}
