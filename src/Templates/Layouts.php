<?php
/**
 * Layouts: a named set of sections (header, page title bar, content, footer) and the
 * conditions that say where it shows. The Global Layout fills what no layout fills.
 * Templates that carry their own conditions keep working when no layout has the slot.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Templates;

use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Conditions\Evaluator;
use WeeBuilderPro\Conditions\Rules;

defined( 'ABSPATH' ) || exit;

final class Layouts {

	public const OPTION = 'wee_layouts';

	public const SLOTS = array( 'header', 'title_bar', 'content', 'footer' );

	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_pro_template_types', array( self::class, 'template_types' ) ) ) {
			add_filter( 'wee_builder_pro_template_types', array( self::class, 'template_types' ) );
			add_filter( 'wee_builder_pro_condition_types', array( self::class, 'condition_types' ) );
			add_filter( 'wee_builder_pro_condition_context', array( self::class, 'context' ) );
		}
	}

	/** @param array<string,string> $types Template types. */
	public static function template_types( array $types ): array {
		$types['title_bar'] = __( 'Page Title Bar', 'wee-builder-pro' );

		return $types;
	}

	public static function condition_types( array $types ): array {
		$types['singular_type'] = array( 'label' => __( 'All single items of a type', 'wee-builder-pro' ), 'value' => 'post_type', 'weight' => 5 );
		$types['archive_type']  = array( 'label' => __( 'Archives of a type', 'wee-builder-pro' ), 'value' => 'post_type', 'weight' => 5 );
		$types['tax_archive']   = array( 'label' => __( 'All archives of a taxonomy', 'wee-builder-pro' ), 'value' => 'role', 'weight' => 6 );
		$types['date']          = array( 'label' => __( 'All date pages', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 6 );

		return $types;
	}

	public static function context( array $ctx ): array {
		$ctx['date'] = function_exists( 'is_date' ) && is_date();

		return $ctx;
	}

	/** Stored layouts, always well formed. */
	public static function data(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();
		$out = array( 'global' => self::slots( $raw['global'] ?? array() ), 'items' => array() );

		foreach ( (array) ( $raw['items'] ?? array() ) as $item ) {
			if ( ! is_array( $item ) || empty( $item['id'] ) ) {
				continue;
			}
			$out['items'][] = array(
				'id'    => sanitize_key( (string) $item['id'] ),
				'title' => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
				'rules' => self::rules( $item['rules'] ?? array() ),
				'slots' => self::slots( $item['slots'] ?? array() ),
			);
		}

		return $out;
	}

	/** Rules::sanitize() keeps 20 at a time; a layout may list many pages. */
	public static function rules( mixed $raw ): array {
		$out = array();

		foreach ( array_chunk( array_values( is_array( $raw ) ? $raw : array() ), Rules::MAX_RULES ) as $chunk ) {
			$out = array_merge( $out, Rules::sanitize( $chunk ) );
		}

		return $out;
	}

	private static function slots( mixed $raw ): array {
		$out = array();

		foreach ( self::SLOTS as $slot ) {
			$out[ $slot ] = is_array( $raw ) && isset( $raw[ $slot ] ) ? absint( $raw[ $slot ] ) : 0;
		}

		return $out;
	}

	public static function save( array $data ): void {
		update_option( self::OPTION, $data );
		Resolver::flush();
	}

	/** Slot that serves a template type ('' for types layouts do not place). */
	public static function slot_of( string $type ): string {
		if ( in_array( $type, PostType::PAGE_TYPES, true ) ) {
			return 'content';
		}

		return in_array( $type, array( 'header', 'footer', 'title_bar' ), true ) ? $type : '';
	}

	private static function usable( int $id, string $slot ): bool {
		if ( $id <= 0 || PostType::NAME !== get_post_type( $id ) || 'trash' === get_post_status( $id ) || self::slot_of( PostType::type_of( $id ) ) !== $slot ) {
			return false;
		}

		$left = \WeeBuilderPro\Demos\Scopes::narrow( array( array( 'id' => $id, 'priority' => PostType::priority_of( $id ), 'rules' => PostType::rules_of( $id ) ) ) );

		return array() !== $left;
	}

	/** The section a layout puts on this request for a template type, or 0. */
	public static function pick( string $type, ?array $ctx = null ): int {
		$slot = self::slot_of( $type );

		if ( '' === $slot ) {
			return 0;
		}

		$data = self::data();
		$ctx  = $ctx ?? Context::current();

		// A content section replaces page content only, never a normal request without one.
		foreach ( $data['items'] as $item ) {
			if ( Evaluator::matches( $item['rules'], $ctx ) && self::usable( $item['slots'][ $slot ], $slot ) ) {
				return $item['slots'][ $slot ];
			}
		}

		return self::usable( $data['global'][ $slot ], $slot ) ? $data['global'][ $slot ] : 0;
	}
}
