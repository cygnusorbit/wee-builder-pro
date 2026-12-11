<?php
/**
 * Base of the module elements (BuddyPress, EDD, myCRED): a shared stylesheet,
 * an editor note and a safe way to run a shortcode.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Module;

use WeeBuilderPro\Elements\Scope;
use WeeBuilderPro\Elements\ThemeElement;

defined( 'ABSPATH' ) || exit;

abstract class ModuleElement extends ThemeElement {

	/**
	 * Enqueue the shared module stylesheet (registered lazily: block themes
	 * render before `wp_enqueue_scripts`).
	 */
	public static function enqueue_style(): void {
		if ( ! wp_style_is( 'wee-pro-modules', 'registered' ) ) {
			wp_register_style( 'wee-pro-modules', plugins_url( 'assets/modules.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}

		wp_enqueue_style( 'wee-pro-modules' );
	}

	/**
	 * A dashed note shown in the editor only.
	 *
	 * @param string $text Text.
	 */
	protected static function note( string $text ): string {
		return Scope::is_preview() ? '<div class="wee-module-note">' . esc_html( $text ) . '</div>' : '';
	}

	/**
	 * Run a shortcode, or return '' when it does not exist.
	 *
	 * @param string               $tag  Shortcode tag.
	 * @param array<string,string> $atts Attributes.
	 */
	protected static function shortcode( string $tag, array $atts = array() ): string {
		if ( ! shortcode_exists( $tag ) ) {
			return '';
		}

		$parts = '';

		foreach ( $atts as $key => $value ) {
			$parts .= ' ' . sanitize_key( $key ) . '="' . esc_attr( $value ) . '"';
		}

		return do_shortcode( '[' . $tag . $parts . ']' );
	}

	/**
	 * Columns and gap (px) of a grid, from the node, clamped.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array{0:int,1:int}
	 */
	protected function grid( array $node ): array {
		$columns = $this->content( $node, 'columns' );
		$gap     = $this->content( $node, 'gap' );

		return array(
			is_numeric( $columns ) ? max( 1, min( 6, (int) $columns ) ) : 3,
			is_numeric( $gap ) ? max( 0, min( 80, (int) $gap ) ) : 24,
		);
	}

	/**
	 * The grid number field (how many items).
	 *
	 * @return array<string,mixed>
	 */
	protected static function number_field( int $default = 8 ): array {
		return array( 'key' => 'number', 'label' => __( 'How many', 'wee-builder-pro' ), 'type' => 'number', 'min' => 1, 'max' => 24, 'step' => 1, 'default' => $default );
	}

	/**
	 * Columns and gap fields.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	protected static function grid_fields(): array {
		return array(
			array( 'key' => 'columns', 'label' => __( 'Columns', 'wee-builder-pro' ), 'type' => 'number', 'min' => 1, 'max' => 6, 'step' => 1, 'default' => 4 ),
			array( 'key' => 'gap', 'label' => __( 'Gap', 'wee-builder-pro' ), 'type' => 'number', 'min' => 0, 'max' => 80, 'step' => 2, 'unit' => 'px', 'default' => 24 ),
		);
	}

	/**
	 * Wrap cards in a responsive grid.
	 *
	 * @param array<string,mixed> $node  Node.
	 * @param string[]            $cards Card markup (already safe).
	 * @param string              $class Extra class.
	 */
	protected function grid_html( array $node, array $cards, string $class ): string {
		[ $columns, $gap ] = $this->grid( $node );

		self::enqueue_style();

		return '<div class="wee-module-grid ' . esc_attr( $class ) . '" style="--wee-cols:' . $columns . ';--wee-gap:' . $gap . 'px">' . implode( '', $cards ) . '</div>';
	}
}
