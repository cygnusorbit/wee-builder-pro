<?php
/**
 * Extended elements (Pro): Form, Popup, Slider, Off-Canvas and the motion
 * effect classes. Assets load only on pages that use them.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Extended;

use WeeBuilderPro\Elements\Extended as E;

defined( 'ABSPATH' ) || exit;

final class Module {

	private static bool $hooked = false;

	/**
	 * Motion classes: class => label.
	 *
	 * @return array<string,string>
	 */
	public static function motions(): array {
		return array(
			'wee-fx-fade-in'     => __( 'Fade in', 'wee-builder-pro' ),
			'wee-fx-fade-up'     => __( 'Fade up', 'wee-builder-pro' ),
			'wee-fx-fade-down'   => __( 'Fade down', 'wee-builder-pro' ),
			'wee-fx-slide-left'  => __( 'Slide from the left', 'wee-builder-pro' ),
			'wee-fx-slide-right' => __( 'Slide from the right', 'wee-builder-pro' ),
			'wee-fx-zoom-in'     => __( 'Zoom in', 'wee-builder-pro' ),
		);
	}

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		Forms::hooks();
		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 29 );
		add_filter( 'wee_builder_render_node', array( self::class, 'motion' ), 20, 2 );
	}

	/**
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array( new E\FormElement(), new E\Popup(), new E\Slider(), new E\OffCanvas() ) as $element ) {
			$registry->register( $element );
		}
	}

	/**
	 * Load the motion assets when a node carries a `wee-fx-*` class
	 * (added in the node's Advanced tab, "CSS classes").
	 *
	 * @param mixed $node        Node.
	 * @param mixed $editor_mode Editor canvas flag.
	 * @return mixed
	 */
	public static function motion( mixed $node, mixed $editor_mode = false ): mixed {
		if ( true === $editor_mode || ! is_array( $node ) ) {
			return $node;
		}

		$classes = isset( $node['advanced']['cssClass'] ) && is_string( $node['advanced']['cssClass'] ) ? $node['advanced']['cssClass'] : '';

		if ( '' !== $classes && str_contains( $classes, 'wee-fx-' ) ) {
			Assets::use();
		}

		return $node;
	}
}
