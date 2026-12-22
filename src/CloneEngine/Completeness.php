<?php
/**
 * G1 capture completeness: what the spec still lacks, judged against the Capture settings. Pure.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Completeness {

	/**
	 * @param array<string,mixed> $spec     Site spec with `captures` ( [ { vw, scheme } ] ), `theme` and `states`.
	 * @param array<string,mixed> $settings Clone Engine settings.
	 * @return array<string,mixed> { complete, missing[], needed[], have[] }
	 */
	public static function check( array $spec, array $settings ): array {
		$have    = array();
		$dark    = false;
		$missing = array();

		foreach ( (array) ( $spec['captures'] ?? array() ) as $c ) {
			if ( is_array( $c ) && isset( $c['vw'] ) ) {
				$have[ (int) $c['vw'] . ':' . ( 'dark' === ( $c['scheme'] ?? '' ) ? 'dark' : 'light' ) ] = true;
			}
		}
		foreach ( (array) ( $spec['theme'] ?? array() ) as $t ) {
			if ( is_array( $t ) && ( (int) ( $t['dark_rules'] ?? 0 ) > 0 || 'dark' === ( $t['scheme'] ?? '' ) ) ) {
				$dark = true;
			}
		}

		$widths  = array_map( 'intval', array_filter( explode( ',', (string) ( $settings['breakpoints'] ?? '' ) ), 'strlen' ) );
		$schemes = ! empty( $settings['light_dark'] ) && $dark ? array( 'light', 'dark' ) : array( 'light' );
		$needed  = array();

		foreach ( $widths as $w ) {
			foreach ( $schemes as $s ) {
				$needed[] = $w . ':' . $s;
				if ( ! isset( $have[ $w . ':' . $s ] ) ) {
					$missing[] = sprintf( 'capture %dpx %s', $w, $s );
				}
			}
		}

		if ( ! empty( $settings['theme_capture'] ) && array() === (array) ( $spec['theme'] ?? array() ) ) {
			$missing[] = 'theme layer';
		}
		if ( ! empty( $settings['states'] ) && array() === (array) ( $spec['states'] ?? array() ) ) {
			$missing[] = 'hover, focus and active states';
		}

		return array( 'complete' => array() === $missing, 'missing' => $missing, 'needed' => $needed, 'have' => array_keys( $have ) );
	}
}
