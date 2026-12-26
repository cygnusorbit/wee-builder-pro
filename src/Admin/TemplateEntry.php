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
use WeeBuilderPro\Conditions\Context;
use WeeBuilderPro\Elements\Scope;
use WeeBuilderPro\Templates\PostType;
use WeeBuilderPro\Templates\Resolver;

defined( 'ABSPATH' ) || exit;

/**
 * "Edit layout" admin bar node.
 */
final class TemplateEntry {

	public const NODE_ID = 'wee-builder-edit-template';

	/** Editor URL argument: the post the person was looking at (wee-patch-972). */
	public const PREVIEW_ARG = 'wee_preview';

	/** User meta prefix, one value per template (wee-patch-972). */
	public const META_PREFIX = '_wee_preview_post_';

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'admin_bar_menu', array( self::class, 'admin_bar' ) ) ) {
			add_action( 'admin_bar_menu', array( self::class, 'admin_bar' ), 90 );
		}

		// wee-patch-972: preview the post the person came from.
		if ( false === has_action( 'admin_init', array( self::class, 'remember_preview' ) ) ) {
			add_action( 'admin_init', array( self::class, 'remember_preview' ) );
			add_action( 'wee_builder_render_document', array( Scope::class, 'for_document' ) );
			add_filter( 'wee_builder_entry_url', array( self::class, 'entry_url' ), 10, 2 );
		}
	}

	/**
	 * `wee_builder_entry_url`: "Edit with Wee-Builder" on the lists and the edit screen. A post with no layout of its own is
	 * shown by a Theme Builder template, so that template opens (previewing the post), as the admin bar does on the page.
	 *
	 * @param mixed $url  Link to the post's own layout.
	 * @param mixed $post Post.
	 * @return mixed
	 */
	public static function entry_url( mixed $url, mixed $post = null ): mixed {
		if ( ! $post instanceof \WP_Post || Document::is_enabled( (int) $post->ID ) || self::is_new( $post ) ) {
			return $url;
		}

		$ctx              = Context::blank();
		$ctx['singular']  = true;
		$ctx['post_id']   = (int) $post->ID;
		$ctx['post_type'] = (string) $post->post_type;
		$ctx['author_id'] = (int) $post->post_author;
		$ctx['woo_product'] = 'product' === $post->post_type; // wee-patch-1086
		$ctx['logged_in'] = true;
		$ctx['roles']     = array_values( array_map( 'strval', (array) wp_get_current_user()->roles ) );

		foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
			$terms = get_the_terms( $post, $taxonomy );

			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$ctx['terms'][] = $taxonomy . ':' . (int) $term->term_id;
				}
			}
		}

		$id = Resolver::pick( 'single', $ctx );

		return $id > 0 && current_user_can( 'edit_post', $id ) ? self::editor_url( $id, (int) $post->ID ) : $url;
	}

	/**
	 * Not written yet: never saved, or a draft with no content (wee-patch-1341).
	 *
	 * @param \WP_Post $post Post.
	 */
	public static function is_new( \WP_Post $post ): bool {
		return 'auto-draft' === $post->post_status || ( 'draft' === $post->post_status && '' === trim( (string) $post->post_content ) );
	}

	/**
	 * Editor URL for a template, carrying the post it is being edited for.
	 *
	 * @param int $template Template id.
	 * @param int $own      Post being viewed (0 for none).
	 */
	public static function editor_url( int $template, int $own = 0 ): string {
		$url = EditorPage::url( $template );

		return $own > 0 ? add_query_arg( self::PREVIEW_ARG, $own, $url ) : $url;
	}

	/**
	 * `admin_init`: on the editor page, keep the post to preview for this user and template.
	 */
	public static function remember_preview(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only; saves a preview choice for a user who can edit the template.
		if ( ! isset( $_GET['page'], $_GET[ self::PREVIEW_ARG ] ) || EditorPage::SLUG !== sanitize_key( wp_unslash( (string) $_GET['page'] ) ) ) {
			return;
		}

		$template = EditorPage::requested_id();
		$preview  = absint( wp_unslash( (string) $_GET[ self::PREVIEW_ARG ] ) );
		// phpcs:enable

		if ( $template <= 0 || $preview <= 0 || ! current_user_can( 'edit_post', $template ) || ! current_user_can( 'read_post', $preview ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), self::META_PREFIX . $template, $preview );
	}

	/**
	 * The post saved for this user and template, or null.
	 *
	 * @param int $template Template id.
	 */
	public static function preview_for( int $template ): ?\WP_Post {
		if ( $template <= 0 || get_current_user_id() <= 0 ) {
			return null;
		}

		$id   = (int) get_user_meta( get_current_user_id(), self::META_PREFIX . $template, true );
		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof \WP_Post && ! in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) /* wee-patch-1346 */ && current_user_can( 'read_post', $post->ID ) ? $post : null;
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
		// wee-patch-972: the editor previews this post.

		$mine = $own > 0 ? get_post( $own ) : null;

		if ( $mine instanceof \WP_Post && ! Document::is_enabled( $own ) && ! self::is_new( $mine ) ) { // wee-patch-1341
			$bar->remove_node( \WeeBuilder\Admin\Entry::NODE_ID );

			$bar->add_node(
				array(
					'id'    => self::NODE_ID,
					'title' => esc_html__( 'Edit with Wee-Builder', 'wee-builder-pro' ),
					'href'  => self::editor_url( $id, $own ),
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
				'href'  => self::editor_url( $id, $own ),
			)
		);
	}
}
