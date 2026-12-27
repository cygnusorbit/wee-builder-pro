<?php
/**
 * Post Content: the content of the post in scope (any editor: Wee-Builder,
 * blocks or classic). wee-patch-876: typography settings and heading ids.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WeeBuilderPro\Templates\PostType;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class PostContent extends ThemeElement {

	/**
	 * Depth guard: a post's content must not contain a Post Content that
	 * shows the same post again.
	 */
	private static int $depth = 0;

	public function type(): string {
		return 'post-content';
	}

	public function label(): string {
		return __( 'Post Content', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'align' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Text', 'wee-builder-pro' ) => array(
					'fontSize' => array( 2, __( 'Size', 'wee-builder-pro' ) ),
					'lineHeight' => array( 2, __( 'Line height', 'wee-builder-pro' ) ),
					'fontWeight' => array( 2, __( 'Weight', 'wee-builder-pro' ) ),
					'blockGap' => array( 2, __( 'Paragraphs', 'wee-builder-pro' ) ),
				),
				__( 'Headings', 'wee-builder-pro' ) => array(
					'h2Size' => array( 2, __( 'H2 size', 'wee-builder-pro' ) ),
					'h3Size' => array( 2, __( 'H3 size', 'wee-builder-pro' ) ),
					'headingWeight' => array( 2, __( 'Weight', 'wee-builder-pro' ) ),
					'headingSpace' => array( 2, __( 'Space above', 'wee-builder-pro' ) ),
				),
				__( 'Colours', 'wee-builder-pro' ) => array(
					'textColor' => array( 1, __( 'Text', 'wee-builder-pro' ) ),
					'linkColor' => array( 1, __( 'Links', 'wee-builder-pro' ) ),
					'headingColor' => array( 1, __( 'Headings', 'wee-builder-pro' ) ),
				),
			),
			array(),
			array(),
		);
	}

	protected function raw_schema(): array {
		return array(
			$this->css_number_field( 'fontSize', __( 'Text size', 'wee-builder-pro' ), 0, 0, 80, 1, 'px' ),
			$this->css_number_field( 'lineHeight', __( 'Line height', 'wee-builder-pro' ), 0, 0, 4, 0.1, '' ),
			$this->css_number_field( 'fontWeight', __( 'Text weight', 'wee-builder-pro' ), 0, 0, 900, 100, '' ),
			array( 'key' => 'textColor', 'label' => __( 'Text colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
			array( 'key' => 'linkColor', 'label' => __( 'Link colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
			$this->css_number_field( 'blockGap', __( 'Space after paragraphs', 'wee-builder-pro' ), 0, 0, 120, 0.1, 'px' ),
			$this->css_number_field( 'h2Size', __( 'Heading 2 size', 'wee-builder-pro' ), 0, 0, 120, 1, 'px' ),
			$this->css_number_field( 'h3Size', __( 'Heading 3 size', 'wee-builder-pro' ), 0, 0, 120, 1, 'px' ),
			$this->css_number_field( 'headingWeight', __( 'Heading weight', 'wee-builder-pro' ), 0, 0, 900, 100, '' ),
			array( 'key' => 'headingColor', 'label' => __( 'Heading colour', 'wee-builder-pro' ), 'type' => 'color', 'default' => '' ),
			$this->css_number_field( 'headingSpace', __( 'Space above heading 2', 'wee-builder-pro' ), 0, 0, 200, 1, 'px' ),
		);
	}

	private function css( array $node ): string {
		$id = $this->css_id( $node );

		if ( '' === $id ) {
			return '';
		}

		$s    = '.wee-n-' . $id . '.wee-post-content';
		$base = '';
		$map  = array( 'fontSize' => array( 'font-size', 'px' ), 'lineHeight' => array( 'line-height', '' ), 'fontWeight' => array( 'font-weight', '' ) );

		foreach ( $map as $key => $def ) {
			$v = $this->css_num( $node, $key );

			if ( '' !== $v ) {
				$base .= $def[0] . ':' . $v . $def[1] . ';';
			}
		}

		$col = $this->css_col( $node, 'textColor' );
		$css = '' !== $col ? $base . 'color:' . $col . ';' : $base;
		$css = '' !== $css ? $s . '{' . $css . '}' : '';
		$col = $this->css_col( $node, 'linkColor' );
		$css .= '' !== $col ? $s . ' a{color:' . $col . ';text-decoration:none}' . $s . ' a:hover{text-decoration:underline}' : '';
		$gap = $this->css_num( $node, 'blockGap' );
		$css .= '' !== $gap ? $s . ' p{margin:10px 0 ' . $gap . 'px}' : '';
		$hw  = $this->css_num( $node, 'headingWeight' );
		$hc  = $this->css_col( $node, 'headingColor' );
		$hs  = $this->css_num( $node, 'headingSpace' );

		foreach ( array( 'h2' => 'h2Size', 'h3' => 'h3Size' ) as $tag => $key ) {
			$size = $this->css_num( $node, $key );
			$d    = '' !== $size ? 'font-size:' . $size . 'px;line-height:1.2;' : '';
			$d   .= '' !== $hw ? 'font-weight:' . $hw . ';' : '';
			$d   .= '' !== $hc ? 'color:' . $hc . ';' : '';

			if ( '' !== $hs ) {
				$top = 'h2' === $tag ? (float) $hs : round( (float) $hs * 0.75, 1 );
				$d  .= 'margin:' . $top . 'px 0 14px;';
			}

			$css .= '' !== $d ? $s . ' ' . $tag . '{' . $d . '}' : '';
		}

		return '' !== $css ? '<style>' . $css . '</style>' : '';
	}

	/**
	 * The filtered content of a post with an id on every h2-h4 (anchors, Table of Contents).
	 */
	public static function body( WP_Post $post ): string {
		if ( PostType::NAME === $post->post_type || self::$depth > 0 || post_password_required( $post ) ) {
			return '';
		}

		++self::$depth;

		// wee-patch-875: the template places meta and share itself, so the theme's tail stays off here.
		$theme_tail = array( 'WeeCore\\Options\\Parity\\Posts', 'f_single' );
		$tail_on    = is_callable( $theme_tail ) && false !== has_filter( 'the_content', $theme_tail );

		if ( $tail_on ) {
			remove_filter( 'the_content', $theme_tail, 15 );
		}

		try {
			$html = Scope::in_loop(
				$post,
				static function () use ( $post ) {
					/** This filter is documented in wp-includes/post-template.php */
					return (string) apply_filters( 'the_content', (string) $post->post_content );
				}
			);
		} finally {
			--self::$depth;

			if ( $tail_on ) {
				add_filter( 'the_content', $theme_tail, 15 );
			}
		}

		return self::add_ids( $html );
	}

	private static function add_ids( string $html ): string {
		$used = array();

		return (string) preg_replace_callback(
			'#<h([2-4])\b([^>]*)>(.*?)</h\1>#is',
			static function ( array $m ) use ( &$used ): string {
				if ( 1 === preg_match( '/\bid="([^"]+)"/i', $m[2], $i ) ) {
					$used[ $i[1] ] = true;

					return $m[0];
				}

				$base = sanitize_title( wp_strip_all_tags( $m[3] ) );
				$base = '' === $base ? 'section' : $base;
				$id   = $base;
				$n    = 2;

				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}

				$used[ $id ] = true;

				return '<h' . $m[1] . $m[2] . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</h' . $m[1] . '>';
			},
			$html
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post || PostType::NAME === $post->post_type || self::$depth > 0 ) {
			return '';
		}

		if ( post_password_required( $post ) ) {
			return '<div class="wee-post-content">' . get_the_password_form( $post ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
		}

		return $this->css( $node ) . '<div class="wee-post-content">' . self::body( $post ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Post Content', 'wee-builder-pro' );
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'fontSize', 'lineHeight', 'fontWeight', 'blockGap', 'h2Size', 'h3Size', 'headingWeight', 'headingSpace' );
	}
}
