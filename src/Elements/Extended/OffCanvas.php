<?php
/**
 * Off-Canvas: a button that slides a panel in from the left or right. The
 * panel holds rich text, a WordPress menu, or both.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Extended;

use WeeBuilder\Support\RichText;
use WeeBuilderPro\Elements\ThemeElement;
use WeeBuilderPro\Extended\Assets;

defined( 'ABSPATH' ) || exit;

final class OffCanvas extends ThemeElement {

	public function type(): string {
		return 'off-canvas';
	}

	public function label(): string {
		return __( 'Off-Canvas', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'extended';
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'align' );
	}

	/**
	 * Menus: id => name.
	 *
	 * @return array<string,string>
	 */
	public static function menu_options(): array {
		$out = array( '0' => __( '— No menu —', 'wee-builder-pro' ) );

		foreach ( wp_get_nav_menus() as $menu ) {
			$out[ (string) $menu->term_id ] = $menu->name;
		}

		return $out;
	}

	public function schema(): array {
		return array(
			array( 'key' => 'label', 'label' => __( 'Button text', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Menu', 'wee-builder-pro' ) ),
			array(
				'key'     => 'side',
				'label'   => __( 'Opens from', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array( 'right' => __( 'Right', 'wee-builder-pro' ), 'left' => __( 'Left', 'wee-builder-pro' ) ),
				'default' => 'right',
			),
			array( 'key' => 'menu', 'label' => __( 'Menu in the panel', 'wee-builder-pro' ), 'type' => 'select', 'options' => self::menu_options(), 'default' => '0' ),
			array( 'key' => 'body', 'label' => __( 'Panel content', 'wee-builder-pro' ), 'type' => 'richtext', 'default' => '' ),
		);
	}

	public function render( array $node, string $children_html ): string {
		Assets::use();

		$id    = 'wee-oc-' . sanitize_html_class( isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : 'x' );
		$side  = 'left' === $this->string( $node, 'side' ) ? 'left' : 'right';
		$label = $this->string( $node, 'label' );
		$menu  = (int) $this->string( $node, 'menu' );
		$nav   = '';

		if ( $menu > 0 && isset( self::menu_options()[ (string) $menu ] ) ) {
			$nav = '<nav class="wee-offcanvas__nav" aria-label="' . esc_attr__( 'Menu', 'wee-builder-pro' ) . '">' . (string) wp_nav_menu( array( 'menu' => $menu, 'container' => false, 'echo' => false, 'fallback_cb' => false, 'depth' => 3 ) ) . '</nav>';
		}

		return '<div class="wee-offcanvas wee-offcanvas--' . $side . '" data-wee-offcanvas>'
			. '<button type="button" class="wee-offcanvas__toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">' . esc_html( '' !== $label ? $label : __( 'Menu', 'wee-builder-pro' ) ) . '</button>'
			. '<div class="wee-offcanvas__overlay" data-wee-close></div>'
			. '<aside class="wee-offcanvas__panel" id="' . esc_attr( $id ) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr( '' !== $label ? $label : __( 'Menu', 'wee-builder-pro' ) ) . '" tabindex="-1">'
			. '<button type="button" class="wee-offcanvas__close" data-wee-close aria-label="' . esc_attr__( 'Close', 'wee-builder-pro' ) . '">&times;</button>'
			. $nav . '<div class="wee-offcanvas__body">' . RichText::kses( $this->string( $node, 'body' ) ) . '</div></aside></div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Off-Canvas', 'wee-builder-pro' );
	}
}
