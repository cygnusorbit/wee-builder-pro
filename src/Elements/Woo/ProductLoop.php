<?php
/**
 * Product Loop: a Loop Grid of products (category, on sale, featured, ordering) whose
 * cards are a Loop item template, or the default product card.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

use WeeBuilderPro\Elements\LoopGrid;
use WeeBuilderPro\Elements\Scope;
use WP_Query;

defined( 'ABSPATH' ) || exit;

class ProductLoop extends LoopGrid {

	/**
	 * Allowed orderings: key => label.
	 *
	 * @return array<string,string>
	 */
	public static function orderings(): array {
		return array(
			'menu_order' => __( 'Menu order', 'wee-builder-pro' ),
			'date'       => __( 'Newest', 'wee-builder-pro' ),
			'popularity' => __( 'Popularity', 'wee-builder-pro' ),
			'rating'     => __( 'Rating', 'wee-builder-pro' ),
			'price'      => __( 'Price: low', 'wee-builder-pro' ),
			'price-desc' => __( 'Price: high', 'wee-builder-pro' ),
			'title'      => __( 'Title', 'wee-builder-pro' ),
			'rand'       => __( 'Random', 'wee-builder-pro' ),
		);
	}

	/**
	 * Product categories: slug => name.
	 *
	 * @return array<string,string>
	 */
	public static function category_options(): array {
		$out   = array( '' => __( 'All categories', 'wee-builder-pro' ) );
		$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'number' => 100 ) );

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( $term instanceof \WP_Term ) {
				$out[ $term->slug ] = $term->name;
			}
		}

		return $out;
	}

	public function type(): string {
		return 'product-loop';
	}

	public function label(): string {
		return __( 'Product Loop', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'shop';
	}

	public function schema(): array {
		$out = array();

		foreach ( parent::schema() as $field ) {
			if ( in_array( $field['key'], array( 'postType', 'orderby', 'order' ), true ) ) {
				continue;
			}

			if ( 'source' === $field['key'] ) {
				$field['label']   = __( 'Products from', 'wee-builder-pro' );
				$field['options'] = array(
					'current' => __( 'Current page', 'wee-builder-pro' ),
					'custom'  => __( 'Custom query', 'wee-builder-pro' ),
				);
			}

			$out[] = $field;

			if ( 'number' === $field['key'] ) {
				$out[] = array(
					'key'     => 'category',
					'label'   => __( 'Category', 'wee-builder-pro' ),
					'type'    => 'select',
					'options' => self::category_options(),
					'default' => '',
				);
				$out[] = array(
					'key'     => 'orderby',
					'label'   => __( 'Order by', 'wee-builder-pro' ),
					'type'    => 'select',
					'options' => self::orderings(),
					'default' => 'menu_order',
				);
				$out[] = array(
					'key'     => 'onSale',
					'label'   => __( 'Only products on sale', 'wee-builder-pro' ),
					'type'    => 'toggle',
					'default' => false,
				);
				$out[] = array(
					'key'     => 'featured',
					'label'   => __( 'Only featured products', 'wee-builder-pro' ),
					'type'    => 'toggle',
					'default' => false,
				);
				$out[] = array(
					'key'     => 'hideOutOfStock',
					'label'   => __( 'Hide out of stock products', 'wee-builder-pro' ),
					'type'    => 'toggle',
					'default' => false,
				);
			}
		}

		$out[] = WooElement::preset_field();

		// wee-patch-1451: panel groups (needs a Wee-Builder that has panel_layout).
		$help = array(
			'source' => __( 'Current page follows the shop, category or search being viewed.', 'wee-builder-pro' ),
			'paginate' => __( 'Current page only.', 'wee-builder-pro' ),
			'accentField' => __( 'Custom field holding each accent colour.', 'wee-builder-pro' ),
			'filterTaxonomy' => __( 'Slug, e.g. product_cat. Empty = no tabs.', 'wee-builder-pro' ),
		);
		foreach ( $out as $i => $field ) {
			if ( isset( $help[ $field['key'] ] ) ) {
				$out[ $i ]['help'] = $help[ $field['key'] ];
			}
		}

		foreach ( $out as $i => $field ) { // wee-patch-1452
			if ( 'template' === $field['key'] ) {
				$out[ $i ]['options']['0'] = __( 'Default', 'wee-builder-pro' );
			}
		}

		if ( ! method_exists( self::class, 'panel_layout' ) ) {
			return $out;
		}

		return self::panel_layout(
			$out,
			array(
				__( 'Products', 'wee-builder-pro' ) => array(
					'source' => array( 1, '' ),
					'template' => array( 1, __( 'Item template', 'wee-builder-pro' ) ),
					'number' => array( 2, __( 'How many', 'wee-builder-pro' ) ),
					'offset' => array( 2, __( 'Skip first', 'wee-builder-pro' ) ),
					'category' => array( 1, '' ),
					'orderby' => array( 1, '' ),
					'onSale' => array( 1, __( 'On sale only', 'wee-builder-pro' ) ),
					'featured' => array( 1, __( 'Featured only', 'wee-builder-pro' ) ),
					'hideOutOfStock' => array( 1, __( 'Hide out of stock', 'wee-builder-pro' ) ),
				),
				__( 'Layout and paging', 'wee-builder-pro' ) => array(
					'columns' => array( 1, '' ),
					'paginate' => array( 1, __( 'Pagination', 'wee-builder-pro' ) ),
					'empty' => array( 1, __( 'Empty text', 'wee-builder-pro' ) ),
					'accentField' => array( 1, __( 'Accent field', 'wee-builder-pro' ) ),
				),
				__( 'Filter tabs', 'wee-builder-pro' ) => array(
					'filterTaxonomy' => array( 1, __( 'Taxonomy', 'wee-builder-pro' ) ),
					'stickyFilter' => array( 1, __( 'Stick while scrolling', 'wee-builder-pro' ) ),
				),
				__( 'Design', 'wee-builder-pro' ) => array(
					'preset' => array( 1, '' ),
					'gap' => array( 1, '' ),
					'equalHeight' => array( 1, '' ),
					'lines' => array( 1, __( 'Lines between items', 'wee-builder-pro' ) ),
				),
			)
		);
	}

	/**
	 * WP_Query arguments of the custom query.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<string,mixed>
	 */
	public function query_args( array $node ): array {
		$number  = $this->content( $node, 'number' );
		$number  = is_numeric( $number ) ? max( 1, min( self::MAX_POSTS, (int) $number ) ) : 6;
		$orderby = $this->string( $node, 'orderby' );
		$orderby = isset( self::orderings()[ $orderby ] ) ? $orderby : 'menu_order';

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $number,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'orderby'             => 'date',
			'order'               => 'DESC',
		);

		switch ( $orderby ) {
			case 'menu_order':
				$args['orderby'] = 'menu_order title';
				$args['order']   = 'ASC';
				break;
			case 'popularity':
				$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = 'meta_value_num';
				break;
			case 'rating':
				$args['meta_key'] = '_wc_average_rating'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = 'meta_value_num';
				break;
			case 'price':
			case 'price-desc':
				$args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery
				$args['orderby']  = 'meta_value_num';
				$args['order']    = 'price' === $orderby ? 'ASC' : 'DESC';
				break;
			case 'title':
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
				break;
			case 'rand':
				$args['orderby'] = 'rand';
				break;
		}

		$tax   = array();
		$not   = array( 'exclude-from-catalog' );
		$slug  = sanitize_title( $this->string( $node, 'category' ) );

		if ( true === $this->content( $node, 'hideOutOfStock' ) ) {
			$not[] = 'outofstock';
		}

		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => $not,
			'operator' => 'NOT IN',
		);

		if ( true === $this->content( $node, 'featured' ) ) {
			$tax[] = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'featured' ),
			);
		}

		if ( '' !== $slug ) {
			$tax[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => array( $slug ),
			);
		}

		$args['tax_query'] = array_merge( array( 'relation' => 'AND' ), $tax ); // phpcs:ignore WordPress.DB.SlowDBQuery

		if ( true === $this->content( $node, 'onSale' ) ) {
			$args['post__in'] = array_merge( array( 0 ), array_map( 'intval', wc_get_product_ids_on_sale() ) );
		}

		return $args;
	}

	public function posts( array $node ): array {
		if ( 'current' === $this->string( $node, 'source' ) && ! Scope::is_preview() ) {
			return parent::posts( $node );
		}

		$query = new WP_Query( $this->query_args( $node ) );

		return array(
			'posts' => array_values( $query->posts ),
			'pages' => 1,
			'paged' => 1,
		);
	}

	public function render( array $node, string $children_html ): string {
		$html = parent::render( $node, $children_html );

		if ( '' === $html ) {
			return '';
		}

		WooElement::enqueue_style();

		return '<div class="' . esc_attr( $this->preset( $node ) ) . '">' . $html . '</div>';
	}

	/**
	 * @param array<string,mixed> $node Node.
	 */
	private function preset( array $node ): string {
		$preset = $this->string( $node, 'preset' );

		return 'wee-product-loop wee-shop--' . ( isset( WooElement::presets()[ $preset ] ) ? $preset : 'default' );
	}

	protected function card( \WP_Post $post ): string {
		$product = 'product' === $post->post_type ? wc_get_product( $post ) : null;

		if ( ! $product instanceof \WC_Product ) {
			return parent::card( $post );
		}

		$link  = esc_url( (string) get_permalink( $post ) );
		$image = wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) );
		$badge = $product->is_on_sale() ? '<span class="wee-sale-badge onsale">' . esc_html__( 'Sale!', 'wee-builder-pro' ) . '</span>' : '';
		$cart  = WooElement::capture( $product, static function (): void {
			woocommerce_template_loop_add_to_cart();
		} );

		return '<div class="wee-product-card">'
			. $badge
			. '<a class="wee-product-card__link" href="' . $link . '">' . $image
			. '<h3 class="wee-product-card__title">' . esc_html( get_the_title( $post ) ) . '</h3></a>'
			. '<div class="wee-product-card__price price">' . wp_kses_post( $product->get_price_html() ) . '</div>'
			. '<div class="wee-product-card__cart">' . $cart . '</div></div>';
	}

	/** wee-patch-1380: these settings are on the Style tab (the split Avada makes). */
	public function look_fields(): array {
		return array( 'gap', 'preset', 'equalHeight', 'lines' );
	}
}
