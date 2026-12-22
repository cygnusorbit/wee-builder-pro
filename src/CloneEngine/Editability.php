<?php
/**
 * G2 editability scan: a built tree may use only Wee-Builder elements and panel settings. Pure.
 * Forbidden: custom CSS, css classes, raw HTML or code elements. Zero tolerance: any hit fails the kit.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Editability {

	/** Element types that carry raw markup or code. */
	private const RAW = array( 'wp-custom-html', 'code-block' );

	/** Setting keys that are custom CSS or class hooks. */
	private const KEYS = array( 'customCss', 'cssClass' );

	/**
	 * @param mixed $tree A page or template tree: { version, root: [ nodes ] } or a node list.
	 * @return array<int,string> One line per violation, with the path.
	 */
	public static function scan( mixed $tree ): array {
		$root = is_array( $tree ) && isset( $tree['root'] ) ? $tree['root'] : $tree;
		$out  = array();

		foreach ( is_array( $root ) ? array_values( $root ) : array() as $i => $node ) {
			self::node( $node, (string) $i, $out );
		}

		return $out;
	}

	/**
	 * @param mixed              $node Node.
	 * @param array<int,string>  $out  Violations.
	 */
	private static function node( mixed $node, string $path, array &$out ): void {
		if ( ! is_array( $node ) ) {
			return;
		}

		$type = (string) ( $node['type'] ?? '' );

		if ( in_array( $type, self::RAW, true ) ) {
			$out[] = sprintf( '%s: raw markup element "%s"', $path, $type );
		}

		foreach ( array( 'content', 'style', 'settings' ) as $bag ) {
			foreach ( self::KEYS as $key ) {
				if ( ! empty( $node[ $bag ][ $key ] ) ) {
					$out[] = sprintf( '%s: %s in %s', $path, $key, $bag );
				}
			}
		}
		foreach ( self::KEYS as $key ) {
			if ( ! empty( $node[ $key ] ) ) {
				$out[] = sprintf( '%s: %s', $path, $key );
			}
		}

		foreach ( array_values( (array) ( $node['children'] ?? array() ) ) as $i => $child ) {
			self::node( $child, $path . '.' . $i, $out );
		}
	}
}
