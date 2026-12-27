<?php
/**
 * Appearance > Menus: add an Off Canvas toggle link to a menu.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\OffCanvas;

use WeeBuilderPro\Admin\OffCanvasList;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public static function hooks(): void {
		if ( false === has_action( 'load-nav-menus.php', array( self::class, 'add' ) ) ) {
			add_action( 'load-nav-menus.php', array( self::class, 'add' ) );
		}
	}

	public static function add(): void {
		add_meta_box( 'wee-oc-menu', __( 'Off Canvas Toggle', 'wee-builder-pro' ), array( self::class, 'render' ), 'nav-menus', 'side', 'low' );
	}

	public static function render(): void {
		$items = get_posts(
			array(
				'post_type'   => OffCanvasList::CPT,
				'post_status' => 'publish',
				'numberposts' => 100,
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);
		if ( array() === $items ) {
			echo '<p>' . esc_html__( 'No Off Canvas have been created yet.', 'wee-builder-pro' ) . '</p>';
			return;
		}
		echo '<p><select class="widefat" id="wee-oc-menu-item" aria-label="' . esc_attr__( 'Off Canvas item', 'wee-builder-pro' ) . '">';
		foreach ( $items as $item ) {
			echo '<option value="' . (int) $item->ID . '">' . esc_html( '' !== $item->post_title ? $item->post_title : '#' . $item->ID ) . '</option>';
		}
		echo '</select></p><p><button type="button" class="button right" id="wee-oc-menu-add">' . esc_html__( 'Add to Menu', 'wee-builder-pro' ) . '</button><span class="spinner"></span></p><br class="clear">';
		echo '<script>document.getElementById("wee-oc-menu-add").addEventListener("click",function(){var s=document.getElementById("wee-oc-menu-item");if(window.wpNavMenu){window.wpNavMenu.addLinkToMenu("#wee-oc__"+s.value,s.options[s.selectedIndex].text);}});</script>';
	}
}
