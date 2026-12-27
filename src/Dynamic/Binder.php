<?php
/**
 * Applies the dynamic bindings of a node (`advanced.dynamic`) at render time.
 *
 * The stored document keeps the static value; the rendered copy gets the
 * tag's value in its place. Text goes into plain-text controls as is (the
 * element escapes it), and into rich-text controls escaped; urls are cleaned;
 * images become the usual `{ id, url, alt }`.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Dynamic;

use WeeBuilder\Elements\Element;
use WeeBuilder\Support\RichText;

defined( 'ABSPATH' ) || exit;

final class Binder {

	/**
	 * Hook into Core. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_render_node', array( self::class, 'bind' ) ) ) {
			add_filter( 'wee_builder_render_node', array( self::class, 'bind' ), 10, 3 );
			add_filter( 'wee_builder_dynamic_tags', array( Tags::class, 'for_editor' ) );
		}
	}

	/**
	 * `wee_builder_render_node`.
	 *
	 * @param mixed $node        Node.
	 * @param mixed $editor_mode Whether the editor canvas is rendering.
	 * @param mixed $element     The element.
	 */
	public static function bind( mixed $node, mixed $editor_mode = false, mixed $element = null ): mixed {
		if ( ! is_array( $node ) || empty( $node['advanced']['dynamic'] ) || ! is_array( $node['advanced']['dynamic'] ) ) {
			return $node;
		}

		$types = $element instanceof Element ? self::field_types( $element ) : array();

		foreach ( $node['advanced']['dynamic'] as $key => $binding ) {
			if ( ! is_string( $key ) || ! is_array( $binding ) || ! isset( $binding['tag'] ) || ! is_string( $binding['tag'] ) ) {
				continue;
			}

			$args  = isset( $binding['args'] ) && is_array( $binding['args'] ) ? array_map( 'strval', array_filter( $binding['args'], 'is_scalar' ) ) : array();
			$value = Tags::resolve( $binding['tag'], $args );
			$type  = $types[ $key ] ?? 'text';
			$markup = true === ( Tags::all()[ $binding['tag'] ]['markup'] ?? false ) && 'richtext' === $type && is_string( $value ) && '' !== $value;
			$value  = $markup ? RichText::kses( $value ) : self::coerce( $value, $type );

			if ( null === $value ) {
				// wee-patch-1400: a picture has no text label; it stays empty, as live.
				if ( true === $editor_mode && 'image' !== $type ) {
					$label = Tags::all()[ $binding['tag'] ]['label'] ?? $binding['tag'];
					$value = self::coerce( '{' . $label . '}', $type );
				}

				if ( null === $value ) {
					$value = 'image' === $type ? array() : '';
				}
			}

			$node['content'][ $key ] = $value;
		}

		return $node;
	}

	/**
	 * Field key => control type of an element.
	 *
	 * @param Element $element Element.
	 * @return array<string,string>
	 */
	private static function field_types( Element $element ): array {
		$out = array();

		foreach ( $element->field_schema() as $field ) {
			if ( isset( $field['key'], $field['type'] ) && is_string( $field['key'] ) && is_string( $field['type'] ) ) {
				$out[ $field['key'] ] = $field['type'];
			}
		}

		return $out;
	}

	/**
	 * Fit a tag value to a control type.
	 *
	 * @param mixed  $value Tag value (string, image array, null).
	 * @param string $type  Control type.
	 */
	private static function coerce( mixed $value, string $type ): mixed {
		if ( null === $value || '' === $value || array() === $value ) {
			return null;
		}

		if ( 'image' === $type ) {
			if ( is_array( $value ) ) {
				return array(
					'id'  => (int) ( $value['id'] ?? 0 ),
					'url' => esc_url_raw( (string) ( $value['url'] ?? '' ) ),
					'alt' => (string) ( $value['alt'] ?? '' ),
				);
			}

			return is_string( $value ) ? array( 'id' => 0, 'url' => esc_url_raw( $value ), 'alt' => '' ) : null;
		}

		if ( is_array( $value ) ) {
			$value = (string) ( $value['url'] ?? '' );
		}

		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = (string) $value;

		if ( 'url' === $type ) {
			return esc_url_raw( $value );
		}

		if ( 'link' === $type ) {
			$url = esc_url_raw( $value );

			return '' === $url ? null : array( 'url' => $url, 'target' => '', 'rel' => '' );
		}

		if ( 'richtext' === $type ) {
			return esc_html( $value );
		}

		return $value;
	}
}
