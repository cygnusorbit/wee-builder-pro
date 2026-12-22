<?php
/**
 * Clone mapper: unit -> element type, theme feature or gap. Pure: the catalog, ledger and rules come in as arguments.
 *
 * Order: page and theme sections (theme first) > theme features that must not become elements > exact catalog type
 * > alias > fuzzy match at the Mapping score > gap.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Mapper {

	/** Capture kinds and plain tags that have an element of another name. */
	private const ALIAS = array(
		'box'     => 'container',
		'div'     => 'container',
		'section' => 'container',
		'main'    => 'container',
		'article' => 'container',
		'aside'   => 'container',
		'ul'      => 'link-list',
		'ol'      => 'link-list',
		'a'       => 'button',
		'img'     => 'image',
		'p'       => 'text',
		'span'    => 'text',
		'nav'     => 'nav-menu',
		'form'    => 'form',
	);

	/** Site-wide features the theme owns: an element for them would duplicate a theme option. */
	private const THEME = array(
		'breadcrumb'   => 'Breadcrumb option',
		'breadcrumbs'  => 'Breadcrumb option',
		'back-to-top'  => 'Back to top option',
		'sticky-header' => 'Sticky header option',
		'sticky-bar'   => 'Sticky header option',
		'footer-columns' => 'Footer template',
		'header'       => 'Header template',
		'footer'       => 'Footer template',
		'social-bar'   => 'Social bar option',
	);

	/**
	 * @param array<int,array<string,mixed>> $units    Manifest units.
	 * @param array<string,string>           $catalog  Element type => label.
	 * @param array<int,array<string,mixed>> $gaps     Existing ledger rows.
	 * @param int                            $min      Fuzzy score needed (50..100).
	 * @param bool                           $block    Block elements that duplicate theme features.
	 * @return array{units:array<int,array<string,mixed>>,new_gaps:array<int,array<string,mixed>>,report:array<int,array<string,mixed>>}
	 */
	public static function map( array $units, array $catalog, array $gaps, int $min = 80, bool $block = true ): array {
		$report   = array();
		$new_gaps = array();
		$known    = array();

		foreach ( $gaps as $g ) {
			$known[ strtolower( (string) ( $g['gap'] ?? '' ) ) ] = $g;
		}

		foreach ( $units as $i => $u ) {
			if ( 'queued' !== $u['status'] ) {
				continue;
			}

			$r = self::one( $u, $catalog, $min, $block );

			$units[ $i ]['status']  = 'gap' === $r['outcome'] ? 'gap' : 'mapped';
			$units[ $i ]['via']     = $r['via'];
			$units[ $i ]['element'] = $r['element'];
			$units[ $i ]['score']   = $r['score'];

			if ( 'gap' === $r['outcome'] ) {
				$text = sprintf( 'No element for "%s" (unit %s, %s)', (string) $u['type'], (string) $u['id'], (string) $u['level'] );
				$row  = $known[ strtolower( $text ) ] ?? null;

				if ( null === $row ) {
					$new_gaps[]                = array( 'gap' => $text, 'unit' => (string) $u['id'], 'layer' => 'element', 'status' => 'open' );
					$known[ strtolower( $text ) ] = true;
				}
				$r['hint'] = self::hint( (string) $u['type'], $gaps );
			}

			$report[] = array( 'unit' => $u['id'] ) + $r;
		}

		return array( 'units' => $units, 'new_gaps' => $new_gaps, 'report' => $report );
	}

	/**
	 * @param array<string,mixed>  $u       Unit.
	 * @param array<string,string> $catalog Catalog.
	 * @return array<string,mixed> outcome (page|theme|catalog|alias|fuzzy|gap), via, element, score, note
	 */
	private static function one( array $u, array $catalog, int $min, bool $block ): array {
		$type = (string) $u['type'];
		$out  = array( 'outcome' => 'gap', 'via' => 'fix', 'element' => '', 'score' => 0, 'note' => '' );

		if ( 'page' === $u['level'] ) {
			return array( 'outcome' => 'page', 'via' => 'theme', 'element' => '', 'score' => 100, 'note' => 'A WordPress page.' ) ;
		}
		if ( $block && isset( self::THEME[ $type ] ) ) {
			return array( 'outcome' => 'theme', 'via' => 'theme', 'element' => '', 'score' => 100, 'note' => self::THEME[ $type ] );
		}
		if ( isset( $catalog[ $type ] ) ) {
			return array( 'outcome' => 'catalog', 'via' => 'catalog', 'element' => $type, 'score' => 100, 'note' => '' );
		}
		if ( isset( self::ALIAS[ $type ] ) && isset( $catalog[ self::ALIAS[ $type ] ] ) ) {
			return array( 'outcome' => 'alias', 'via' => 'catalog', 'element' => self::ALIAS[ $type ], 'score' => 95, 'note' => sprintf( '"%s" is a %s', $type, self::ALIAS[ $type ] ) );
		}

		$best  = '';
		$score = 0.0;
		foreach ( $catalog as $t => $label ) {
			similar_text( $type, (string) $t, $a );
			similar_text( $type, sanitize_key( (string) $label ), $b );
			$s = max( $a, $b );
			if ( $s > $score ) {
				$score = $s;
				$best  = (string) $t;
			}
		}

		if ( '' !== $type && $score >= $min ) {
			return array( 'outcome' => 'fuzzy', 'via' => 'catalog', 'element' => $best, 'score' => (int) round( $score ), 'note' => 'Closest element; check it.' );
		}

		$out['score'] = (int) round( $score );
		$out['note']  = '' !== $best ? sprintf( 'Closest is "%s" at %d%%, below the %d%% needed.', $best, (int) round( $score ), $min ) : 'Nothing close in the catalog.';

		return $out;
	}

	/**
	 * A fixed ledger row that mentions the same type: the fix may already exist.
	 *
	 * @param array<int,array<string,mixed>> $gaps Ledger.
	 */
	private static function hint( string $type, array $gaps ): string {
		foreach ( $gaps as $g ) {
			if ( 'fixed' === ( $g['status'] ?? '' ) && '' !== $type && false !== stripos( (string) ( $g['gap'] ?? '' ), $type ) ) {
				return sprintf( 'Ledger: "%s" was fixed in patch %s.', (string) $g['gap'], (string) ( $g['patch'] ?? '?' ) );
			}
		}

		return '';
	}
}
