<?php
/**
 * Admin bar link from a page that is drawn by a Theme Builder template to that template's editor.
 *
 * @package WeeBuilderPro
 */

declare( strict_types=1 );

namespace WeeBuilderPro\Admin;

use WeeBuilder\Admin\EditorPage;
use WeeBuilder\Document;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

defined( 'ABSPATH' ) || exit;

/**
 * "Edit layout" admin bar node.
 */
final class TemplateEntry {

	public const NODE_ID = 'wee-builder-edit-template';

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'admin_bar_menu', array( self::class, 'admin_bar' ) ) ) {
			add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 90 );
		}
	}

	/**
	 * `admin_bar_menu`: link to the template that draws the page being viewed.
	 *
	 * @param mixed $bar Admin bar.
	 */
	public static function admin_bar( mixed $bar ): void {
		if ( ! $bar instanceof \WP_Admin_Bar || is_admin() || ! is_singular() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$id = Resolver::pick( 'single' );

		if ( $id <= 0 || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}

		// wee-patch-866: a post whose own content is not built keeps ONE button, and it opens the template.
		$own = (int) get_queried_object_id();

		if ( $own > 0 && ! Document::is_enabled( $own ) ) {
			$bar->remove_node( \WeeBuilder\Admin\Entry::NODE_ID );

			$bar->add_node(
				array(
					'id'    => self::NODE_ID,
					'title' => esc_html__( 'Edit with Wee-Builder', 'wee-builder-pro' ),
					'href'  => EditorPage::url( $id ),
					'meta'  => array( 'title' => get_the_title( $id ) ),
				)
			);

			return;
		}

		$bar->add_node(
			array(
				'id'    => self::NODE_ID,
				'title' => esc_html(
					sprintf(
						/* translators: %s: template title */
						__( 'Edit layout (%s)', 'wee-builder-pro' ),
						get_the_title( $id )
					)
				),
				'href'  => EditorPage::url( $id ),
			)
		);
	}
}
