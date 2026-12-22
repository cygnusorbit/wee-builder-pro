<?php
/**
 * Site spec builder: recon capture tree -> { pages: [ { name, ref, children: sections } ] }.
 * Pure. Hidden nodes are skipped. Section = a top-level block of the page (a lone wrapper is looked through).
 * Element = a direct child of a section. Widget = a leaf inside an element that is itself a box.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class SpecBuilder {

	private const LEAF = array( 'heading', 'text', 'button', 'image' );

	/**
	 * @param mixed  $capture Recon capture (one view) or a list of views; the first view is used.
	 * @param string $name    Page name.
	 * @return array<string,mixed>|string Spec or an error text.
	 */
	public static function from_capture( mixed $capture, string $name = 'Home' ): array|string {
		if ( is_array( $capture ) && isset( $capture[0] ) && is_array( $capture[0] ) ) {
			$capture = $capture[0];
		}
		if ( ! is_array( $capture ) || empty( $capture['root'] ) || ! is_array( $capture['root'] ) ) {
			return 'The capture needs a `root` tree (the output of scripts/recon/extract.js).';
		}

		$blocks = self::visible( (array) ( $capture['root']['c'] ?? array() ) );
		if ( 1 === count( $blocks ) && 'box' === ( $blocks[0]['k'] ?? '' ) && ! empty( $blocks[0]['c'] ) ) {
			$blocks = self::visible( (array) $blocks[0]['c'] );
		}
		if ( array() === $blocks ) {
			return 'The capture has no visible content.';
		}

		$sections = array();
		foreach ( $blocks as $i => $b ) {
			$sections[] = self::section( $b, $i + 1 );
		}

		return array(
			'vw'    => (int) ( $capture['vw'] ?? 0 ),
			'site'  => substr( (string) ( $capture['url'] ?? '' ), 0, 200 ),
			'pages' => array( array( 'name' => $name, 'ref' => (string) ( $capture['url'] ?? '' ), 'children' => $sections ) ),
		);
	}

	/**
	 * @param array<int,mixed> $nodes Nodes.
	 * @return array<int,array<string,mixed>>
	 */
	private static function visible( array $nodes ): array {
		return array_values( array_filter( $nodes, static fn( $n ) => is_array( $n ) && empty( $n['hid'] ) ) );
	}

	/**
	 * @param array<string,mixed> $b Block.
	 * @return array<string,mixed>
	 */
	private static function section( array $b, int $i ): array {
		$kids = in_array( $b['k'] ?? '', self::LEAF, true ) ? array( $b ) : self::visible( (array) ( $b['c'] ?? array() ) );
		$out  = array();

		foreach ( $kids as $k ) {
			$out[] = self::element( $k );
		}

		return array(
			'name'     => self::label( $b, (string) ( $b['tag'] ?? 'section' ) . ' ' . $i ),
			'type'     => (string) ( $b['tag'] ?? 'section' ),
			'ref'      => (string) ( $b['p'] ?? '' ),
			'children' => $out,
		);
	}

	/**
	 * @param array<string,mixed> $n Node.
	 * @return array<string,mixed>
	 */
	private static function element( array $n ): array {
		$kind = (string) ( $n['k'] ?? 'box' );
		$el   = array( 'name' => self::label( $n, $kind ), 'type' => $kind, 'ref' => (string) ( $n['p'] ?? '' ) );

		if ( 'box' === $kind ) {
			$el['children'] = self::leaves( (array) ( $n['c'] ?? array() ) );
		}

		return $el;
	}

	/**
	 * Leaves under a box, depth first, in reading order.
	 *
	 * @param array<int,mixed> $nodes Nodes.
	 * @return array<int,array<string,mixed>>
	 */
	private static function leaves( array $nodes ): array {
		$out = array();

		foreach ( self::visible( $nodes ) as $n ) {
			if ( in_array( $n['k'] ?? '', self::LEAF, true ) ) {
				$out[] = array( 'name' => self::label( $n, (string) $n['k'] ), 'type' => (string) $n['k'], 'ref' => (string) ( $n['p'] ?? '' ) );
			} else {
				$out = array_merge( $out, self::leaves( (array) ( $n['c'] ?? array() ) ) );
			}
		}

		return $out;
	}

	/**
	 * A short name: the first heading or text inside, else the fallback. The text is only a label for the manifest.
	 *
	 * @param array<string,mixed> $n        Node.
	 * @param string              $fallback Fallback.
	 */
	private static function label( array $n, string $fallback ): string {
		$t = self::first_text( $n );

		return '' !== $t ? substr( $t, 0, 40 ) : $fallback;
	}

	private static function first_text( array $n ): string {
		if ( ! empty( $n['t'] ) ) {
			return trim( (string) $n['t'] );
		}
		foreach ( (array) ( $n['c'] ?? array() ) as $c ) {
			if ( is_array( $c ) ) {
				$t = self::first_text( $c );
				if ( '' !== $t ) {
					return $t;
				}
			}
		}

		return '';
	}

	/**
	 * Add the theme layer, the states and the capture list to a spec.
	 *
	 * @param array<string,mixed>            $spec   Spec from from_capture().
	 * @param array<int,array<string,mixed>> $theme  Theme-layer captures (extract-theme.js), one per view and scheme.
	 * @param array<int,array<string,mixed>> $states State captures (extract-states.js); their `states` lists are merged.
	 * @return array<string,mixed>
	 */
	public static function with_layers( array $spec, array $theme, array $states ): array {
		$captures = array();

		foreach ( $theme as $t ) {
			if ( is_array( $t ) && isset( $t['vw'] ) ) {
				$captures[] = array( 'vw' => (int) $t['vw'], 'scheme' => 'dark' === ( $t['scheme'] ?? '' ) ? 'dark' : 'light' );
			}
		}
		if ( isset( $spec['vw'] ) && array() === $captures ) {
			$captures[] = array( 'vw' => (int) $spec['vw'], 'scheme' => 'light' );
		}

		$by_path = array();
		foreach ( $states as $set ) {
			foreach ( (array) ( $set['states'] ?? array() ) as $row ) {
				if ( is_array( $row ) && isset( $row['p'], $row['state'] ) ) {
					$by_path[ (string) $row['p'] ][ (string) $row['state'] ] = array_merge( (array) ( $by_path[ (string) $row['p'] ][ (string) $row['state'] ] ?? array() ), (array) ( $row['s'] ?? array() ) );
				}
			}
		}

		$spec['theme']    = array_values( array_filter( $theme, 'is_array' ) );
		$spec['states']   = $by_path;
		$spec['captures'] = $captures;

		return $spec;
	}
}
