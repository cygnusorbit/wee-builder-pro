<?php
/**
 * Preview URL of a Theme Builder template: a real page that the template draws.
 *
 * @package WeeBuilderPro
 */

declare( strict_types=1 );

namespace WeeBuilderPro\Admin;

use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Filter `wee_builder_view_url` for templates.
 */
final class TemplatePreview {

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'wee_builder_view_url', array( self::class, 'url' ) ) ) {
			add_filter( 'wee_builder_view_url', array( self::class, 'url' ), 10, 2 );
		}
	}

	/**
	 * @param mixed $url  Default URL.
	 * @param mixed $post Edited post.
	 * @return mixed
	 */
	public static function url( mixed $url, mixed $post = null ): mixed {
		if ( ! $post instanceof \WP_Post || PostType::NAME !== $post->post_type ) {
			return $url;
		}

		$type = PostType::type_of( (int) $post->ID );

		switch ( $type ) {
			case 'single':
				// wee-patch-1341: first the item the person came from.
				$from = TemplateEntry::preview_for( (int) $post->ID );

				if ( null !== $from ) {
					$link = 'publish' === $from->post_status ? get_permalink( $from ) : get_preview_post_link( $from );

					if ( is_string( $link ) && '' !== $link ) {
						return $link;
					}
				}

				$found = get_posts(
					array(
						'post_type'        => self::single_type( (int) $post->ID ),
						'post_status'      => 'publish',
						'numberposts'      => 1,
						'orderby'          => 'date',
						'order'            => 'DESC',
						'fields'           => 'ids',
						'no_found_rows'    => true,
						'suppress_filters' => true,
					)
				);
				$link  = array() !== $found ? get_permalink( (int) $found[0] ) : false;
				return is_string( $link ) ? $link : home_url( '/' );

			case 'archive':
				$page = (int) get_option( 'page_for_posts' );
				$link = $page > 0 ? get_permalink( $page ) : false;
				return is_string( $link ) ? $link : home_url( '/' );

			case 'search':
				return add_query_arg( 's', 'a', home_url( '/' ) );

			case 'error_404':
				return home_url( '/wee-preview-not-found/' );

			default:
				return home_url( '/' );
		}
	}

	/**
	 * Post type named by the template's first "post type" rule, post by default.
	 *
	 * @param int $id Template id.
	 */
	private static function single_type( int $id ): string {
		foreach ( PostType::rules_of( $id ) as $rule ) {
			if ( isset( $rule['type'], $rule['value'] ) && 'post_type' === $rule['type'] && post_type_exists( (string) $rule['value'] ) ) {
				return (string) $rule['value'];
			}
		}

		return 'post';
	}
}
