<?php
/**
 * The gate book of a run: G1..G11. `not_run` is never a pass. The run is complete only when every gate passes.
 * Owner sign-off is a separate decision and is not recorded here.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Gates {

	public const NAMES = array(
		'g1'  => 'Capture complete',
		'g2'  => 'Editability',
		'g3'  => 'Computed values 1:1',
		'g4'  => 'Visual match',
		'g5'  => 'Side-by-side review',
		'g6'  => 'Behaviour',
		'g7'  => 'Four browsers',
		'g8'  => 'Buildable through MCP',
		'g9'  => 'Kit saved and ledger updated',
		'g10' => 'Content rule',
		'g11' => 'Theme utilisation',
	);

	public const STATUS = array( 'pass', 'fail', 'not_run' );

	/**
	 * @param array<string,mixed> $book Stored gates.
	 * @return array<string,mixed>
	 */
	public static function summary( array $book ): array {
		$rows = array();
		$pass = 0;
		$not  = array();

		foreach ( self::NAMES as $id => $name ) {
			$g      = isset( $book[ $id ] ) && is_array( $book[ $id ] ) && in_array( $book[ $id ]['status'] ?? '', self::STATUS, true ) ? $book[ $id ] : array( 'status' => 'not_run' );
			$rows[] = array( 'gate' => $id, 'name' => $name, 'status' => $g['status'], 'evidence' => (string) ( $g['evidence'] ?? '' ), 'date' => (string) ( $g['date'] ?? '' ) );

			if ( 'pass' === $g['status'] ) {
				++$pass;
			} elseif ( 'not_run' === $g['status'] ) {
				$not[] = $id;
			}
		}

		return array( 'gates' => $rows, 'passed' => $pass, 'of' => count( self::NAMES ), 'not_run' => $not, 'complete' => count( self::NAMES ) === $pass );
	}

	/**
	 * @param array<string,mixed> $book Stored gates.
	 * @return array<string,mixed>|string New book, or an error text.
	 */
	public static function record( array $book, string $gate, string $status, string $evidence ): array|string {
		if ( ! isset( self::NAMES[ $gate ] ) ) {
			return sprintf( 'Unknown gate "%s".', $gate );
		}
		if ( ! in_array( $status, self::STATUS, true ) ) {
			return 'status must be pass, fail or not_run.';
		}
		if ( 'pass' === $status && '' === trim( $evidence ) ) {
			return 'A pass needs evidence (numbers, screenshots, a link).';
		}

		$book[ $gate ] = array( 'status' => $status, 'evidence' => substr( sanitize_text_field( $evidence ), 0, 500 ), 'date' => gmdate( 'Y-m-d' ) );

		return $book;
	}
}
