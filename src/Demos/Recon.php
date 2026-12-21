<?php
/**
 * Recon to kit: turns the page trees captured by scripts/recon/extract.js (desktop, tablet, mobile) into a Wee-Builder kit.
 *
 * Output uses only Wee-Builder elements (container, column, heading, text, button, image) with per-device style
 * overrides, so every value stays editable in the builder. The kit is stored as a custom kit (Exchange::import).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Recon {

	private const WIDTHS = array(
		'1_1' => 1.0,
		'5_6' => 0.8333,
		'4_5' => 0.8,
		'3_4' => 0.75,
		'2_3' => 0.6667,
		'3_5' => 0.6,
		'1_2' => 0.5,
		'2_5' => 0.4,
		'1_3' => 0.3333,
		'1_4' => 0.25,
		'1_5' => 0.2,
		'1_6' => 0.1667,
	);

	private const LAYOUT_KEYS = array( 'display', 'flexDirection', 'justifyContent', 'alignItems', 'flexWrap', 'gap' );

	/** A box nested deeper than this is flattened: container + column + element must fit Tree::MAX_DEPTH (12). */
	private const MAX_BOX_DEPTH = 10;

	/** @var array<string,array<string,array<string,mixed>>> Other views indexed by path id. */
	private array $alt = array( 'tablet' => array(), 'mobile' => array() );

	/** @var array<string,int> */
	private array $count = array();

	/** @var array<string,int> */
	private array $colors = array();

	/**
	 * @param array<string,mixed> $views `desktop` (required), `tablet`, `mobile`: extract.js results.
	 * @return array<string,mixed>|\WP_Error Kit data, plus `stats`.
	 */
	public static function build( array $views, string $title, string $url = '' ): array|\WP_Error {
		$desktop = isset( $views['desktop'] ) && is_array( $views['desktop'] ) ? $views['desktop'] : array();

		if ( empty( $desktop['root'] ) || ! is_array( $desktop['root'] ) ) {
			return new \WP_Error( 'wee_recon_input', __( 'The desktop capture has no page tree.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$self = new self();

		foreach ( array( 'tablet', 'mobile' ) as $view ) {
			if ( isset( $views[ $view ]['root'] ) && is_array( $views[ $view ]['root'] ) ) {
				$self->index( $views[ $view ]['root'], $view );
			}
		}

		$sections = array();
		$tpl      = array();

		foreach ( $self->top_level( $desktop['root'] ) as $node ) {
			if ( in_array( $node['tag'] ?? '', array( 'header', 'footer' ), true ) ) {
				$tpl[ $node['tag'] ] = $node;
				continue;
			}

			$sections[] = 'box' === ( $node['k'] ?? '' ) ? $self->container( $node, true ) : $self->wrap( array( $node ) );
		}

		if ( array() === $sections ) {
			return new \WP_Error( 'wee_recon_empty', __( 'Nothing was found to rebuild: the page tree has no visible content.', 'wee-builder-pro' ), array( 'status' => 422 ) );
		}

		$templates = array();
		foreach ( $tpl as $type => $node ) {
			$templates[] = array(
				'title' => ucfirst( $type ),
				'type'  => $type,
				'tree'  => array( 'version' => 1, 'root' => array( $self->container( $node, true ) ) ),
			);
		}

		$theme = isset( $desktop['theme'] ) && is_array( $desktop['theme'] ) ? $desktop['theme'] : array();
		$kit   = array(
			'title'       => $title,
			'category'    => 'Recon',
			'description' => '' !== $url ? sprintf( 'Rebuilt from %s', esc_url_raw( $url ) ) : 'Rebuilt from a recon capture',
			'tokens'      => $self->tokens( $theme ),
			'pages'       => array(
				array(
					'key'   => 'home',
					'title' => isset( $desktop['title'] ) && is_string( $desktop['title'] ) && '' !== $desktop['title'] ? $desktop['title'] : $title,
					'front' => true,
					'tree'  => array( 'version' => 1, 'root' => $sections ),
				),
			),
			'templates'   => $templates,
		);

		$kit['stats'] = array(
			'elements'  => $self->count,
			'sections'  => count( $sections ),
			'templates' => count( $templates ),
			'views'     => array_values( array_filter( array( 'desktop', isset( $views['tablet']['root'] ) ? 'tablet' : '', isset( $views['mobile']['root'] ) ? 'mobile' : '' ) ) ),
		);

		return $kit;
	}

	/**
	 * Children of body, with <main> unwrapped.
	 *
	 * @param array<string,mixed> $root Body node.
	 * @return array<int,array<string,mixed>>
	 */
	private function top_level( array $root ): array {
		$out = array();
		$this->descend( $this->visible( $root ), $out, 0 );

		return $out;
	}

	/**
	 * Walks through plain wrapper boxes to the page landmarks (header, main, footer) and the sections.
	 *
	 * @param array<int,array<string,mixed>> $kids  Children.
	 * @param array<int,array<string,mixed>> $out   Collected top-level nodes.
	 * @param int                            $level Wrapper levels walked so far.
	 */
	private function descend( array $kids, array &$out, int $level ): void {
		foreach ( $kids as $c ) {
			$tag = $c['tag'] ?? '';

			if ( 'main' === $tag ) {
				$inner = $this->visible( $c );

				while ( 1 === count( $inner ) && 'box' === ( $inner[0]['k'] ?? '' ) && ! in_array( $inner[0]['tag'] ?? '', array( 'section', 'article', 'nav', 'aside' ), true ) && ! $this->visual( $inner[0] ) ) {
					$inner = $this->visible( $inner[0] );
				}

				foreach ( $inner as $m ) {
					$out[] = $m;
				}
				continue;
			}

			if ( $level < 3 && 'box' === ( $c['k'] ?? '' ) && ! in_array( $tag, array( 'header', 'footer', 'section', 'nav', 'aside', 'article' ), true ) && $this->has_landmark( $c ) ) {
				$this->descend( $this->visible( $c ), $out, $level + 1 );
				continue;
			}

			$out[] = $c;
		}
	}

	/**
	 * @param array<string,mixed> $n Node.
	 */
	private function has_landmark( array $n ): bool {
		foreach ( $this->visible( $n ) as $c ) {
			if ( in_array( $c['tag'] ?? '', array( 'header', 'main', 'footer' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Has a look of its own (background, spacing, border, shadow), so it must stay a container.
	 *
	 * @param array<string,mixed> $n Node.
	 */
	private function visual( array $n ): bool {
		foreach ( array( 'backgroundColor', 'backgroundImage', 'padding', 'borderTop', 'borderBottom', 'boxShadow', 'minHeight' ) as $key ) {
			if ( ! empty( $n['s'][ $key ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param array<string,mixed> $node Node.
	 */
	private function index( array $node, string $view ): void {
		if ( isset( $node['p'] ) ) {
			$this->alt[ $view ][ (string) $node['p'] ] = $node;
		}

		foreach ( (array) ( $node['c'] ?? array() ) as $c ) {
			if ( is_array( $c ) ) {
				$this->index( $c, $view );
			}
		}
	}

	/**
	 * A box: container with columns.
	 *
	 * @param array<string,mixed> $n Node.
	 * @return array<string,mixed>
	 */
	private function container( array $n, bool $section = false, int $depth = 1 ): array {
		$kids = $this->visible( $n );
		$row  = $this->is_row( $kids );
		$cols = array();

		$scroll = ! empty( $n['s']['overflow'] ) && 'nowrap' === ( $n['s']['flexWrap'] ?? '' );
		if ( $row ) {
			foreach ( $kids as $k ) {
				$cstyle = $this->style_of( $k, array() );
				if ( $scroll ) {
					$cstyle['desktop']['flexShrink'] = '0';
				}
				$cols[] = $this->column(
					$this->widths( $k, $n ),
					$cstyle,
					'box' === $k['k'] ? $this->nodes( $this->visible( $k ), $depth + 2 ) : $this->nodes( array( $k ), $depth + 2 )
				);
			}
		} else {
			$flow = array();
			if ( 'flex' === ( $n['s']['display'] ?? '' ) ) {
				foreach ( array( 'display', 'flexDirection', 'justifyContent', 'alignItems', 'flexWrap', 'gap' ) as $key ) {
					if ( isset( $n['s'][ $key ] ) ) {
						$flow[ $key ] = $n['s'][ $key ];
					}
				}
				$flow['flexDirection'] = $flow['flexDirection'] ?? 'row';
			}
			$cols[] = $this->column( array( '1_1', '1_1', '1_1' ), array( 'desktop' => $flow ), $this->nodes( $kids, $depth + 2 ) );
		}

		$style = $this->style_of( $n, $scroll ? array_values( array_diff( self::LAYOUT_KEYS, array( 'flexWrap' ) ) ) : self::LAYOUT_KEYS );
		$gap   = $row ? (int) round( (float) ( $n['s']['gap'] ?? 0 ) ) : 0;
		$this->count['container'] = ( $this->count['container'] ?? 0 ) + 1;

		return array(
			'type'     => 'container',
			'content'  => array( 'tag' => $section && in_array( $n['tag'] ?? '', array( 'section', 'header', 'footer', 'main' ), true ) ? $n['tag'] : 'div', 'contentWidth' => 'full', 'columnGap' => $gap, 'rowGap' => 0 ),
			'style'    => $style,
			'children' => $cols,
		);
	}

	/**
	 * @param array<int,array<string,mixed>> $nodes Nodes.
	 * @return array<string,mixed>
	 */
	private function wrap( array $nodes ): array {
		$this->count['container'] = ( $this->count['container'] ?? 0 ) + 1;

		return array(
			'type'     => 'container',
			'content'  => array( 'tag' => 'section', 'contentWidth' => 'full', 'columnGap' => 0, 'rowGap' => 0 ),
			'style'    => array( 'desktop' => array() ),
			'children' => array( $this->column( array( '1_1', '1_1', '1_1' ), array( 'desktop' => array() ), $this->nodes( $nodes, 3 ) ) ),
		);
	}

	/**
	 * @param array<int,string>              $w     Desktop, tablet, mobile width keys.
	 * @param array<string,array<string,mixed>> $style Device styles.
	 * @param array<int,array<string,mixed>> $kids  Child nodes.
	 * @return array<string,mixed>
	 */
	private function column( array $w, array $style, array $kids ): array {
		$this->count['column'] = ( $this->count['column'] ?? 0 ) + 1;

		return array(
			'type'     => 'column',
			'content'  => array( 'width' => $w[0], 'widthTablet' => $w[1], 'widthMobile' => $w[2], 'verticalAlign' => 'start' ),
			'style'    => $style,
			'children' => $kids,
		);
	}

	/**
	 * Margin and padding (top, bottom) of a hoisted box go onto its first and last element.
	 *
	 * @param array<int,array<string,mixed>> $sub Elements handed over.
	 * @param array<string,mixed>            $k   The hoisted box.
	 */
	private function hoist_edges( array &$sub, array $k ): void {
		if ( array() === $sub ) {
			return;
		}
		$edge = static function ( $v ): float {
			return is_array( $v ) ? 0.0 : (float) $v;
		};
		$top = 0.0;
		$bot = 0.0;
		// Margins, stacking boxes only: padding and row boxes overshoot.
		if ( 'flex' === ( $k['s']['display'] ?? '' ) && ! in_array( $k['s']['flexDirection'] ?? 'row', array( 'column', 'column-reverse' ), true ) ) {
			return;
		}
		foreach ( array( 'margin' ) as $prop ) {
			$top += $edge( $k['s'][ $prop ]['top'] ?? 0 );
			$bot += $edge( $k['s'][ $prop ]['bottom'] ?? 0 );
		}
		$last = count( $sub ) - 1;
		foreach ( array( array( 0, 'top', $top ), array( $last, 'bottom', $bot ) ) as $row ) {
			if ( $row[2] <= 0 ) {
				continue;
			}
			$m = (array) ( $sub[ $row[0] ]['style']['desktop']['margin'] ?? array( 'top' => '0px', 'right' => '0px', 'bottom' => '0px', 'left' => '0px' ) );
			$m[ $row[1] ] = round( (float) $m[ $row[1] ] + $row[2] ) . 'px';
			$sub[ $row[0] ]['style']['desktop']['margin'] = $m;
		}
	}

	/** Gap of a hoisted flex-column box, applied as bottom margin to the elements it handed over. */
	private float $hoist_gap = 0.0;

	/**
	 * @param array<string,mixed> $el Element node.
	 * @return array<string,mixed>
	 */
	private function with_gap( array $el ): array {
		if ( $this->hoist_gap > 0 ) {
			$m = (array) ( $el['style']['desktop']['margin'] ?? array( 'top' => '0px', 'right' => '0px', 'bottom' => '0px', 'left' => '0px' ) );
			$m['bottom'] = round( $this->hoist_gap ) . 'px';
			$el['style']['desktop']['margin'] = $m;
		}

		return $el;
	}

	/**
	 * A flex row made only of text leaves (tick + label) as one flex text element, for boxes past the depth budget.
	 *
	 * @param array<string,mixed> $k Box node.
	 * @return array<string,mixed>|null
	 */
	private function merge_flex_row( array $k ): ?array {
		$kids = $this->visible( $k );
		if ( 'flex' !== ( $k['s']['display'] ?? '' ) || count( $kids ) < 2 || count( $kids ) > 4 ) {
			return null;
		}
		if ( in_array( $k['s']['flexDirection'] ?? 'row', array( 'column', 'column-reverse' ), true ) ) {
			return null;
		}

		$html = '';
		foreach ( $kids as $c ) {
			if ( 'text' !== ( $c['k'] ?? '' ) ) {
				return null;
			}
			$inner = preg_replace( '#^\s*<p[^>]*>|</p>\s*$#i', '', (string) ( $c['h'] ?? '' ) );
			$css   = '';
			foreach ( array( 'color' => 'color', 'fontSize' => 'font-size', 'fontWeight' => 'font-weight', 'lineHeight' => 'line-height' ) as $key => $prop ) {
				if ( ! empty( $c['s'][ $key ] ) && is_string( $c['s'][ $key ] ) ) {
					$css .= $prop . ':' . esc_attr( $c['s'][ $key ] ) . ';';
				}
			}
			$html .= '<span style="' . $css . '">' . $inner . '</span>';
		}

		$flow = array();
		foreach ( array( 'display', 'flexDirection', 'justifyContent', 'alignItems', 'flexWrap', 'gap', 'fontSize', 'color', 'padding', 'borderTop', 'borderBottom', 'backgroundColor', 'borderRadius', 'lineHeight' ) as $key ) {
			if ( isset( $k['s'][ $key ] ) ) {
				$flow[ $key ] = $k['s'][ $key ];
			}
		}
		$flow['flexDirection'] = $flow['flexDirection'] ?? 'row';
		$flow['margin']        = $k['s']['margin'] ?? array( 'top' => '0px', 'right' => '0px', 'bottom' => '0px', 'left' => '0px' );

		$this->count['text'] = ( $this->count['text'] ?? 0 ) + 1;

		return array( 'type' => 'text', 'content' => array( 'html' => $html ), 'style' => array( 'desktop' => $flow ) );
	}

	/**
	 * @param array<int,array<string,mixed>> $kids Source nodes.
	 * @return array<int,array<string,mixed>>
	 */
	private function nodes( array $kids, int $depth = 3 ): array {
		$out = array();

		foreach ( $kids as $k ) {
			$kind = $k['k'] ?? 'box';
			$type = array( 'heading' => 'heading', 'text' => 'text', 'button' => 'button', 'image' => 'image' )[ $kind ] ?? '';

			if ( '' === $type ) {
				// A wrapper with no style of its own, or one below the depth budget (Tree::MAX_DEPTH is 12), hands its children to this column.
				if ( $depth > self::MAX_BOX_DEPTH && ( $merged = $this->merge_flex_row( $k ) ) ) {
					$out[] = $this->with_gap( $merged );
					continue;
				}

				if ( array() === ( $k['s'] ?? array() ) || $depth > self::MAX_BOX_DEPTH ) {
					$saved = $this->hoist_gap;
					$gap   = (float) ( $k['s']['gap'] ?? 0 );
					$col   = 'flex' === ( $k['s']['display'] ?? '' ) && in_array( $k['s']['flexDirection'] ?? '', array( 'column', 'column-reverse' ), true );
					$this->hoist_gap = $col && $gap > 0 ? $gap : 0.0;
					$sub = $this->nodes( $this->visible( $k ), $depth );
					$this->hoist_gap = $saved;
					$this->hoist_edges( $sub, $k );
					$out = array_merge( $out, $sub );
					continue;
				}

				$out[] = $this->container( $k, false, $depth );
				continue;
			}

			$content = array();
			if ( 'heading' === $type ) {
				$content = array( 'text' => esc_html( (string) ( $k['t'] ?? '' ) ), 'level' => (string) ( $k['lv'] ?? '2' ) );
				if ( ! empty( $k['href'] ) ) {
					$content['url'] = (string) $k['href'];
				}
			} elseif ( 'text' === $type ) {
				$content = array( 'html' => (string) ( $k['h'] ?? '' ) );
			} elseif ( 'button' === $type ) {
				$content = array( 'text' => (string) ( $k['t'] ?? '' ), 'url' => (string) ( $k['href'] ?? '#' ) );
			} else {
				if ( empty( $k['src'] ) ) {
					continue;
				}
				$content = array( 'image' => array( 'id' => 0, 'url' => (string) $k['src'], 'alt' => (string) ( $k['alt'] ?? '' ) ) );
			}

			$style = $this->style_of( $k, self::LAYOUT_KEYS );
			if ( 'image' === $type ) {
				$style['desktop']['width']    = '100%';
				$style['desktop']['maxWidth'] = (int) ( $k['r'][2] ?? 0 ) . 'px';
				$style['desktop']['height']   = 'auto';
				// Reserve the height: lazy-loaded images must not collapse to 0px.
				// Natural ratio only when it matches the displayed box (within 5%); cropped images keep the box ratio.
				$iw = (float) ( $k['r'][2] ?? 0 );
				$ih = (float) ( $k['r'][3] ?? 0 );
				$nw = (float) ( $k['nw'] ?? 0 );
				$nh = (float) ( $k['nh'] ?? 0 );
				if ( $nw > 0 && $nh > 0 && $ih > 0 && $iw > 0 && abs( ( $nw / $nh ) - ( $iw / $ih ) ) <= 0.05 * ( $iw / $ih ) ) {
					$iw = $nw;
					$ih = $nh;
				}
				// A box with no height was hidden or collapsed in the source: keep it collapsed.
				if ( $iw > 0 && $ih > 0 ) {
					$style['desktop']['aspectRatio'] = round( $iw, 2 ) . ' / ' . round( $ih, 2 );
				}
				// per-view image box: width and ratio as the source shows them at this width.
				foreach ( array( 'tablet', 'mobile' ) as $view ) {
					$o = $this->alt[ $view ][ (string) ( $k['p'] ?? '' ) ] ?? null;
					if ( ! is_array( $o ) || ! empty( $o['hid'] ) ) {
						continue;
					}
					$vw = (float) ( $o['r'][2] ?? 0 );
					$vh = (float) ( $o['r'][3] ?? 0 );
					if ( $vw > 0 && $vh > 0 ) {
						$style[ $view ]['maxWidth']    = round( $vw ) . 'px';
						$style[ $view ]['aspectRatio'] = round( $vw, 2 ) . ' / ' . round( $vh, 2 );
					}
				}
			}

			$this->count[ $type ] = ( $this->count[ $type ] ?? 0 ) + 1;
			$out[] = $this->with_gap( array( 'type' => $type, 'content' => $content, 'style' => $style ) );
		}

		return $out;
	}

	/**
	 * Desktop style plus tablet / mobile overrides (only the keys that differ).
	 *
	 * @param array<string,mixed> $n    Node.
	 * @param array<int,string>   $drop Keys to leave out.
	 * @return array<string,array<string,mixed>>
	 */
	private function style_of( array $n, array $drop ): array {
		$base = array_diff_key( (array) ( $n['s'] ?? array() ), array_flip( $drop ) );

		foreach ( array( 'color', 'backgroundColor' ) as $key ) {
			if ( isset( $base[ $key ] ) && is_string( $base[ $key ] ) ) {
				$this->colors[ $base[ $key ] ] = ( $this->colors[ $base[ $key ] ] ?? 0 ) + 1;
			}
		}

		$out = array( 'desktop' => $base );

		foreach ( array( 'tablet', 'mobile' ) as $view ) {
			$o = $this->alt[ $view ][ (string) ( $n['p'] ?? '' ) ] ?? null;
			if ( ! is_array( $o ) ) {
				continue;
			}
			if ( ! empty( $o['hid'] ) ) {
				$out[ $view ] = array( 'display' => 'none' );
				continue;
			}
			$diff = array();
			foreach ( array_diff_key( (array) ( $o['s'] ?? array() ), array_flip( $drop ) ) as $key => $val ) {
				if ( ! array_key_exists( $key, $base ) || $base[ $key ] !== $val ) {
					$diff[ $key ] = $val;
				}
			}
			// A desktop value that is gone at this width must be reset, not just left out of the diff.
			$zero = array( 'top' => '0px', 'right' => '0px', 'bottom' => '0px', 'left' => '0px' );
			foreach ( array( 'margin' => $zero, 'padding' => $zero, 'maxWidth' => 'none', 'minHeight' => '0px' ) as $key => $reset ) {
				if ( array_key_exists( $key, $base ) && ! array_key_exists( $key, (array) ( $o['s'] ?? array() ) ) && ! array_key_exists( $key, array_flip( $drop ) ) ) {
					$diff[ $key ] = $reset;
				}
			}
			if ( is_string( $base['width'] ?? null ) && 0 === strpos( $base['width'], 'calc(100% -' ) && ! array_key_exists( 'width', (array) ( $o['s'] ?? array() ) ) ) {
				$diff['width'] = '100%';
			}
			if ( array() !== $diff ) {
				$out[ $view ] = $diff;
			}
		}

		return $out;
	}

	/**
	 * @param array<string,mixed> $n Node.
	 * @return array<int,array<string,mixed>>
	 */
	private function visible( array $n ): array {
		return array_values( array_filter( (array) ( $n['c'] ?? array() ), static fn( $c ) => is_array( $c ) && empty( $c['hid'] ) ) );
	}

	/**
	 * Children sit side by side when they all share a vertical band.
	 *
	 * @param array<int,array<string,mixed>> $kids Children.
	 */
	private function is_row( array $kids ): bool {
		if ( count( $kids ) < 2 || count( $kids ) > 6 ) {
			return false;
		}

		$top = PHP_INT_MIN;
		$bot = PHP_INT_MAX;

		foreach ( $kids as $k ) {
			$r = $k['r'] ?? array( 0, 0, 0, 0 );
			if ( $r[2] < 24 || $r[3] < 8 ) {
				return false;
			}
			$top = max( $top, $r[1] );
			$bot = min( $bot, $r[1] + $r[3] );
		}

		return $bot - $top > 8;
	}

	/**
	 * Column width keys (desktop, tablet, mobile) for one child of a row.
	 *
	 * @param array<string,mixed> $k Child.
	 * @param array<string,mixed> $n Parent.
	 * @return array<int,string>
	 */
	private function widths( array $k, array $n ): array {
		$out = array( $this->snap( (float) ( $k['r'][2] ?? 0 ), $n ) );

		foreach ( array( 'tablet', 'mobile' ) as $view ) {
			$ak = $this->alt[ $view ][ (string) ( $k['p'] ?? '' ) ] ?? null;
			$an = $this->alt[ $view ][ (string) ( $n['p'] ?? '' ) ] ?? null;
			$out[] = is_array( $ak ) && is_array( $an ) ? $this->snap( (float) ( $ak['r'][2] ?? 0 ), $an ) : $out[0];
		}

		return $out;
	}

	/**
	 * @param array<string,mixed> $parent Parent node.
	 */
	private function snap( float $w, array $parent ): string {
		$pw = (float) ( $parent['r'][2] ?? 0 );
		$pad = $parent['s']['padding'] ?? array();
		$pw -= (float) ( $pad['left'] ?? 0 ) + (float) ( $pad['right'] ?? 0 );

		if ( $pw <= 0 || $w <= 0 ) {
			return '1_1';
		}

		// Builder columns are flex-basis calc(f * (W + gap) - gap), so f = (w + gap) / (W + gap).
		$cgap  = (float) ( $parent['s']['gap'] ?? 0 );
		$ratio = min( 1.0, ( $w + $cgap ) / ( $pw + $cgap ) );
		$best  = '1_1';
		$gap   = 9.0;

		foreach ( self::WIDTHS as $key => $val ) {
			if ( abs( $val - $ratio ) < $gap ) {
				$gap  = abs( $val - $ratio );
				$best = $key;
			}
		}

		return $best;
	}

	/**
	 * Colour tokens from the page: background, text and the most used other colours.
	 *
	 * @param array<string,mixed> $theme Body colours and font.
	 * @return array<string,mixed>
	 */
	private function tokens( array $theme ): array {
		$hex = static function ( string $c ): string {
			if ( 1 === preg_match( '/rgba?\(\s*(\d+)[ ,]+(\d+)[ ,]+(\d+)/', $c, $m ) ) {
				return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
			}
			return '';
		};
		$list = array();
		$seen = array();
		$add  = static function ( string $slug, string $name, string $value ) use ( &$list, &$seen ): void {
			if ( '' !== $value && ! isset( $seen[ $value ] ) ) {
				$seen[ $value ] = true;
				$list[]         = array( 'slug' => $slug, 'name' => $name, 'value' => $value, 'dark' => $value );
			}
		};

		$add( 'bg', 'Background', $hex( (string) ( $theme['bg'] ?? '' ) ) );
		$add( 'text', 'Text', $hex( (string) ( $theme['color'] ?? '' ) ) );

		arsort( $this->colors );
		$i = 1;
		foreach ( array_keys( $this->colors ) as $c ) {
			if ( $i > 6 ) {
				break;
			}
			$h = $hex( (string) $c );
			if ( '' !== $h && ! isset( $seen[ $h ] ) ) {
				$add( 'c' . $i, 'Colour ' . $i, $h );
				++$i;
			}
		}

		return array( 'colors' => $list );
	}
}
