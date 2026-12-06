<?php
/**
 * Loop Grid: a list of posts where every card is a "Loop item" template
 * designed with the builder (and its dynamic tags).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WeeBuilder\Document;
use WeeBuilder\Frontend;
use WeeBuilderPro\Templates\PostType;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class LoopGrid extends ThemeElement {

	public const MAX_POSTS = 24;

	/**
	 * A loop inside a loop item would never end.
	 */
	private static int $depth = 0;

	public function type(): string {
		return 'loop-grid';
	}

	public function label(): string {
		return __( 'Loop Grid', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'color', 'align' );
	}

	/**
	 * Published loop item templates: id => title.
	 *
	 * @return array<string,string>
	 */
	public static function template_options(): array {
		$out = array( '0' => __( '— Default card —', 'wee-builder-pro' ) );

		$ids = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => 'publish',
				'numberposts'      => 100,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => true,
				'meta_key'         => PostType::META_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'       => 'loop_item', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		foreach ( $ids as $id ) {
			$out[ (string) $id ] = get_the_title( (int) $id );
		}

		return $out;
	}

	/**
	 * Post types a grid may list: id => label.
	 *
	 * @return array<string,string>
	 */
	public static function post_type_options(): array {
		$out = array();

		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' !== $type->name ) {
				$out[ $type->name ] = $type->labels->name;
			}
		}

		return $out;
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'source',
				'label'   => __( 'Posts from', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'current' => __( 'The current page (archive, search, blog)', 'wee-builder-pro' ),
					'custom'  => __( 'A custom query', 'wee-builder-pro' ),
				),
				'default' => 'custom',
			),
			array(
				'key'     => 'template',
				'label'   => __( 'Loop item template', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::template_options(),
				'default' => '0',
			),
			array(
				'key'     => 'postType',
				'label'   => __( 'Post type', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::post_type_options(),
				'default' => 'post',
			),
			array(
				'key'     => 'number',
				'label'   => __( 'Number of posts', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => self::MAX_POSTS,
				'step'    => 1,
				'default' => 6,
			),
			array(
				'key'     => 'orderby',
				'label'   => __( 'Order by', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'date'          => __( 'Date', 'wee-builder-pro' ),
					'modified'      => __( 'Last updated', 'wee-builder-pro' ),
					'title'         => __( 'Title', 'wee-builder-pro' ),
					'comment_count' => __( 'Comments', 'wee-builder-pro' ),
					'rand'          => __( 'Random', 'wee-builder-pro' ),
				),
				'default' => 'date',
			),
			array(
				'key'     => 'order',
				'label'   => __( 'Order', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'DESC' => __( 'Newest first', 'wee-builder-pro' ),
					'ASC'  => __( 'Oldest first', 'wee-builder-pro' ),
				),
				'default' => 'DESC',
			),
			array(
				'key'     => 'columns',
				'label'   => __( 'Columns', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 1,
				'max'     => 6,
				'step'    => 1,
				'default' => 3,
			),
			array(
				'key'     => 'gap',
				'label'   => __( 'Gap', 'wee-builder-pro' ),
				'type'    => 'number',
				'min'     => 0,
				'max'     => 80,
				'step'    => 2,
				'unit'    => 'px',
				'default' => 24,
			),
			array(
				'key'     => 'paginate',
				'label'   => __( 'Show pagination (current page only)', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'empty',
				'label'   => __( 'Text when there are no posts', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Nothing found.', 'wee-builder-pro' ),
			),
		);
	}

	/**
	 * The posts to list.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array{posts:array<int,\WP_Post>,pages:int,paged:int}
	 */
	public function posts( array $node ): array {
		$number = $this->content( $node, 'number' );
		$number = is_numeric( $number ) ? max( 1, min( self::MAX_POSTS, (int) $number ) ) : 6;

		if ( 'current' === $this->string( $node, 'source' ) && ! Scope::is_preview() ) {
			global $wp_query;

			$posts = $wp_query instanceof WP_Query ? array_values( array_filter( $wp_query->posts, static fn( $p ): bool => $p instanceof \WP_Post ) ) : array();

			return array(
				'posts' => array_slice( $posts, 0, self::MAX_POSTS ),
				'pages' => $wp_query instanceof WP_Query ? (int) $wp_query->max_num_pages : 1,
				'paged' => max( 1, (int) get_query_var( 'paged' ) ),
			);
		}

		$types   = self::post_type_options();
		$type    = $this->string( $node, 'postType' );
		$orderby = $this->string( $node, 'orderby' );
		$order   = 'ASC' === $this->string( $node, 'order' ) ? 'ASC' : 'DESC';

		$query = new WP_Query(
			array(
				'post_type'           => isset( $types[ $type ] ) ? $type : 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $number,
				'orderby'             => in_array( $orderby, array( 'date', 'modified', 'title', 'comment_count', 'rand' ), true ) ? $orderby : 'date',
				'order'               => $order,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);

		return array(
			'posts' => array_values( $query->posts ),
			'pages' => 1,
			'paged' => 1,
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( self::$depth > 0 ) {
			return '';
		}

		$found = $this->posts( $node );

		if ( array() === $found['posts'] ) {
			return '<div class="wee-loop-grid wee-loop-grid--empty">' . esc_html( $this->string( $node, 'empty' ) ) . '</div>';
		}

		$template = (int) $this->string( $node, 'template' );
		$template = $template > 0 && PostType::NAME === get_post_type( $template ) && 'publish' === get_post_status( $template ) && Document::is_enabled( $template ) ? $template : 0;
		$columns  = $this->content( $node, 'columns' );
		$columns  = is_numeric( $columns ) ? max( 1, min( 6, (int) $columns ) ) : 3;
		$gap      = $this->content( $node, 'gap' );
		$gap      = is_numeric( $gap ) ? max( 0, min( 80, (int) $gap ) ) : 24;

		++self::$depth;

		try {
			$cards = '';

			foreach ( $found['posts'] as $post ) {
				$inner = Scope::in_loop(
					$post,
					static fn(): string => $template > 0 ? Frontend::embed( $template, true ) : self::default_card( $post )
				);

				$cards .= '<article class="wee-loop-item">' . $inner . '</article>';
			}
		} finally {
			--self::$depth;
		}

		$html = '<div class="wee-loop-grid" style="display:grid;grid-template-columns:repeat(' . $columns . ',minmax(0,1fr));gap:' . $gap . 'px">' . $cards . '</div>';

		if ( true === $this->content( $node, 'paginate' ) && 'current' === $this->string( $node, 'source' ) && $found['pages'] > 1 && ! Scope::is_preview() ) {
			$links = paginate_links(
				array(
					'total'   => $found['pages'],
					'current' => $found['paged'],
					'type'    => 'list',
				)
			);

			if ( is_string( $links ) && '' !== $links ) {
				$html .= '<nav class="wee-loop-pagination" aria-label="' . esc_attr__( 'Pagination', 'wee-builder-pro' ) . '">' . $links . '</nav>';
			}
		}

		return $html;
	}

	/**
	 * The card used when no loop item template is chosen.
	 *
	 * @param \WP_Post $post Post.
	 */
	private static function default_card( \WP_Post $post ): string {
		$thumb = has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'medium_large' ) : '';

		return '<a class="wee-loop-card" href="' . esc_url( (string) get_permalink( $post ) ) . '">'
			. $thumb
			. '<span class="wee-loop-card__title">' . esc_html( get_the_title( $post ) ) . '</span></a>';
	}
}
