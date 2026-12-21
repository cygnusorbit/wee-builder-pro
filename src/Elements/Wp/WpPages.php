<?php
/**
 * Pages: the site pages as a list (WordPress "Pages" widget).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpPages extends WpElement {

	public function type(): string {
		return 'wp-pages';
	}

	public function label(): string {
		return __( 'Pages', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_select(
					'sortBy',
					__( 'Sort by', 'wee-builder-pro' ),
					array(
						'menu_order' => __( 'Page order', 'wee-builder-pro' ),
						'post_title' => __( 'Title', 'wee-builder-pro' ),
						'post_date'  => __( 'Date', 'wee-builder-pro' ),
						'ID'         => __( 'ID', 'wee-builder-pro' ),
					),
					'post_title'
				),
				$this->f_number( 'depth', __( 'Depth (0 = all levels)', 'wee-builder-pro' ), 0, 0, 5 ),
				$this->f_text( 'exclude', __( 'Exclude page IDs (comma separated)', 'wee-builder-pro' ), '' ),
			),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$html = wp_list_pages(
			array(
				'title_li'    => '',
				'echo'        => 0,
				'sort_column' => $this->pick( $node, 'sortBy', array( 'post_title', 'menu_order', 'post_date', 'ID' ) ),
				'depth'       => $this->int( $node, 'depth', 0, 0, 5 ),
				'exclude'     => $this->ids( $this->string( $node, 'exclude' ) ),
			)
		);

		return $this->shell( $node, 'pages', is_string( $html ) ? $html : '' );
	}
}
