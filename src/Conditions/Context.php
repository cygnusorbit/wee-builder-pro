<?php
/**
 * What the current request is: the facts display conditions are checked against.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Conditions;

defined( 'ABSPATH' ) || exit;

final class Context {

	/**
	 * An empty context.
	 *
	 * @return array<string,mixed>
	 */
	public static function blank(): array {
		return array(
			'front_page' => false,
			'blog'       => false,
			'singular'   => false,
			'archive'    => false,
			'search'     => false,
			'not_found'  => false,
			'author'     => false,
			'author_id'  => 0,
			'post_type'  => '',
			'post_id'    => 0,
			'terms'      => array(),
			'roles'      => array(),
			'logged_in'  => false,
			'demo'       => '',
		) + self::shop_flags( false );
	}

	/**
	 * The context of the main query and the current user.
	 *
	 * @return array<string,mixed>
	 */
	public static function current(): array {
		$ctx = self::blank();

		$ctx['front_page'] = is_front_page();
		$ctx['blog']       = is_home();
		$ctx['singular']   = is_singular();
		$ctx['archive']    = is_archive();
		$ctx['search']     = is_search();
		$ctx['not_found']  = is_404();
		$ctx['author']     = is_author();
		$ctx['logged_in']  = is_user_logged_in();

		if ( $ctx['logged_in'] ) {
			$user         = wp_get_current_user();
			$ctx['roles'] = array_values( array_map( 'strval', (array) $user->roles ) );
		}

		if ( $ctx['singular'] ) {
			$id                 = (int) get_queried_object_id();
			$ctx['post_id']     = $id;
			$ctx['post_type']   = (string) get_post_type( $id );
			$ctx['author_id']   = (int) get_post_field( 'post_author', $id );
			foreach ( get_object_taxonomies( $ctx['post_type'] ) as $taxonomy ) {
				$terms = get_the_terms( $id, $taxonomy );
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						$ctx['terms'][] = $taxonomy . ':' . (int) $term->term_id;
					}
				}
			}
		} elseif ( $ctx['archive'] || $ctx['blog'] ) {
			$object = get_queried_object();

			if ( $ctx['author'] ) {
				$ctx['author_id'] = (int) get_queried_object_id();
			}

			if ( $object instanceof \WP_Term ) {
				$ctx['terms'][] = $object->taxonomy . ':' . (int) $object->term_id;
			}
			if ( $object instanceof \WP_Post_Type ) {
				$ctx['post_type'] = $object->name;
			} elseif ( is_post_type_archive() ) {
				$ctx['post_type'] = (string) get_query_var( 'post_type' );
			} elseif ( $ctx['blog'] ) {
				$ctx['post_type'] = 'post';
			}
		}

		if ( \WeeBuilderPro\Woo\Module::active() ) {
			$ctx = array_merge( $ctx, self::shop_flags( true ) );
		}

		/**
		 * Filters the request context: modules add bool flags for their rule types.
		 *
		 * @param array<string,mixed> $ctx Context.
		 */
		$filtered = apply_filters( 'wee_builder_pro_condition_context', $ctx );

		return is_array( $filtered ) ? $filtered : $ctx;
	}

	/**
	 * The WooCommerce facts (all false when not asked for or not active).
	 *
	 * @param bool $live Read them from the request.
	 * @return array<string,bool>
	 */
	private static function shop_flags( bool $live ): array {
		$flags = array(
			'woo_archive'  => false,
			'woo_product'  => false,
			'woo_shop'     => false,
			'woo_cart'     => false,
			'woo_checkout' => false,
			'woo_account'  => false,
			'woo_on_sale'  => false,
		);

		if ( ! $live ) {
			return $flags;
		}

		$flags['woo_shop']     = function_exists( 'is_shop' ) && is_shop();
		$flags['woo_archive']  = $flags['woo_shop'] || ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) || is_post_type_archive( 'product' );
		$flags['woo_product']  = function_exists( 'is_product' ) && is_product();
		$flags['woo_cart']     = function_exists( 'is_cart' ) && is_cart();
		$flags['woo_checkout'] = function_exists( 'is_checkout' ) && is_checkout();
		$flags['woo_account']  = function_exists( 'is_account_page' ) && is_account_page();

		if ( $flags['woo_product'] ) {
			$product              = wc_get_product( (int) get_queried_object_id() );
			$flags['woo_on_sale'] = $product instanceof \WC_Product && $product->is_on_sale();
		}

		return $flags;
	}
}
