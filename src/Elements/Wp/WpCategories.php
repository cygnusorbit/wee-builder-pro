<?php
/**
 * Categories: category or tag list with counts and hierarchy.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpCategories extends WpElement {

	public function type(): string {
		return 'wp-categories';
	}

	public function label(): string {
		return __( 'Categories', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_select(
					'taxonomy',
					__( 'List', 'wee-builder-pro' ),
					array(
						'category' => __( 'Categories', 'wee-builder-pro' ),
						'post_tag' => __( 'Tags', 'wee-builder-pro' ),
					),
					'category'
				),
				$this->f_select(
					'orderby',
					__( 'Order by', 'wee-builder-pro' ),
					array(
						'name'  => __( 'Name', 'wee-builder-pro' ),
						'count' => __( 'Post count', 'wee-builder-pro' ),
					),
					'name'
				),
				$this->f_toggle( 'showCount', __( 'Show post count', 'wee-builder-pro' ), false ),
				$this->f_toggle( 'hierarchical', __( 'Show hierarchy', 'wee-builder-pro' ), true ),
				$this->f_toggle( 'hideEmpty', __( 'Hide empty', 'wee-builder-pro' ), true ),
			),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$html = wp_list_categories(
			array(
				'title_li'     => '',
				'echo'         => 0,
				'taxonomy'     => $this->pick( $node, 'taxonomy', array( 'category', 'post_tag' ) ),
				'orderby'      => $this->pick( $node, 'orderby', array( 'name', 'count' ) ),
				'order'        => 'count' === $this->string( $node, 'orderby' ) ? 'DESC' : 'ASC',
				'show_count'   => $this->flag( $node, 'showCount' ),
				'hierarchical' => $this->flag( $node, 'hierarchical' ),
				'hide_empty'   => $this->flag( $node, 'hideEmpty' ),
			)
		);

		return $this->shell( $node, 'categories', is_string( $html ) && false === strpos( $html, 'cat-item-none' ) ? $html : '' );
	}
}
