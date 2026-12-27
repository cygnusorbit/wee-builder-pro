<?php
/**
 * Which post the theme elements and dynamic tags talk about.
 *
 *  - inside a Loop Grid: the post of that loop item;
 *  - on a single page: the queried post;
 *  - in the editor canvas: a preview post (the newest published post, or
 *    what the `wee_builder_pro_preview_post` filter returns), so a design
 *    shows real text and images while it is built;
 *  - elsewhere (archives, 404): none.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Scope {

	/**
	 * The post of the running loop item.
	 */
	private static ?WP_Post $loop_post = null;

	/**
	 * 1-based position of the running loop item (0 outside a loop).
	 */
	private static int $loop_index = 0;

	/**
	 * The document being rendered for the editor (wee-patch-972).
	 */
	private static int $document = 0;

	/**
	 * `wee_builder_render_document`: remember which document the editor is rendering.
	 *
	 * @param int $post_id Document id.
	 */
	public static function for_document( int $post_id ): void {
		self::$document = max( 0, $post_id );
	}

	/**
	 * Whether this render is for the editor canvas (or another admin/REST view).
	 */
	public static function is_preview(): bool {
		return is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() );
	}

	/**
	 * Run $callback with $post as the loop post.
	 *
	 * @param WP_Post  $post     Post.
	 * @param callable $callback Callback, returns a string.
	 */
	public static function in_loop( WP_Post $post, callable $callback, int $index = 0 ): string {
		$previous        = self::$loop_post;
		$previous_index  = self::$loop_index;
		self::$loop_post = $post;
		self::$loop_index = max( 0, $index );

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['post'] = $post;
		setup_postdata( $post );

		try {
			return (string) $callback();
		} finally {
			self::$loop_post  = $previous;
			self::$loop_index = $previous_index;

			if ( null === $previous ) {
				wp_reset_postdata();
			} else {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$GLOBALS['post'] = $previous;
				setup_postdata( $previous );
			}
		}
	}

	/**
	 * Position of the running loop item, 1-based; 0 outside a loop.
	 */
	public static function index(): int {
		// wee-patch-1398: the card being edited is the first of its grid.
		if ( 0 === self::$loop_index && self::$document > 0 && self::is_preview() && 'loop_item' === \WeeBuilderPro\Templates\PostType::type_of( self::$document ) ) {
			return 1;
		}

		return self::$loop_index;
	}

	/**
	 * The post in scope, or null.
	 */
	public static function post(): ?WP_Post {
		if ( null !== self::$loop_post ) {
			return self::$loop_post;
		}

		if ( self::is_preview() ) {
			return self::preview_post();
		}

		if ( is_singular() ) {
			$post = get_queried_object();

			return $post instanceof WP_Post ? $post : null;
		}

		return null;
	}

	/**
	 * The post shown while editing.
	 */
	public static function preview_post(): ?WP_Post {
		/**
		 * Filters the post that theme elements and dynamic tags preview in
		 * the editor.
		 *
		 * @param WP_Post|null $post Default: the newest published post.
		 */
		$filtered = apply_filters( 'wee_builder_pro_preview_post', null );

		if ( $filtered instanceof WP_Post ) {
			return $filtered;
		}

		// wee-patch-1394: the post of the page the layout is edited in.
		$hosted = \WeeBuilderPro\Frontend\CanvasHost::post( self::$document );

		if ( $hosted instanceof WP_Post ) {
			return $hosted;
		}

		// wee-patch-972: the post the person came from (admin bar -> editor).
		$chosen = \WeeBuilderPro\Admin\TemplateEntry::preview_for( self::$document );

		if ( $chosen instanceof WP_Post ) {
			return $chosen;
		}

		$posts = get_posts(
			array(
				'post_type'        => 'post',
				'post_status'      => 'publish',
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);

		return isset( $posts[0] ) && $posts[0] instanceof WP_Post ? $posts[0] : null;
	}
}
