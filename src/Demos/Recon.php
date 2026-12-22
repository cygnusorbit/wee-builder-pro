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

	/**
	 * Styled boxes hoisted by the depth budget (debug report).
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private array $hoisted = array();

	/** @var array<int,array<string,mixed>> Source box and text per section leaf, in kit order (for the engine's measuring loop). */
	private array $leaf_src = array();

	/** @var array<int,array<string,mixed>> Source box per container and column, in kit order (for the engine's measuring loop). */
	private array $box_src = array();

	/** @var int Running container and column number. */
	private int $box_i = 0;

	/** @var array<string,float> Source page height per view (d, tb, mb). */
	private array $doc_h = array();

	/** @var float Width of the captured page (desktop). */
	private float $page_w = 0.0;

	/** @var int */
	private int $icon_hit = 0;

	/** @var array<string,bool> */
	private array $icon_miss = array();

	/**
	 * Ancestors of the box being built (debug report).
	 *
	 * @var array<int,string>
	 */
	private array $stack = array();

	/** @var array<string,int> */
	private array $colors = array();

	/**
	 * @param array<string,mixed> $views `desktop` (required), `tablet`, `mobile`: extract.js results.
	 * @return array<string,mixed>|\WP_Error Kit data, plus `stats`.
	 */
	public static function build( array $views, string $title, string $url = '', array $fix = array() ): array|\WP_Error {
		$desktop = isset( $views['desktop'] ) && is_array( $views['desktop'] ) ? $views['desktop'] : array();

		if ( empty( $desktop['root'] ) || ! is_array( $desktop['root'] ) ) {
			return new \WP_Error( 'wee_recon_input', __( 'The desktop capture has no page tree.', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$self = new self();
		$self->page_w = (float) ( $desktop['root']['r'][2] ?? 0 );
		$self->doc_h  = array( 'd' => (float) ( $desktop['root']['r'][3] ?? 0 ) );

		foreach ( array( 'tablet', 'mobile' ) as $view ) {
			if ( isset( $views[ $view ]['root'] ) && is_array( $views[ $view ]['root'] ) ) {
				$self->index( $self->normalise( $views[ $view ]['root'] ), $view );
				$self->doc_h[ 'tablet' === $view ? 'tb' : 'mb' ] = (float) ( $views[ $view ]['root']['r'][3] ?? 0 );
			}
		}

		$sections = array();
		$tpl      = array();
		$pre      = array(); // boxes above the header (an announcement bar) belong to the header.
		$seen     = array();

		foreach ( $self->top_level( $self->normalise( $desktop['root'] ) ) as $node ) {
			if ( in_array( $node['tag'] ?? '', array( 'header', 'footer' ), true ) ) {
				if ( 'header' === $node['tag'] && ! isset( $tpl['header'] ) && array() !== $sections && $self->above_header( $seen, $node ) ) {
					$pre      = $sections;
					$sections = array();
					$seen     = array();
				}
				$tpl[ $node['tag'] ] = $node;
				continue;
			}

			$seen[]     = $node;
			$sections[] = 'box' === ( $node['k'] ?? '' ) ? $self->container( $node, true ) : $self->wrap( array( $node ) );
		}

		foreach ( $sections as $si => $sec ) {
			$sections[ $si ]['_src'] = array( 'top' => true ) + (array) ( $sec['_src'] ?? array() );
		}

		if ( array() === $sections ) {
			return new \WP_Error( 'wee_recon_empty', __( 'Nothing was found to rebuild: the page tree has no visible content.', 'wee-builder-pro' ), array( 'status' => 422 ) );
		}

		$templates = array();
		foreach ( $tpl as $type => $node ) {
			$templates[] = array(
				'title' => ucfirst( $type ),
				'type'  => $type,
				'tree'  => array( 'version' => 1, 'root' => array_merge( 'header' === $type ? $pre : array(), array( $self->container( $node, true ) ) ) ),
			);
		}

		$theme = isset( $desktop['theme'] ) && is_array( $desktop['theme'] ) ? $desktop['theme'] : array();
		foreach ( $sections as $si => $sec ) {
			if ( empty( $sec['style']['desktop']['backgroundColor'] ) && ! empty( $theme['bg'] ) && is_string( $theme['bg'] ) ) {
				$sections[ $si ]['style']['desktop']['backgroundColor'] = $theme['bg'];
			}
			if ( empty( $sec['style']['desktop']['color'] ) && ! empty( $theme['color'] ) && is_string( $theme['color'] ) ) {
				$sections[ $si ]['style']['desktop']['color'] = $theme['color'];
			}
		}
		$leaf = 0;
		$self->refine( $sections, $fix, $leaf );
		$self->strip_src( $sections );
		foreach ( $templates as $ti => $t ) {
			$root = (array) $t['tree']['root'];
			$self->strip_src( $root );
			$templates[ $ti ]['tree']['root'] = $root;
		}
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
			'leaves'    => $leaf,
			'leaf_src'  => $self->leaf_src,
			'box_src'   => $self->box_src,
			'doc_src'   => $self->doc_h,
			'templates' => count( $templates ),
			'hoisted'   => count( $self->hoisted ),
			'icons_named'   => $self->icon_hit,
			'icons_missing' => array_slice( array_keys( $self->icon_miss ), 0, 30 ),
			'hoisted_sample' => array_slice( array_merge( array_values( array_filter( $self->hoisted, static fn( $h ) => 'grid' === $h['display'] || $h['kids'] >= 8 ) ), $self->hoisted ), 0, 15 ),
			'views'     => array_values( array_filter( array( 'desktop', isset( $views['tablet']['root'] ) ? 'tablet' : '', isset( $views['mobile']['root'] ) ? 'mobile' : '' ) ) ),
		);

		return $kit;
	}

	/**
	 * Are these boxes all above the header and small enough to be part of it (an announcement bar)?
	 *
	 * @param array<int,array<string,mixed>> $nodes  Boxes met before the header.
	 * @param array<string,mixed>            $header The header box.
	 */
	private function above_header( array $nodes, array $header ): bool {
		$top = (float) ( $header['r'][1] ?? 0 );
		$sum = 0.0;
		foreach ( $nodes as $n ) {
			$r = (array) ( $n['r'] ?? array() );
			if ( count( $r ) < 4 || (float) $r[1] + (float) $r[3] > $top + 2 ) {
				return false;
			}
			$sum += (float) $r[3];
		}

		return $sum <= 400;
	}

	/**
	 * Source box of a node for the measuring loop: rectangle per view, vertical padding, and (optionally) how many lines its children make.
	 *
	 * @param array<string,mixed> $n     Source node.
	 * @param bool                $lines Count the lines of its children.
	 * @return array<string,mixed>
	 */
	private function src_box( array $n, bool $lines = false ): array {
		$p    = (string) ( $n['p'] ?? '' );
		$rect = static function ( $r ): array {
			return is_array( $r ) && count( $r ) >= 4 ? array( (int) round( (float) $r[0] ), (int) round( (float) $r[1] ), (int) round( (float) $r[2] ), (int) round( (float) $r[3] ) ) : array();
		};
		$pad = is_array( $n['s']['padding'] ?? null ) ? $n['s']['padding'] : array();
		$out = array(
			'd'  => $rect( $n['r'] ?? null ),
			'pb' => (int) round( (float) ( $pad['top'] ?? 0 ) + (float) ( $pad['bottom'] ?? 0 ) ),
		);
		foreach ( array( 'tb' => 'tablet', 'mb' => 'mobile' ) as $key => $view ) {
			$r = $rect( $this->alt[ $view ][ $p ]['r'] ?? null );
			if ( array() !== $r ) {
				$out[ $key ] = $r;
			}
		}
		if ( $lines ) {
			$kids = $this->visible( $n );
			$l    = array( 'd' => $this->line_count( array_map( static fn( $kid ) => $kid['r'] ?? array(), $kids ) ) );
			foreach ( array( 'tb' => 'tablet', 'mb' => 'mobile' ) as $key => $view ) {
				$rs = array();
				foreach ( $kids as $kid ) {
					$a = $this->alt[ $view ][ (string) ( $kid['p'] ?? '' ) ]['r'] ?? null;
					if ( is_array( $a ) ) {
						$rs[] = $a;
					}
				}
				if ( array() !== $rs && count( $rs ) === count( $kids ) ) {
					$l[ $key ] = $this->line_count( $rs );
				}
			}
			$out['l'] = $l;
		}

		return $out;
	}

	/**
	 * Number of lines a row of boxes makes (a box starts a new line when it begins below the bottom of the line before it).
	 * The page-side counter in Browser::BOXES uses the same rule.
	 *
	 * @param array<int,mixed> $rects Rectangles [x, y, w, h].
	 */
	private function line_count( array $rects ): int {
		$r = array();
		foreach ( $rects as $a ) {
			if ( is_array( $a ) && count( $a ) >= 4 && (float) $a[2] > 0 && (float) $a[3] > 0 ) {
				$r[] = array( (float) $a[1], (float) $a[3] );
			}
		}
		usort( $r, static fn( $x, $y ) => $x[0] <=> $y[0] );
		$n      = 0;
		$bottom = -1.0e9;
		foreach ( $r as $b ) {
			if ( $b[0] >= $bottom - 1 ) {
				++$n;
				$bottom = $b[0] + $b[1];
			} elseif ( $b[0] + $b[1] > $bottom ) {
				$bottom = $b[0] + $b[1];
			}
		}

		return $n;
	}

	/**
	 * Remove the measuring data from a tree.
	 *
	 * @param array<int,array<string,mixed>> $nodes Nodes.
	 */
	private function strip_src( array &$nodes ): void {
		foreach ( $nodes as &$n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			unset( $n['_src'] );
			if ( ! empty( $n['children'] ) && is_array( $n['children'] ) ) {
				$this->strip_src( $n['children'] );
			}
		}
		unset( $n );
	}

	/**
	 * Engine refine: applies measured corrections to the n-th text, heading or button (document order).
	 *
	 * @param array<int,array<string,mixed>> $nodes Nodes.
	 * @param array<string,mixed>            $fix   Leaf number => view => { w, mt }.
	 * @param int                            $i     Running leaf number.
	 */
	private function refine( array &$nodes, array $fix, int &$i ): void {
		foreach ( $nodes as &$n ) {
			if ( ! is_array( $n ) ) {
				continue;
			}
			$box_at = -1;
			if ( in_array( $n['type'] ?? '', array( 'container', 'column' ), true ) ) {
				$b                   = $this->box_i++;
				$box_at              = $b;
				$box_from            = $i;
				$this->box_src[ $b ] = array( 't' => 'container' === $n['type'] ? 'c' : 'k' ) + (array) ( $n['_src'] ?? array() );
				$bf                  = $fix[ 'b' . $b ] ?? null;
				if ( is_array( $bf ) ) {
					// What each view has today (a desktop value reaches the smaller views unless they set their own).
					$orig   = array();
					$eff    = '0px';
					$pinned = false;
					foreach ( array( 'desktop', 'tablet', 'mobile' ) as $v ) {
						$eff        = (string) ( $n['style'][ $v ]['minHeight'] ?? $eff );
						$orig[ $v ] = $eff;
					}
					foreach ( array( 'desktop', 'tablet', 'mobile' ) as $v ) {
						if ( ! isset( $bf[ $v ] ) || ! is_array( $bf[ $v ] ) ) {
							continue;
						}
						if ( isset( $bf[ $v ]['wr'] ) && in_array( $bf[ $v ]['wr'], array( 'wrap', 'nowrap' ), true ) ) {
							$n['style'][ $v ]['flexWrap'] = $bf[ $v ]['wr'];
						}
						if ( isset( $bf[ $v ]['mh'] ) && (float) $bf[ $v ]['mh'] > (float) $orig[ $v ] ) {
							$n['style'][ $v ]['minHeight'] = round( (float) $bf[ $v ]['mh'] ) . 'px';
							$pinned                        = true;
						}
					}
					if ( $pinned ) {
						foreach ( array( 'tablet', 'mobile' ) as $v ) {
							if ( ! isset( $n['style'][ $v ]['minHeight'] ) ) {
								$n['style'][ $v ]['minHeight'] = $orig[ $v ];
							}
						}
					}
				}
			}
			if ( in_array( $n['type'] ?? '', array( 'text', 'heading', 'button' ), true ) ) {
				$this->leaf_src[ $i ] = (array) ( $n['_src'] ?? array() );
				$f = $fix[ (string) $i ] ?? null;
				if ( is_array( $f ) ) {
					foreach ( array( 'desktop', 'tablet', 'mobile' ) as $v ) {
						if ( ! isset( $f[ $v ] ) || ! is_array( $f[ $v ] ) ) {
							continue;
						}
						if ( isset( $f[ $v ]['w'] ) && (float) $f[ $v ]['w'] > 0 ) {
							$n['style'][ $v ]['width']    = round( (float) $f[ $v ]['w'] ) . 'px';
							$n['style'][ $v ]['maxWidth'] = '100%';
						}
						if ( isset( $f[ $v ]['mt'] ) ) {
							$m           = isset( $n['style'][ $v ]['margin'] ) && is_array( $n['style'][ $v ]['margin'] ) ? $n['style'][ $v ]['margin'] : array();
							$m['top']    = max( 0, round( (float) ( $m['top'] ?? 0 ) + (float) $f[ $v ]['mt'] ) ) . 'px';
							$n['style'][ $v ]['margin'] = $m + array( 'right' => '0px', 'bottom' => '0px', 'left' => '0px' );
						}
					}
				}
				++$i;
				continue;
			}
			if ( ! empty( $n['children'] ) && is_array( $n['children'] ) ) {
				$this->refine( $n['children'], $fix, $i );
			}
			if ( $box_at >= 0 ) {
				$this->box_src[ $box_at ]['n'] = $i - $box_from;
			}
		}
		unset( $n );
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

	/** Paid or unavailable fonts and the closest free Google font. */
	private const FONT_ALIAS = array( 'cera-round-pro' => 'Nunito', 'cera pro' => 'Nunito', 'proxima nova' => 'Montserrat', 'circular' => 'DM Sans', 'gotham' => 'Montserrat', 'sf pro' => 'Inter', 'helvetica neue' => 'Inter' );

	/**
	 * A font name the Builder can load: kept when it is a Google font, a Font Awesome face or a generic family, else the closest free one.
	 *
	 * @param string $name Captured font-family value.
	 */
	private function font_sub( string $name ): string {
		$key = strtolower( trim( $name, " \t\n\r\"'" ) );
		if ( '' === $key || isset( \WeeBuilder\Style\GoogleFonts::names()[ trim( $name, " \t\n\r\"'" ) ] ) || false !== strpos( $key, 'font awesome' ) || in_array( $key, array( 'sans-serif', 'serif', 'monospace', 'menlo', 'inherit' ), true ) ) {
			return $name;
		}
		if ( isset( self::FONT_ALIAS[ $key ] ) ) {
			return self::FONT_ALIAS[ $key ];
		}
		return false !== strpos( $key, 'round' ) ? 'Nunito' : $name;
	}

	/**
	 * Copy of a captured tree with flow-end / flow-start style values written as flex-end / flex-start.
	 *
	 * @param array<string,mixed> $n Node.
	 * @return array<string,mixed>
	 */
	private function normalise( array $n ): array {
		if ( isset( $n['s'] ) && is_array( $n['s'] ) ) {
			foreach ( $n['s'] as $key => $val ) {
				if ( 'fontFamily' === $key && is_string( $val ) ) {
					$n['s'][ $key ] = $this->font_sub( $val );
					continue;
				}
				if ( 'flow-end' === $val || 'flow-start' === $val ) {
					$n['s'][ $key ] = 'flow-end' === $val ? 'flex-end' : 'flex-start';
				}
			}
		}

		if ( isset( $n['c'] ) && is_array( $n['c'] ) ) {
			foreach ( $n['c'] as $i => $c ) {
				if ( is_array( $c ) ) {
					$n['c'][ $i ] = $this->normalise( $c );
				}
			}
		}

		return $this->field( $n );
	}

	/**
	 * An input with an icon over it, inside a box of the same size, becomes one flex box: the input's border, radius and fill, the icon, a placeholder line.
	 *
	 * @param array<string,mixed> $n Node.
	 * @return array<string,mixed>
	 */
	private function field( array $n ): array {
		$inp = null;
		foreach ( (array) ( $n['c'] ?? array() ) as $c ) {
			if ( is_array( $c ) && 'input' === ( $c['tag'] ?? '' ) && isset( $c['r'] ) && is_array( $c['r'] ) && 4 === count( $c['r'] ) && (float) $c['r'][3] >= 24 ) {
				$inp = $c;
				break;
			}
		}
		if ( null === $inp || ! isset( $n['r'] ) || ! is_array( $n['r'] ) || 4 !== count( $n['r'] ) ) {
			return $n;
		}
		$ir = $inp['r'];
		$wr = $n['r'];
		for ( $i = 0; $i < 4; $i++ ) {
			if ( abs( (float) $ir[ $i ] - (float) $wr[ $i ] ) > 3 ) {
				return $n;
			}
		}
		$icons = array();
		foreach ( (array) $n['c'] as $c ) {
			if ( is_array( $c ) && 'icon' === ( $c['k'] ?? '' ) && isset( $c['r'] ) && is_array( $c['r'] ) && 4 === count( $c['r'] ) && (float) $c['r'][0] >= (float) $ir[0] && (float) $c['r'][0] + (float) $c['r'][2] <= (float) $ir[0] + (float) $ir[2] ) {
				$icons[] = $c;
			}
		}
		if ( array() === $icons ) {
			return $n;
		}
		usort( $icons, static fn( $a, $b ) => $a['r'][0] <=> $b['r'][0] );
		$last  = $icons[ count( $icons ) - 1 ];
		$is    = (array) ( $inp['s'] ?? array() );
		$bw    = 1 === preg_match( '/^([\d.]+)px/', (string) ( $is['borderLeft'] ?? '' ), $m ) ? (float) $m[1] : 0.0;
		$bcol  = 1 === preg_match( '/(rgba?\([^)]*\))/', (string) ( $is['borderLeft'] ?? '' ), $m ) ? $m[1] : 'rgb(107, 114, 128)';
		$padl  = (float) ( $is['padding']['left'] ?? 0 );
		$gap   = max( 0.0, (float) $ir[0] + $bw + $padl - ( (float) $last['r'][0] + (float) $last['r'][2] ) );
		$s     = (array) ( $n['s'] ?? array() );
		foreach ( array( 'borderTop', 'borderRight', 'borderBottom', 'borderLeft', 'borderRadius', 'backgroundColor', 'boxShadow' ) as $key ) {
			if ( isset( $is[ $key ] ) ) {
				$s[ $key ] = $is[ $key ];
			}
		}
		$s['display']       = 'flex';
		$s['flexDirection'] = 'row';
		$s['alignItems']    = 'center';
		$s['gap']           = round( $gap ) . 'px';
		$s['minHeight']     = round( (float) $ir[3] - 2 * $bw ) . 'px';
		$s['padding']       = array( 'top' => '0px', 'right' => '24px', 'bottom' => '0px', 'left' => max( 0, round( (float) $icons[0]['r'][0] - (float) $ir[0] - $bw ) ) . 'px' );
		$tx = (float) $ir[0] + $bw + $padl;
		$ph = array( 'p' => (string) ( $n['p'] ?? '' ) . '.ph', 'tag' => 'span', 'hid' => 0, 'r' => array( $tx, (float) $ir[1] + ( (float) $ir[3] - 22 ) / 2, max( 40.0, (float) $ir[0] + (float) $ir[2] - $tx - 24 ), 22.0 ), 'd' => 'block', 'k' => 'text', 'h' => '<p>Search</p>', 's' => array( 'color' => $bcol, 'fontSize' => '16px', 'lineHeight' => '22px', 'textAlign' => 'left' ) );
		$n['s']   = $s;
		$n['fld'] = true;
		$n['c']   = array_merge( $icons, array( $ph ) );

		return $n;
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
					if ( 'div' === ( $m['tag'] ?? '' ) && 'box' === ( $m['k'] ?? '' ) && array() === ( $m['s'] ?? array() ) && empty( $m['hid'] ) && count( $this->visible( $m ) ) > 1 ) {
						foreach ( $this->visible( $m ) as $mm ) {
							$out[] = $mm;
						}
						continue;
					}
					$out[] = $m;
				}
				continue;
			}

			if ( $level < 3 && 'box' === ( $c['k'] ?? '' ) && ! in_array( $tag, array( 'header', 'footer', 'section', 'nav', 'aside', 'article' ), true ) && ( $this->has_landmark( $c ) || ( 'div' === $tag && array() === ( $c['s'] ?? array() ) && empty( $c['hid'] ) && count( $this->visible( $c ) ) > 1 ) ) ) {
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
	 * A wrapper box whose style is layout, spacing and min-height only: it can be folded into its parent cell.
	 *
	 * @param array<string,mixed> $k Box.
	 */
	private function cell_merge( array $k ): bool {
		return array() === array_diff( array_keys( (array) ( $k['s'] ?? array() ) ), array( 'display', 'flexWrap', 'flexDirection', 'justifyContent', 'alignItems', 'gap', 'minHeight', 'margin', 'maxWidth', 'backgroundColor' ) );
	}

	/**
	 * A column absorbs a lone wrapper box: paddings add up, other values come from the wrapper.
	 *
	 * @param array<string,array<string,mixed>> $cstyle Column style (device => values).
	 * @param array<int,array<string,mixed>>    $inner  The column's content.
	 * @param int                               $spent  Wrappers absorbed.
	 * @return array<int,array<string,mixed>>
	 */
	private function absorb( array &$cstyle, array $inner, int &$spent ): array {
		while ( $spent < 3 && 1 === count( $inner ) && 'box' === ( $inner[0]['k'] ?? '' ) && empty( $inner[0]['hid'] ) && ! in_array( $inner[0]['tag'] ?? '', array( 'section', 'header', 'footer', 'main', 'nav', 'aside', 'article' ), true ) ) {
			$c  = $inner[0];
			$cs = (array) ( $c['s'] ?? array() );
			if ( array() !== array_diff( array_keys( $cs ), array( 'padding', 'maxWidth', 'minHeight', 'display', 'flexWrap', 'flexDirection', 'justifyContent', 'alignItems', 'gap' ) ) ) {
				break;
			}
			// absorb_views: padding per view = column padding + wrapper padding, each as that view shows it
			if ( isset( $cs['maxWidth'] ) && isset( $cstyle['desktop']['maxWidth'] ) ) {
				break;
			}
			$add = static function ( array $a, array $b ): array {
				$o = array();
				foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
					$o[ $side ] = ( (float) ( $a[ $side ] ?? 0 ) + (float) ( $b[ $side ] ?? 0 ) ) . 'px';
				}
				return $o;
			};
			$sums = array();
			if ( isset( $cs['padding'] ) || isset( $cstyle['desktop']['padding'] ) ) {
				$sums['desktop'] = $add( (array) ( $cstyle['desktop']['padding'] ?? array() ), (array) ( $cs['padding'] ?? array() ) );
				foreach ( array( 'tablet', 'mobile' ) as $v ) {
					$co = (array) ( $this->alt[ $v ][ (string) ( $c['p'] ?? '' ) ]['s'] ?? array() );
					$sv = $add( (array) ( $cstyle[ $v ]['padding'] ?? $cstyle['desktop']['padding'] ?? array() ), (array) ( $co['padding'] ?? $cs['padding'] ?? array() ) );
					if ( $sv !== $sums['desktop'] ) {
						$sums[ $v ] = $sv;
					}
				}
				$cs['padding'] = $sums['desktop'];
			}
			$cstyle['desktop'] = array_merge( (array) ( $cstyle['desktop'] ?? array() ), $cs );
			foreach ( array( 'tablet', 'mobile' ) as $v ) {
				if ( isset( $sums[ $v ] ) ) {
					$cstyle[ $v ]['padding'] = $sums[ $v ];
				}
			}
			$inner = $this->visible( $c );
			++$spent;
		}

		return $inner;
	}

	/**
	 * Folds a padding / max-width wrapper with one child box into that child.
	 *
	 * @param array<string,mixed> $k Box.
	 * @return array<string,mixed>
	 */
	private function fold_single( array $k ): array {
		for ( $i = 0; $i < 3; $i++ ) {
			$kids = $this->visible( $k );
			$s    = (array) ( $k['s'] ?? array() );
			if ( 1 !== count( $kids ) || 'box' !== ( $kids[0]['k'] ?? '' ) || array() !== array_diff( array_keys( $s ), array( 'padding', 'maxWidth' ) ) || array() === $s ) {
				return $k;
			}
			$c  = $kids[0];
			$cs = (array) ( $c['s'] ?? array() );
			if ( ( isset( $cs['maxWidth'] ) && isset( $s['maxWidth'] ) ) || ! empty( $c['hid'] ) || in_array( $c['tag'] ?? '', array( 'section', 'header', 'footer', 'main', 'nav', 'aside' ), true ) ) {
				return $k;
			}
			// fold_views: tablet / mobile paddings add up per view; the wrapper's max-width per view moves to the child
			foreach ( array( 'tablet', 'mobile' ) as $v ) {
				$ck = (string) ( $c['p'] ?? '' );
				if ( '' === $ck || ! isset( $this->alt[ $v ][ $ck ] ) ) {
					continue;
				}
				$wo = (array) ( $this->alt[ $v ][ (string) ( $k['p'] ?? '' ) ]['s'] ?? array() );
				$co = (array) ( $this->alt[ $v ][ $ck ]['s'] ?? array() );
				if ( isset( $s['padding'] ) || isset( $wo['padding'] ) ) {
					$wp = (array) ( $wo['padding'] ?? $s['padding'] ?? array() );
					$cp = (array) ( $co['padding'] ?? $cs['padding'] ?? array() );
					$pv = array();
					foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
						$pv[ $side ] = ( (float) ( $wp[ $side ] ?? 0 ) + (float) ( $cp[ $side ] ?? 0 ) ) . 'px';
					}
					$this->alt[ $v ][ $ck ]['s']['padding'] = $pv;
				}
				if ( isset( $wo['maxWidth'] ) ) {
					$this->alt[ $v ][ $ck ]['s']['maxWidth'] = $wo['maxWidth'];
				}
			}
			if ( isset( $s['padding'] ) ) {
				$sum = array();
				foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
					$sum[ $side ] = ( (float) ( $s['padding'][ $side ] ?? 0 ) + (float) ( $cs['padding'][ $side ] ?? 0 ) ) . 'px';
				}
				$cs['padding'] = $sum;
			}
			if ( isset( $s['maxWidth'] ) ) {
				$cs['maxWidth'] = $s['maxWidth'];
			}
			$c['s'] = $cs;
			$k      = $c;
		}

		return $k;
	}

	/**
	 * A box with one child box and nothing but display and wrap of its own.
	 *
	 * @param array<string,mixed> $k Box.
	 */
	private function pass_through( array $k ): bool {
		$kids = $this->visible( $k );
		if ( 1 !== count( $kids ) || ! in_array( $kids[0]['k'] ?? '', array( 'box', 'icon' ), true ) ) {
			return false;
		}

		return array() === array_diff( array_keys( (array) ( $k['s'] ?? array() ) ), array( 'display', 'flexWrap' ) );
	}

	/**
	 * The grid part of a box's style, for the one column that holds a grid's items.
	 *
	 * @param array<string,mixed> $s Captured style.
	 * @return array<string,string>
	 */
	private function grid_flow( array $s ): array {
		$out = array( 'display' => 'grid' );
		foreach ( array( 'gridTemplateColumns', 'gap' ) as $key ) {
			if ( isset( $s[ $key ] ) ) {
				$out[ $key ] = $s[ $key ];
			}
		}

		return $out;
	}

	/**
	 * A box: container with columns.
	 *
	 * @param array<string,mixed> $n Node.
	 * @return array<string,mixed>
	 */
	private function container( array $n, bool $section = false, int $depth = 1 ): array {
		$kids = $this->visible( $n );
		$grid = 'grid' === ( $n['s']['display'] ?? '' );
		$row  = ! $grid && empty( $n['fld'] ) && ! ( 'flex' === ( $n['s']['display'] ?? '' ) && in_array( $n['s']['flexDirection'] ?? '', array( 'column', 'column-reverse' ), true ) ) && $this->is_row( $kids );
		$cols = array();
		$grid_style = array();

		$view_grid = array();
		if ( ! $grid ) {
			foreach ( array( 'tablet' => 1, 'mobile' => 2 ) as $v => $i ) {
				$o = $this->alt[ $v ][ (string) ( $n['p'] ?? '' ) ]['s'] ?? null;
				if ( is_array( $o ) && 'grid' === ( $o['display'] ?? '' ) ) {
					$view_grid[ $v ] = array( $i, $this->grid_flow( $o ) );
				}
			}
		}

		$scroll = ! empty( $n['s']['overflow'] ) && 'nowrap' === ( $n['s']['flexWrap'] ?? '' );
		$fit    = $row && ! $scroll ? $this->fit_row( $kids, $n ) : array();
		$fit_v  = $row && ! $scroll ? array( 1 => $this->fit_row( $kids, $n, 'tablet' ), 2 => $this->fit_row( $kids, $n, 'mobile' ) ) : array();
		$this->stack[] = $depth . ':' . ( $n['tag'] ?? '' ) . ':' . ( $n['s']['display'] ?? '' ) . ':k' . count( $kids ) . ( $row ? ':row' : '' ) . ( $grid ? ':grid' : '' ) . ':' . implode( '+', array_slice( array_keys( (array) ( $n['s'] ?? array() ) ), 0, 5 ) );
		if ( $row ) {
			foreach ( $kids as $k ) {
				$cstyle = $this->style_of( $k, array() );
				if ( 'button' === ( $k['k'] ?? '' ) ) {
					foreach ( array( 'borderTop', 'borderRight', 'borderBottom', 'borderLeft', 'borderRadius', 'boxShadow', 'backgroundColor', 'padding' ) as $vis ) {
						unset( $cstyle['desktop'][ $vis ], $cstyle['tablet'][ $vis ], $cstyle['mobile'][ $vis ] );
					}
				}
				if ( $scroll ) {
					$cstyle['desktop']['flexShrink'] = '0';
				}
				$w = $this->widths( $k, $n );
				if ( isset( $fit[ (string) ( $k['p'] ?? '' ) ] ) ) {
					$w[0] = $fit[ (string) ( $k['p'] ?? '' ) ];
				}
				foreach ( $fit_v as $wi => $fv ) {
					if ( isset( $fv[ (string) ( $k['p'] ?? '' ) ] ) ) {
						$w[ $wi ] = $fv[ (string) ( $k['p'] ?? '' ) ];
					}
				}
				foreach ( $view_grid as $vg ) {
					$w[ $vg[0] ] = '1_1';
				}
				$inner  = 'box' === $k['k'] ? $this->visible( $k ) : array( $k );
				$spent  = 0;
				$inner  = $this->absorb( $cstyle, $inner, $spent );
				$cols[] = $this->column( $w, $cstyle, $this->nodes( $inner, $depth + 2 - 2 * $spent ), $this->src_box( $k ) );
			}
		} else {
			$flow  = array();
			$views = array();
			if ( 'flex' === ( $n['s']['display'] ?? '' ) ) {
				foreach ( array( 'display', 'flexDirection', 'justifyContent', 'alignItems', 'flexWrap', 'gap' ) as $key ) {
					if ( isset( $n['s'][ $key ] ) ) {
						$flow[ $key ] = $n['s'][ $key ];
					}
				}
				$flow['flexDirection'] = $flow['flexDirection'] ?? 'row';
			} elseif ( $grid ) {
				$flow = $this->grid_flow( (array) $n['s'] );
				foreach ( array( 'tablet', 'mobile' ) as $v ) {
					$o = $this->alt[ $v ][ (string) ( $n['p'] ?? '' ) ]['s'] ?? null;
					if ( is_array( $o ) ) {
						$f = 'grid' === ( $o['display'] ?? '' ) ? $this->grid_flow( $o ) : array( 'display' => (string) ( $o['display'] ?? 'block' ) );
						if ( $f !== $flow ) {
							$views[ $v ] = $f;
						}
					}
				}
			}
			if ( $grid ) {
				$grid_style = array( 'desktop' => $flow ) + $views;
				foreach ( $kids as $k ) {
					$cstyle = $this->style_of( $k, array() );
					$inner  = 'box' === ( $k['k'] ?? 'box' ) ? $this->visible( $k ) : array( $k );
					while ( 1 === count( $inner ) && 'box' === ( $inner[0]['k'] ?? '' ) && $this->cell_merge( $inner[0] ) ) {
						$cstyle = array_replace_recursive( $cstyle, $this->style_of( $inner[0], array() ) );
						$inner  = $this->visible( $inner[0] );
					}
					$cols[] = $this->column( array( '1_1', '1_1', '1_1' ), $cstyle, $this->nodes( $inner, $depth + 2 ), $this->src_box( $k ) );
				}
			} else {
				$cols[] = $this->column( array( '1_1', '1_1', '1_1' ), array( 'desktop' => $flow ) + $views, $this->nodes( $kids, $depth + 2 ), $this->src_box( $n, 'flex' === ( $n['s']['display'] ?? '' ) && ! in_array( $n['s']['flexDirection'] ?? 'row', array( 'column', 'column-reverse' ), true ) ) );
			}
		}

		$style = $this->style_of( $n, $scroll ? array_values( array_diff( self::LAYOUT_KEYS, array( 'flexWrap' ) ) ) : self::LAYOUT_KEYS );
		// overhang: a wide flex box (6+ children, not a row of columns) that leaves the page at the edge keeps its width.
		if ( ! $row && ! $grid && 'flex' === ( $n['s']['display'] ?? '' ) && count( $kids ) >= 6 && $this->page_w > 0 && ( (float) ( $n['r'][0] ?? 0 ) < -1 || (float) ( $n['r'][0] ?? 0 ) + (float) ( $n['r'][2] ?? 0 ) > $this->page_w + 1 ) ) {
			$style['desktop']['width']      = round( (float) $n['r'][2] ) . 'px';
			$style['desktop']['flexShrink'] = '0';
			$style['desktop']['maxWidth']   = 'none';
		}
		// centred_width: a block centred with auto margins, narrower than the page, keeps its width.
		if ( ! $section && empty( $style['desktop']['maxWidth'] ) && 'auto' === ( $n['s']['margin']['left'] ?? '' ) && 'auto' === ( $n['s']['margin']['right'] ?? '' ) && $this->page_w > 0 && (float) ( $n['r'][2] ?? 0 ) > 0 && (float) $n['r'][2] < $this->page_w - 2 ) {
			$style['desktop']['maxWidth'] = round( (float) $n['r'][2] ) . 'px';
		}
		// empty_box_height: nothing inside, so the captured height is all it has.
		if ( ( array() === $kids || $this->hollow( $n ) ) && ! isset( $style['desktop']['minHeight'] ) ) {
			$hollow_pad = (float) ( $n['s']['padding']['top'] ?? 0 ) + (float) ( $n['s']['padding']['bottom'] ?? 0 );
			$eh         = max( 0.0, (float) ( $n['r'][3] ?? 0 ) - $hollow_pad );
			if ( $eh >= ( array() === $kids ? 1 : 8 ) ) {
				$style['desktop']['minHeight'] = round( $eh ) . 'px';
				foreach ( array( 'tablet', 'mobile' ) as $v ) {
					$av = (array) ( $this->alt[ $v ][ (string) ( $n['p'] ?? '' ) ]['s']['padding'] ?? $n['s']['padding'] ?? array() );
					$ah = isset( $this->alt[ $v ][ (string) ( $n['p'] ?? '' ) ]['r'][3] ) ? max( 0.0, (float) $this->alt[ $v ][ (string) ( $n['p'] ?? '' ) ]['r'][3] - (float) ( $av['top'] ?? 0 ) - (float) ( $av['bottom'] ?? 0 ) ) : $eh;
					if ( $ah >= 1 && abs( $ah - $eh ) > 1 ) {
						$style[ $v ]['minHeight'] = round( $ah ) . 'px';
					}
					if ( array() !== $kids && ! isset( $style[ $v ]['minHeight'] ) ) {
						$style[ $v ]['minHeight'] = '0px';
					}
				}
			}
		}
		foreach ( $view_grid as $view => $vg ) {
			$style[ $view ] = array_merge( (array) ( $style[ $view ] ?? array() ), $vg[1] );
		}
		foreach ( $grid_style as $view => $f ) {
			$style[ $view ] = array_merge( (array) ( $style[ $view ] ?? array() ), $f );
		}
		array_pop( $this->stack );
		$gap   = $row ? (int) round( (float) ( $n['s']['gap'] ?? 0 ) ) : 0;
		$this->count['container'] = ( $this->count['container'] ?? 0 ) + 1;

		return array(
			'type'     => 'container',
			'content'  => array( 'tag' => $section && in_array( $n['tag'] ?? '', array( 'section', 'header', 'footer', 'main' ), true ) ? $n['tag'] : 'div', 'contentWidth' => 'full', 'columnGap' => $gap, 'rowGap' => 0 ),
			'style'    => $style,
			'children' => $cols,
			'_src'     => $this->src_box( $n, $row ),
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
	private function column( array $w, array $style, array $kids, array $src = array() ): array {
		$this->count['column'] = ( $this->count['column'] ?? 0 ) + 1;

		$out = array(
			'type'     => 'column',
			'content'  => array( 'width' => $w[0], 'widthTablet' => $w[1], 'widthMobile' => $w[2], 'verticalAlign' => 'start' ),
			'style'    => $style,
			'children' => $kids,
		);
		if ( array() !== $src ) {
			$out['_src'] = $src;
		}

		return $out;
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
	private const ICON_ALIAS = array(
		'puzzle' => 'puzzle-piece', 'rocket-launch' => 'rocket', 'rectangle-terminal' => 'terminal', 'planet-ringed' => 'globe', 'link-horizontal' => 'link',
		'block-question' => 'circle-question', 'coin-front' => 'coins', 'circle-half' => 'circle-half-stroke', 'sun-bright' => 'sun', 'sparkle' => 'star',
		'sparkles' => 'wand-magic-sparkles', 'wand' => 'wand-magic', 'grid-2-plus' => 'table-cells-large', 'signal-bars' => 'signal', 'trees' => 'tree', 'bells' => 'bell',
		'font-awesome-logo' => 'font-awesome', 'person-to-portal' => 'right-to-bracket', 'thumbprint' => 'fingerprint',
	);

	/**
	 * Builder icon slug for a captured Font Awesome icon (name and style from the capture); the star when the Free set has no such icon.
	 */
	private function icon_slug( string $name, string $style ): string {
		if ( '' === $name ) {
			return 'star';
		}

		$order = 'brands' === $style ? array( 'brands', 'solid', 'regular' ) : ( in_array( $style, array( 'solid', '' ), true ) ? array( 'solid', 'regular', 'brands' ) : array( 'regular', 'solid', 'brands' ) );
		foreach ( array_unique( array( $name, self::ICON_ALIAS[ $name ] ?? $name ) ) as $n ) {
			foreach ( $order as $s ) {
				$slug = 'fa-' . $s . '-' . $n;
				if ( \WeeBuilder\Elements\Core\Icon::has( $slug ) ) {
					++$this->icon_hit;
					return $slug;
				}
			}
		}

		$this->icon_miss[ $name ] = true;

		return 'star';
	}

	private function nodes( array $kids, int $depth = 3 ): array {
		$out = array();

		foreach ( $kids as $k ) {
			$kind = $k['k'] ?? 'box';
			$type = array( 'heading' => 'heading', 'text' => 'text', 'button' => 'button', 'image' => 'image', 'icon' => 'icon' )[ $kind ] ?? '';

			if ( '' === $type ) {
				// A wrapper with no style of its own, or one below the depth budget (Tree::MAX_DEPTH is 12), hands its children to this column.
				if ( $depth > self::MAX_BOX_DEPTH && ( $merged = $this->merge_flex_row( $k ) ) ) {
					$out[] = $this->with_gap( $merged );
					continue;
				}

				if ( array() === ( $k['s'] ?? array() ) || $this->pass_through( $k ) || $depth > self::MAX_BOX_DEPTH ) {
					if ( $depth > self::MAX_BOX_DEPTH && array() !== ( $k['s'] ?? array() ) && ! $this->pass_through( $k ) ) {
						$this->hoisted[] = array( 'tag' => $k['tag'] ?? '', 'depth' => $depth, 'display' => $k['s']['display'] ?? '', 'kids' => count( $this->visible( $k ) ), 'keys' => implode( ',', array_slice( array_keys( (array) $k['s'] ), 0, 6 ) ), 'anc' => $this->stack );
					}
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

				$out[] = $this->container( $this->fold_single( $k ), false, $depth );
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
				if ( ! empty( $k['ic'] ) ) {
					$content['icon'] = $this->icon_slug( (string) $k['ic'], (string) ( $k['iv'] ?? '' ) );
				}
			} elseif ( 'icon' === $type ) {
				$content = array( 'slug' => $this->icon_slug( (string) ( $k['ic'] ?? '' ), (string) ( $k['iv'] ?? '' ) ), 'variant' => 'outline', 'size' => max( 12, (int) ( $k['sz'] ?? 24 ) ) );
			} else {
				if ( empty( $k['src'] ) ) {
					continue;
				}
				$content = array( 'image' => array( 'id' => 0, 'url' => (string) $k['src'], 'alt' => (string) ( $k['alt'] ?? '' ) ) );
			}

			$style = $this->style_of( $k, self::LAYOUT_KEYS );
			if ( 'button' === $type && (float) ( $k['r'][2] ?? 0 ) > 0 ) {
				$style['desktop']['minWidth']       = round( (float) $k['r'][2] ) . 'px';
				$style['desktop']['maxWidth']       = '100%';
				$style['desktop']['justifyContent'] = 'center';
				foreach ( array( 'tablet', 'mobile' ) as $view ) {
					$bo = $this->alt[ $view ][ (string) ( $k['p'] ?? '' ) ] ?? null;
					if ( is_array( $bo ) && empty( $bo['hid'] ) && (float) ( $bo['r'][2] ?? 0 ) > 0 ) {
						$style[ $view ]['minWidth'] = round( (float) $bo['r'][2] ) . 'px';
					}
				}
			}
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
			$el = array( 'type' => $type, 'content' => $content, 'style' => $style );
			if ( in_array( $type, array( 'text', 'heading', 'button' ), true ) ) {
				$tx  = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) ( $k['t'] ?? $k['h'] ?? '' ) ) ) );
				$src = array( 'd' => (array) ( $k['r'] ?? array() ), 's' => substr( $tx, 0, 60 ) );
				foreach ( array( 'tablet' => 'tb', 'mobile' => 'mb' ) as $view => $key ) {
					$o         = $this->alt[ $view ][ (string) ( $k['p'] ?? '' ) ] ?? null;
					$src[ $key ] = is_array( $o ) && empty( $o['hid'] ) ? (array) ( $o['r'] ?? array() ) : array();
				}
				$el['_src'] = $src;
			}
			$out[] = $this->with_gap( $el );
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

		// A flex box with no recorded direction is a row (the browser's default); without this it would take the Builder's column default.
		$dir     = ! in_array( 'flexDirection', $drop, true );
		$flexrow = static function ( array $s ) use ( $dir ): array {
			if ( $dir && in_array( (string) ( $s['display'] ?? '' ), array( 'flex', 'inline-flex' ), true ) && ! isset( $s['flexDirection'] ) ) {
				$s['flexDirection'] = 'row';
			}

			return $s;
		};
		$base = $flexrow( $base );

		// Negative left and right margins bleed over the parent's padding: the box is wider than its parent's content.
		$bleed_l = (float) ( $base['margin']['left'] ?? 0 );
		$bleed_r = (float) ( $base['margin']['right'] ?? 0 );
		$bleed   = $bleed_l < 0 && $bleed_r < 0 && ! isset( $base['width'] ) && ! in_array( 'width', $drop, true );
		if ( $bleed ) {
			$base['width'] = 'calc(100% + ' . round( -$bleed_l - $bleed_r ) . 'px)';
		}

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
			foreach ( $flexrow( array_diff_key( (array) ( $o['s'] ?? array() ), array_flip( $drop ) ) ) as $key => $val ) {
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
			if ( is_string( $base['width'] ?? null ) && 1 === preg_match( '/^calc\\(100% [-+]/', $base['width'] ) && ! array_key_exists( 'width', (array) ( $o['s'] ?? array() ) ) ) {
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
		$out = array();
		foreach ( (array) ( $n['c'] ?? array() ) as $c ) {
			if ( ! is_array( $c ) || ! empty( $c['hid'] ) ) {
				continue;
			}
			$r    = $c['r'] ?? null;
			$flat = is_array( $r ) && 4 === count( $r ) && ( ( 0.0 === (float) $r[2] && 0.0 === (float) $r[3] ) || ( (float) $r[2] <= 2.0 && (float) $r[3] <= 2.0 && 'icon' !== ( $c['k'] ?? '' ) ) );
			if ( ! $flat ) {
				$out[] = $c;
				continue;
			}
			// No box of its own (display: contents): its children take its place.
			if ( 'box' === ( $c['k'] ?? '' ) && ! empty( $c['c'] ) ) {
				foreach ( $this->visible( $c ) as $g ) {
					$out[] = $g;
				}
			}
		}
		return $out;
	}

	/**
	 * Visible content ends 40+ px above the box's captured bottom: hidden or animated parts held the space.
	 *
	 * @param array<string,mixed> $n Box.
	 */
	private function hollow( array $n ): bool {
		if ( ! isset( $n['r'] ) || ! is_array( $n['r'] ) || 4 !== count( $n['r'] ) ) {
			return false;
		}

		$bottom = $this->content_bottom( $n );
		if ( $bottom <= 0 ) {
			return false;
		}

		$pad = (float) ( $n['s']['padding']['bottom'] ?? 0 );

		$box = (float) $n['r'][1] + (float) $n['r'][3];

		return $box - ( $bottom + $pad ) > 40 && $this->hidden_bottom( $n ) >= $box - 4;
	}

	/**
	 * Lowest edge of hidden (display none) nodes that kept a rectangle, below a box.
	 *
	 * @param array<string,mixed> $n Box.
	 */
	private function hidden_bottom( array $n ): float {
		$max = 0.0;

		foreach ( (array) ( $n['c'] ?? array() ) as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			$r = $c['r'] ?? null;
			if ( ! empty( $c['hid'] ) && is_array( $r ) && 4 === count( $r ) && (float) $r[2] > 0 && (float) $r[3] > 0 ) {
				$max = max( $max, (float) $r[1] + (float) $r[3] );
			}
			$max = max( $max, $this->hidden_bottom( $c ) );
		}

		return $max;
	}

	/**
	 * Lowest edge of the visible leaves below a box.
	 *
	 * @param array<string,mixed> $n Box.
	 */
	private function content_bottom( array $n ): float {
		$max = 0.0;

		foreach ( $this->visible( $n ) as $c ) {
			if ( 'box' === ( $c['k'] ?? '' ) ) {
				$max = max( $max, $this->content_bottom( $c ) );
			} elseif ( isset( $c['r'][1], $c['r'][3] ) ) {
				$max = max( $max, (float) $c['r'][1] + (float) $c['r'][3] );
			}
		}

		return $max;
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

		if ( $bot - $top <= 8 ) {
			return false;
		}

		// Side by side means each child starts where the previous one ends, not on top of it.
		$sorted_x = array_map( static fn( $k ) => array( (float) ( $k['r'][0] ?? 0 ), (float) ( $k['r'][0] ?? 0 ) + (float) ( $k['r'][2] ?? 0 ) ), $kids );
		usort( $sorted_x, static fn( $a, $b ) => $a[0] <=> $b[0] );
		for ( $i = 1; $i < count( $sorted_x ); $i++ ) {
			if ( $sorted_x[ $i ][0] < $sorted_x[ $i - 1 ][1] - 2 ) {
				return false;
			}
		}

		return true;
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
	 * Desktop widths of a row's columns, stepped down where the snapped widths add up to more than the row (fit_row).
	 *
	 * @param array<int,array<string,mixed>> $kids Row children.
	 * @param array<string,mixed>            $n    Row.
	 * @return array<string,string> Column key by child path; empty when nothing changes.
	 */
	private function fit_row( array $kids, array $n, string $view = '' ): array {
		if ( '' !== $view ) {
			$an = $this->alt[ $view ][ (string) ( $n['p'] ?? '' ) ] ?? null;
			if ( ! is_array( $an ) || empty( $an['r'] ) ) {
				return array();
			}
			$mapped = array();
			$tops   = array();
			$bots   = array();
			foreach ( $kids as $k ) {
				$ak = $this->alt[ $view ][ (string) ( $k['p'] ?? '' ) ] ?? null;
				if ( ! is_array( $ak ) || empty( $ak['r'] ) ) {
					return array();
				}
				$mapped[] = array( 'p' => $k['p'] ?? '', 'r' => $ak['r'] );
				$tops[]   = (float) $ak['r'][1];
				$bots[]   = (float) $ak['r'][1] + (float) $ak['r'][3];
			}
			// Wrapped or stacked at this width on purpose: the sum may pass 100%.
			if ( array() === $tops || min( $bots ) - max( $tops ) <= 8 ) {
				return array();
			}
			$kids = $mapped;
			$n    = array( 'p' => $n['p'] ?? '', 'r' => $an['r'], 's' => array_merge( (array) ( $n['s'] ?? array() ), (array) ( $an['s'] ?? array() ) ) );
		}

		$pw = (float) ( $n['r'][2] ?? 0 );
		if ( $pw <= 0 ) {
			return array();
		}

		$cgap  = (float) ( $n['s']['gap'] ?? 0 );
		$keys  = array_keys( self::WIDTHS );
		$cur   = array();
		$ratio = array();

		foreach ( $kids as $i => $k ) {
			$cur[ $i ]   = $this->snap( (float) ( $k['r'][2] ?? 0 ), $n );
			$ratio[ $i ] = min( 1.0, ( (float) ( $k['r'][2] ?? 0 ) + $cgap ) / ( $pw + $cgap ) );
		}

		$changed = false;
		for ( $guard = 0; $guard < 12; $guard++ ) {
			$sum = 0.0;
			foreach ( $cur as $key ) {
				$sum += self::WIDTHS[ $key ];
			}
			if ( $sum <= 1.0005 ) {
				break;
			}
			$pick = -1;
			$over = -1.0;
			foreach ( $cur as $i => $key ) {
				$pos = array_search( $key, $keys, true );
				if ( false === $pos || $pos >= count( $keys ) - 1 ) {
					continue;
				}
				$d = self::WIDTHS[ $key ] - $ratio[ $i ];
				if ( $d >= $over ) {
					$over = $d;
					$pick = $i;
				}
			}
			if ( $pick < 0 ) {
				break;
			}
			$cur[ $pick ] = $keys[ array_search( $cur[ $pick ], $keys, true ) + 1 ];
			$changed      = true;
		}

		if ( ! $changed ) {
			return array();
		}

		$out = array();
		foreach ( $kids as $i => $k ) {
			$out[ (string) ( $k['p'] ?? '' ) ] = $cur[ $i ];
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
