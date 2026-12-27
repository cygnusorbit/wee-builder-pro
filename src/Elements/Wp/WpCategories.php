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

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Source', 'wee-builder-pro' ) => array( // wee-patch-1466
					'title' => array( 1, '' ),
					'titleTag' => array( 1, '' ),
					'taxonomy' => array( 1, __( 'Show', 'wee-builder-pro' ) ),
					'orderby' => array( 1, '' ),
				),
				__( 'Options', 'wee-builder-pro' ) => array(
					'showCount' => array( 1, __( 'Post count', 'wee-builder-pro' ) ),
					'hierarchical' => array( 1, __( 'Hierarchy', 'wee-builder-pro' ) ),
					'hideEmpty' => array( 1, '' ),
				),
				__( 'List', 'wee-builder-pro' ) => array(
					'listStyle' => array( 1, '' ),
					'gap' => array( 1, __( 'Spacing', 'wee-builder-pro' ) ),
					'linkColor' => array( 1, '' ),
				),
			),
			array(),
			array(),
		);
	}

	protected function raw_schema(): array {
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
