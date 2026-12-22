<?php
/**
 * Clone manifest: the work queue of one clone. Pure functions, no WordPress state.
 * Levels: page > section > element > widget. A parent can only pass when every child passed (bottom-up promotion).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Manifest {

	public const STATUSES = array( 'queued', 'mapped', 'built', 'scored', 'passed', 'gap' );
	public const LEVELS   = array( 'page', 'section', 'element', 'widget' );
	public const MAX      = 2000;
	public const VIA      = array( '', 'catalog', 'theme', 'fix' );

	/**
	 * Flatten a site spec: { pages: [ { name, children: [ { name, type, children: [...] } ] } ] }.
	 *
	 * @param mixed $spec Spec.
	 * @return array<int,array<string,mixed>>|string Units, or an error text.
	 */
	public static function from_spec( mixed $spec ): array|string {
		if ( ! is_array( $spec ) || empty( $spec['pages'] ) || ! is_array( $spec['pages'] ) ) {
			return 'The spec needs a `pages` list.';
		}

		$units = array();
		$n     = 0;

		foreach ( array_values( $spec['pages'] ) as $page ) {
			$err = self::walk( $page, 0, '', $units, $n );
			if ( null !== $err ) {
				return $err;
			}
		}

		return $units;
	}

	/**
	 * @param mixed                            $node  Node.
	 * @param array<int,array<string,mixed>>   $units Output.
	 */
	private static function walk( mixed $node, int $level, string $parent, array &$units, int &$n ): ?string {
		if ( ! is_array( $node ) ) {
			return 'Every node must be an object.';
		}
		if ( $level >= count( self::LEVELS ) ) {
			return 'The spec nests deeper than page, section, element, widget.';
		}
		if ( ++$n > self::MAX ) {
			return sprintf( 'The spec has more than %d units.', self::MAX );
		}

		$id      = 'u' . $n;
		$units[] = array(
			'id'     => $id,
			'level'  => self::LEVELS[ $level ],
			'parent' => $parent,
			'name'   => substr( sanitize_text_field( (string) ( $node['name'] ?? $id ) ), 0, 120 ),
			'type'   => substr( sanitize_key( (string) ( $node['type'] ?? '' ) ), 0, 60 ),
			'status' => 'queued',
			'via'    => '',
			'ref'    => substr( sanitize_text_field( (string) ( $node['ref'] ?? '' ) ), 0, 200 ),
		);

		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			$err = self::walk( $child, $level + 1, $id, $units, $n );
			if ( null !== $err ) {
				return $err;
			}
		}

		return null;
	}

	/**
	 * @param array<int,array<string,mixed>> $units Units.
	 * @return array<int,string> Ids of the direct children.
	 */
	public static function children( array $units, string $id ): array {
		$out = array();

		foreach ( $units as $u ) {
			if ( $u['parent'] === $id ) {
				$out[] = $u['id'];
			}
		}

		return $out;
	}

	/**
	 * Set one unit's status. Passing needs every child passed.
	 *
	 * @param array<int,array<string,mixed>> $units Units.
	 * @return array<int,array<string,mixed>>|string New units or an error text.
	 */
	public static function set_status( array $units, string $id, string $status, string $via = '' ): array|string {
		if ( ! in_array( $status, self::STATUSES, true ) ) {
			return sprintf( 'Unknown status "%s".', $status );
		}
		if ( ! in_array( $via, self::VIA, true ) ) {
			return 'via must be "catalog", "theme" or "fix".';
		}

		$status_of = array();
		foreach ( $units as $u ) {
			$status_of[ $u['id'] ] = $u['status'];
		}
		if ( ! isset( $status_of[ $id ] ) ) {
			return sprintf( 'No unit "%s".', $id );
		}

		if ( 'passed' === $status ) {
			foreach ( self::children( $units, $id ) as $c ) {
				if ( 'passed' !== $status_of[ $c ] ) {
					return sprintf( 'Unit %s cannot pass: child %s is %s.', $id, $c, $status_of[ $c ] );
				}
			}
		}

		foreach ( $units as $i => $u ) {
			if ( $u['id'] === $id ) {
				$units[ $i ]['status'] = $status;
				if ( '' !== $via ) {
					$units[ $i ]['via'] = $via;
				}
			}
		}

		return $units;
	}

	/**
	 * Counts by status and by level.
	 *
	 * @param array<int,array<string,mixed>> $units Units.
	 * @return array<string,mixed>
	 */
	public static function summary( array $units ): array {
		$by = array_fill_keys( self::STATUSES, 0 );

		foreach ( $units as $u ) {
			++$by[ $u['status'] ];
		}

		return array( 'total' => count( $units ), 'by_status' => $by, 'done' => count( $units ) > 0 && count( $units ) === $by['passed'] );
	}

	/**
	 * Coverage per section: units mapped natively (via catalog) against units that needed a fix.
	 *
	 * @param array<int,array<string,mixed>> $units Units.
	 * @return array<int,array<string,mixed>>
	 */
	public static function coverage( array $units ): array {
		$owner = array();
		foreach ( $units as $u ) {
			$owner[ $u['id'] ] = 'section' === $u['level'] ? $u['id'] : ( $owner[ $u['parent'] ] ?? '' );
		}

		$rows = array();
		foreach ( $units as $u ) {
			if ( 'section' === $u['level'] ) {
				$rows[ $u['id'] ] = array( 'section' => $u['id'], 'name' => $u['name'], 'native' => 0, 'fixed' => 0, 'open' => 0 );
			}
		}
		foreach ( $units as $u ) {
			$s = $owner[ $u['id'] ] ?? '';
			if ( '' === $s || ! isset( $rows[ $s ] ) || 'section' === $u['level'] && '' === $u['via'] ) {
				continue;
			}
			if ( 'catalog' === $u['via'] || 'theme' === $u['via'] ) {
				++$rows[ $s ]['native'];
			} elseif ( 'fix' === $u['via'] ) {
				++$rows[ $s ]['fixed'];
			} else {
				++$rows[ $s ]['open'];
			}
		}
		foreach ( $rows as $k => $r ) {
			$mapped              = $r['native'] + $r['fixed'];
			$rows[ $k ]['ratio'] = $mapped > 0 ? round( $r['native'] / $mapped, 3 ) : null;
		}

		return array_values( $rows );
	}

	/**
	 * Ledger row cleaning. Layers and statuses are fixed lists.
	 *
	 * @param mixed $raw Raw row.
	 * @return array<string,mixed>
	 */
	public static function clean_gap( mixed $raw ): array {
		$raw    = is_array( $raw ) ? $raw : array();
		$layers = array( 'token', 'style-group', 'motion', 'extras', 'element', 'mcp-ability', 'theme-option', 'other' );
		$stat   = array( 'open', 'fixed', 'accepted', 'wontfix' );
		$layer  = (string) ( $raw['layer'] ?? 'other' );
		$status = (string) ( $raw['status'] ?? 'open' );

		return array(
			'gap'     => substr( sanitize_text_field( (string) ( $raw['gap'] ?? '' ) ), 0, 300 ),
			'unit'    => substr( sanitize_key( (string) ( $raw['unit'] ?? '' ) ), 0, 20 ),
			'layer'   => in_array( $layer, $layers, true ) ? $layer : 'other',
			'patch'   => substr( sanitize_text_field( (string) ( $raw['patch'] ?? '' ) ), 0, 40 ),
			'proof'   => substr( sanitize_text_field( (string) ( $raw['proof'] ?? '' ) ), 0, 300 ),
			'status'  => in_array( $status, $stat, true ) ? $status : 'open',
			'reason'  => substr( sanitize_text_field( (string) ( $raw['reason'] ?? '' ) ), 0, 300 ),
		);
	}
}
