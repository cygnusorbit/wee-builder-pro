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
	public static function in_loop( WP_Post $post, callable $callback ): string {
		$previous        = self::$loop_post;
		self::$loop_post = $post;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['post'] = $post;
		setup_postdata( $post );

		try {
			return (string) $callback();
		} finally {
			self::$loop_post = $previous;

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
