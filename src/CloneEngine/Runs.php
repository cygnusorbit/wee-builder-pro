<?php
/**
 * Clone runs: one record per clone, kept in one option. A run holds the site spec name, the manifest and the gap ledger.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Runs {

	public const OPTION = 'wee_pro_clone_runs';
	public const KEEP   = 20;

	/**
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array {
		$raw = get_option( self::OPTION, array() );

		return is_array( $raw ) ? $raw : array();
	}

	public static function get( string $id ): ?array {
		$all = self::all();

		return isset( $all[ $id ] ) && is_array( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * @param array<string,mixed> $run Run.
	 */
	public static function put( string $id, array $run ): void {
		$all        = self::all();
		$all[ $id ] = $run;

		if ( count( $all ) > self::KEEP ) {
			uasort( $all, static fn( $a, $b ) => (int) ( $b['updated'] ?? 0 ) <=> (int) ( $a['updated'] ?? 0 ) );
			$all = array_slice( $all, 0, self::KEEP, true );
		}

		update_option( self::OPTION, $all, false );
	}

	/**
	 * A run is allowed only while the engine is on.
	 */
	public static function allowed(): bool {
		$s = Settings::get();

		return ! empty( $s['enabled'] );
	}
}
