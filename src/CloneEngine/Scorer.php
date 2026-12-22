<?php
/**
 * Scoring: G3 computed values and G4 visual match. Pure. The screenshots and diffs themselves are made outside (the owner's Mac);
 * this class judges the numbers they produce.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Scorer {

	/**
	 * @return array<int,int>|null rgba as [r,g,b,a*100], or null when it is not a colour.
	 */
	public static function rgba( string $c ): ?array {
		$c = strtolower( trim( $c ) );

		if ( 'transparent' === $c ) {
			return array( 0, 0, 0, 0 );
		}
		if ( 1 === preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $c, $m ) ) {
			$h = 3 === strlen( $m[1] ) ? preg_replace( '/(.)/', '$1$1', $m[1] ) : $m[1];

			return array( hexdec( substr( $h, 0, 2 ) ), hexdec( substr( $h, 2, 2 ) ), hexdec( substr( $h, 4, 2 ) ), 100 );
		}
		if ( 1 === preg_match( '/^rgba?\(\s*([\d.]+)[ ,]+([\d.]+)[ ,]+([\d.]+)(?:\s*[,\/]\s*([\d.]+%?))?\s*\)$/', $c, $m ) ) {
			$a = isset( $m[4] ) ? ( str_ends_with( $m[4], '%' ) ? (float) $m[4] : (float) $m[4] * 100 ) : 100;

			return array( (int) round( (float) $m[1] ), (int) round( (float) $m[2] ), (int) round( (float) $m[3] ), (int) round( $a ) );
		}

		return null;
	}

	/**
	 * @param array<string,mixed> $ref      Reference computed values (camelCase keys).
	 * @param array<string,mixed> $built    Built computed values.
	 * @param array<string,mixed> $settings Clone Engine settings.
	 * @return array{pass:bool,checked:int,diffs:array<int,array<string,mixed>>}
	 */
	public static function g3( array $ref, array $built, array $settings ): array {
		$tol_c = (int) ( $settings['tol_colour'] ?? 0 );
		$tol_p = (float) ( $settings['tol_px'] ?? 1 );
		$diffs = array();

		foreach ( $ref as $prop => $want ) {
			$got = $built[ $prop ] ?? null;
			$ok  = false;

			if ( null !== $got ) {
				$ok = self::same( (string) $prop, (string) $want, (string) $got, $tol_c, $tol_p );
			}
			if ( ! $ok ) {
				$diffs[] = array( 'prop' => (string) $prop, 'want' => (string) $want, 'got' => null === $got ? '' : (string) $got );
			}
		}

		return array( 'pass' => array() === $diffs && array() !== $ref, 'checked' => count( $ref ), 'diffs' => $diffs );
	}

	private static function same( string $prop, string $a, string $b, int $tol_c, float $tol_p ): bool {
		$a = trim( $a );
		$b = trim( $b );

		if ( $a === $b ) {
			return true;
		}

		$ca = self::rgba( $a );
		$cb = self::rgba( $b );
		if ( null !== $ca && null !== $cb ) {
			return max( abs( $ca[0] - $cb[0] ), abs( $ca[1] - $cb[1] ), abs( $ca[2] - $cb[2] ), abs( $ca[3] - $cb[3] ) ) <= $tol_c;
		}
		if ( 1 === preg_match( '/^-?[\d.]+px$/', $a ) && 1 === preg_match( '/^-?[\d.]+px$/', $b ) && 1 !== preg_match( '/^(fontSize|letterSpacing)$/', $prop ) ) {
			return abs( (float) $a - (float) $b ) <= $tol_p;
		}
		if ( 'fontFamily' === $prop ) {
			return strtolower( trim( explode( ',', $a )[0], " \"'" ) ) === strtolower( trim( explode( ',', $b )[0], " \"'" ) );
		}

		return false;
	}

	/**
	 * G4: every wanted view must reach the threshold on its own. Missing views fail. Masks need a reason.
	 *
	 * @param array<int,array<string,mixed>> $views    { vw, scheme, match (0..100), masks: [ { selector, reason } ] }.
	 * @param array<string,mixed>            $settings Settings.
	 * @param array<int,string>              $wanted   Wanted views as "vw:scheme" (from Completeness `needed`).
	 * @return array<string,mixed>
	 */
	public static function g4( array $views, array $settings, array $wanted ): array {
		$min  = (float) ( $settings['visual_threshold'] ?? 99 );
		$rows = array();
		$seen = array();
		$bad  = array();

		foreach ( $views as $v ) {
			if ( ! is_array( $v ) || ! isset( $v['vw'], $v['match'] ) ) {
				continue;
			}
			$key = (int) $v['vw'] . ':' . ( 'dark' === ( $v['scheme'] ?? '' ) ? 'dark' : 'light' );
			$m   = max( 0.0, min( 100.0, (float) $v['match'] ) );
			$masks = array();

			foreach ( (array) ( $v['masks'] ?? array() ) as $mask ) {
				if ( ! is_array( $mask ) || '' === trim( (string) ( $mask['reason'] ?? '' ) ) ) {
					$bad[] = $key . ': a mask has no reason';
					continue;
				}
				$masks[] = array( 'selector' => sanitize_text_field( (string) ( $mask['selector'] ?? '' ) ), 'reason' => sanitize_text_field( (string) $mask['reason'] ) );
			}

			$seen[ $key ] = true;
			$rows[]       = array( 'view' => $key, 'match' => $m, 'pass' => $m >= $min, 'masks' => $masks );
		}

		$missing = array();
		foreach ( $wanted as $w ) {
			if ( ! isset( $seen[ $w ] ) ) {
				$missing[] = $w;
			}
		}

		$failed = array_values( array_map( static fn( $r ) => $r['view'], array_filter( $rows, static fn( $r ) => ! $r['pass'] ) ) );

		return array(
			'pass'      => array() === $failed && array() === $missing && array() === $bad && array() !== $rows,
			'threshold' => $min,
			'views'     => $rows,
			'failed'    => $failed,
			'missing'   => $missing,
			'problems'  => $bad,
		);
	}
}
