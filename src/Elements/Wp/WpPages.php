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

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Pages', 'wee-builder-pro' ) => array(
					'title' => array( 1, '' ),
					'titleTag' => array( 1, '' ),
					'sortBy' => array( 1, '' ),
					'depth' => array( 1, __( 'Depth', 'wee-builder-pro' ) ),
					'exclude' => array( 1, __( 'Exclude IDs', 'wee-builder-pro' ) ),
				),
				__( 'List', 'wee-builder-pro' ) => array(
					'listStyle' => array( 1, '' ),
					'gap' => array( 1, __( 'Spacing', 'wee-builder-pro' ) ),
					'linkColor' => array( 1, '' ),
				),
			),
			array(
				'depth' => __( '0 = all levels.', 'wee-builder-pro' ),
				'exclude' => __( 'Comma separated.', 'wee-builder-pro' ),
			),
			array(),
		);
	}

	protected function raw_schema(): array {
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
