<?php
/**
 * Sidebar: a registered WordPress widget area (Appearance > Widgets).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpSidebar extends WpElement {

	public function type(): string {
		return 'wp-sidebar';
	}

	public function label(): string {
		return __( 'Sidebar', 'wee-builder-pro' );
	}

	/**
	 * Registered widget areas, id => name.
	 *
	 * @return array<string,string>
	 */
	private function areas(): array {
		$out = array( '' => __( '— Choose a widget area —', 'wee-builder-pro' ) );

		foreach ( isset( $GLOBALS['wp_registered_sidebars'] ) && is_array( $GLOBALS['wp_registered_sidebars'] ) ? $GLOBALS['wp_registered_sidebars'] : array() as $id => $sidebar ) {
			$out[ (string) $id ] = isset( $sidebar['name'] ) ? wp_strip_all_tags( (string) $sidebar['name'] ) : (string) $id;
		}

		return $out;
	}

	public function schema(): array {
		return array( $this->f_select( 'area', __( 'Widget area', 'wee-builder-pro' ), $this->areas(), '' ) );
	}

	public function placeholder( array $node ): string {
		return __( 'Sidebar: choose a widget area (and add widgets to it) in the settings.', 'wee-builder-pro' );
	}

	public function render( array $node, string $children_html ): string {
		$area = $this->string( $node, 'area' );

		if ( '' === $area || ! isset( $this->areas()[ $area ] ) || ! is_active_sidebar( $area ) ) {
			return '';
		}

		ob_start();
		dynamic_sidebar( $area );

		return '<div class="wee-wp wee-wp--sidebar">' . (string) ob_get_clean() . '</div>';
	}
}
