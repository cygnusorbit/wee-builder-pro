<?php
/**
 * A theme template has no page of its own, so the editor opens it inside a
 * real page it is used on: what is edited sits where visitors see it.
 * wee-patch-1387.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Frontend;

use WeeBuilder\Canvas\PagePreview;
use WeeBuilder\Document;
use WeeBuilderPro\Elements\LoopGrid;
use WeeBuilderPro\Elements\Woo\ProductLoop;
use WeeBuilderPro\Admin\TemplateEntry;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class CanvasHost {

	/**
	 * Hook into WordPress.
	 */
	public static function hooks(): void {
		add_filter( 'wee_builder_canvas_host', array( self::class, 'args' ), 10, 2 );
	}

	/**
	 * `wee_builder_canvas_host`: query arguments of the page a template is edited in.
	 *
	 * @param mixed $args     Arguments so far.
	 * @param mixed $template Template id.
	 * @return mixed
	 */
	public static function args( mixed $args, mixed $template ): mixed {
		$id = (int) $template;

		if ( $id <= 0 || PostType::NAME !== get_post_type( $id ) ) {
			return $args;
		}

		$type    = PostType::type_of( $id );

		// wee-patch-1395: a card opens in the page whose Loop Grid shows it.
		if ( 'loop_item' === $type ) {
			$grid = self::grid( $id );

			if ( ! $grid ) {
				return $args;
			}

			if ( PostType::NAME === get_post_type( $grid['owner'] ) ) {
				return self::args( $args, $grid['owner'] );
			}

			return PagePreview::applies( $grid['owner'] ) ? PagePreview::args( $grid['owner'] ) : array( 'page_id' => $grid['owner'] );
		}
		$preview = TemplateEntry::preview_for( $id );
		$seen    = $preview && PagePreview::applies( (int) $preview->ID ) ? (int) $preview->ID : 0;

		// wee-patch-1390: a layout made for certain pages opens on one of them.
		if ( in_array( $type, PostType::PAGE_TYPES, true ) || ! $seen ) {
			$match = self::from_rules( PostType::rules_of( $id ), $type, $seen );

			if ( $match ) {
				return $match;
			}
		}

		switch ( $type ) {
			case 'header':
			case 'footer':
				return self::post_args( $seen ? $seen : (int) get_option( 'page_on_front' ) );

			case 'title_bar':
				return self::post_args( $seen ? $seen : self::latest( 'page', (int) get_option( 'page_on_front' ) ) );

			case 'single':
				$post = $seen ? $seen : self::latest( 'post' );

				return self::post_args( $post ? $post : self::latest( 'page' ) );

			case 'archive':
				$terms = get_categories( array( 'number' => 1, 'orderby' => 'count', 'order' => 'DESC' ) );

				return $terms ? array( 'cat' => (int) $terms[0]->term_id ) : $args;

			case 'search':
				return array( 's' => 'a' );

			case 'error_404':
				return array( 'p' => 999999999 );
		}

		return $args;
	}

	/**
	 * The post of the host page, so the layout's elements show its title and data.
	 * wee-patch-1394.
	 *
	 * @param int $template Template id.
	 */
	public static function post( int $template ): ?\WP_Post {
		// wee-patch-1395: a card shows a post its grid lists.
		if ( $template > 0 && PostType::NAME === get_post_type( $template ) && 'loop_item' === PostType::type_of( $template ) ) {
			return self::card_post( $template );
		}

		$args = $template > 0 ? self::args( array(), $template ) : array();
		$args = is_array( $args ) ? $args : array();
		$id   = (int) ( $args['page_id'] ?? $args['p'] ?? 0 );
		$post = $id > 0 ? get_post( $id ) : null;

		return $post instanceof \WP_Post ? $post : null;
	}

	/**
	 * The layout holding the grid that shows this card, 0 when it is a page or none.
	 * wee-patch-1397.
	 *
	 * @param int $card Card layout id.
	 */
	public static function owner( int $card ): int {
		$grid = self::grid( $card );

		return $grid && PostType::NAME === get_post_type( $grid['owner'] ) ? $grid['owner'] : 0;
	}

	/**
	 * The first published page, post or layout whose Loop Grid uses this card.
	 * The front page wins, then pages. wee-patch-1395.
	 *
	 * @param int $card Card layout id.
	 * @return array{owner:int,node:array<string,mixed>}|array{}
	 */
	private static function grid( int $card ): array {
		static $found = array();

		if ( isset( $found[ $card ] ) ) {
			return $found[ $card ];
		}

		$front = (int) get_option( 'page_on_front' );
		$types = array_values( array_unique( array_merge( array( 'page', 'post', PostType::NAME ), get_post_types( array( 'public' => true ) ) ) ) );

		foreach ( array_merge( $front > 0 ? array( $front ) : array(), array( 0 ) ) as $only ) {
			foreach ( $types as $type ) {
				$query = array(
					'post_type'        => $type,
					'post_status'      => 'publish',
					'numberposts'      => 20,
					'fields'           => 'ids',
					'suppress_filters' => true,
					'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						'relation' => 'OR',
						array( 'key' => Document::META_DATA, 'value' => '"template":' . $card, 'compare' => 'LIKE' ),
						array( 'key' => Document::META_DATA, 'value' => '"template":"' . $card . '"', 'compare' => 'LIKE' ),
					),
				);

				if ( $only ) {
					$query['include'] = array( $only );
				}

				foreach ( get_posts( $query ) as $owner ) {
					$tree = json_decode( (string) get_post_meta( (int) $owner, Document::META_DATA, true ), true );
					$node = is_array( $tree ) ? self::grid_node( $tree, $card ) : array();

					if ( $node && Document::is_enabled( (int) $owner ) ) {
						$found[ $card ] = array( 'owner' => (int) $owner, 'node' => $node );

						return $found[ $card ];
					}
				}
			}
		}

		$found[ $card ] = array();

		return $found[ $card ];
	}

	/**
	 * The Loop Grid node using the card, anywhere in a stored tree.
	 *
	 * @param array<mixed> $branch Tree or part of it.
	 * @param int          $card   Card layout id.
	 * @return array<string,mixed>
	 */
	private static function grid_node( array $branch, int $card ): array {
		// wee-patch-1396: the Product Loop shows cards too.
		if ( in_array( $branch['type'] ?? '', array( 'loop-grid', 'product-loop' ), true ) && (int) ( $branch['content']['template'] ?? 0 ) === $card ) {
			return $branch;
		}

		foreach ( $branch as $child ) {
			$node = is_array( $child ) ? self::grid_node( $child, $card ) : array();

			if ( $node ) {
				return $node;
			}
		}

		return array();
	}

	/**
	 * The post the edited card shows: the one the person came from when the
	 * grid lists that type, else the grid's first. wee-patch-1395.
	 */
	private static function card_post( int $card ): ?\WP_Post {
		$grid = self::grid( $card );

		if ( ! $grid ) {
			return null;
		}

		$node = $grid['node'];

		// wee-patch-1399: a "current page" grid lists what its archive or search page lists.
		if ( 'current' === ( $node['content']['source'] ?? '' ) && PostType::NAME === get_post_type( $grid['owner'] ) ) {
			$page = self::args( array(), $grid['owner'] );
			$page = is_array( $page ) ? array_diff_key( $page, array( 'wee_host' => 1, 'preview' => 1, 'page_id' => 1, 'p' => 1 ) ) : array();

			if ( $page ) {
				$listed = new \WP_Query( $page + array( 'post_status' => 'publish', 'posts_per_page' => 1, 'no_found_rows' => true ) );

				if ( $listed->posts ) {
					return $listed->posts[0];
				}
			}
		}

		// Same answer in the page and in the editor's render requests.
		$node['content']['source'] = 'query';
		$grids  = 'product-loop' === $node['type'] ? new ProductLoop() : new LoopGrid();
		$posts  = $grids->posts( $node )['posts'];
		$chosen = TemplateEntry::preview_for( $card );

		if ( $chosen && $posts && $chosen->post_type === $posts[0]->post_type ) {
			return $chosen;
		}

		return $posts[0] ?? null;
	}

	/**
	 * Arguments of the first page the include conditions name; empty when they name none.
	 *
	 * @param array<int,array<string,string>> $rules Display conditions.
	 * @param string                          $type  Layout type.
	 * @param int                             $seen  Post the person came from, 0 for none.
	 * @return array<string,string|int>
	 */
	private static function from_rules( array $rules, string $type, int $seen ): array {
		$shop = array(
			'woo_shop'     => 'woocommerce_shop_page_id',
			'woo_cart'     => 'woocommerce_cart_page_id',
			'woo_checkout' => 'woocommerce_checkout_page_id',
			'woo_account'  => 'woocommerce_myaccount_page_id',
		);

		foreach ( $rules as $rule ) {
			if ( 'exclude' === ( $rule['mode'] ?? 'include' ) ) {
				continue;
			}

			$kind  = (string) ( $rule['type'] ?? '' );
			$value = (string) ( $rule['value'] ?? '' );
			$post  = 0;

			if ( isset( $shop[ $kind ] ) ) {
				$post = (int) get_option( $shop[ $kind ] );
			} elseif ( 'post' === $kind ) {
				$post = (int) $value;
			} elseif ( 'front_page' === $kind ) {
				$post = (int) get_option( 'page_on_front' );
			} elseif ( 'woo_product' === $kind || 'woo_on_sale' === $kind ) {
				$post = $seen && 'product' === get_post_type( $seen ) ? $seen : self::latest( 'product' );
			} elseif ( 'woo_archive' === $kind ) {
				return array( 'post_type' => 'product' );
			} elseif ( 'post_type' === $kind && post_type_exists( $value ) ) {
				if ( 'archive' === $type && 'post' !== $value ) {
					return array( 'post_type' => $value );
				}
				if ( 'archive' !== $type ) {
					$post = $seen && get_post_type( $seen ) === $value ? $seen : self::latest( $value );
				}
			} elseif ( 'term' === $kind && str_contains( $value, ':' ) ) {
				list( $taxonomy, $term_id ) = explode( ':', $value, 2 );
				$term = get_term( (int) $term_id, $taxonomy );
				$tax  = get_taxonomy( $taxonomy );

				if ( $term instanceof \WP_Term && $tax && $tax->query_var ) {
					return array( (string) $tax->query_var => $term->slug );
				}
			} elseif ( 'author_id' === $kind && (int) $value > 0 ) {
				return array( 'author' => (int) $value );
			}

			if ( $post > 0 && PagePreview::applies( $post ) ) {
				return PagePreview::args( $post );
			}

			// The posts page and shop page list other things, but are still where the layout shows.
			if ( $post > 0 && 'page' === get_post_type( $post ) ) {
				return array( 'page_id' => $post );
			}
		}

		return array();
	}

	/**
	 * Arguments for a post, or the home page when there is none.
	 *
	 * @return array<string,string|int>
	 */
	private static function post_args( int $post_id ): array {
		return $post_id > 0 ? PagePreview::args( $post_id ) : array( 'wee_host' => 1 );
	}

	/**
	 * The newest published post of a type, leaving one out; 0 when none.
	 */
	private static function latest( string $type, int $skip = 0 ): int {
		$ids = get_posts(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
				'numberposts' => 1,
				'fields'      => 'ids',
				'exclude'     => $skip > 0 ? array( $skip ) : array(),
			)
		);

		return $ids ? (int) $ids[0] : 0;
	}
}
