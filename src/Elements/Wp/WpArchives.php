<?php
/**
 * Archives: monthly / yearly / daily / weekly archive links.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpArchives extends WpElement {

	public function type(): string {
		return 'wp-archives';
	}

	public function label(): string {
		return __( 'Archives', 'wee-builder-pro' );
	}

	/** wee-patch-1465: compact panel groups, short labels and choices. */
	public function schema(): array {
		if ( ! method_exists( $this, 'panel_apply' ) ) {
			return $this->raw_schema();
		}

		return self::panel_apply(
			$this->raw_schema(),
			array(
				__( 'Archives', 'wee-builder-pro' ) => array(
					'title' => array( 1, '' ),
					'titleTag' => array( 1, '' ),
					'archiveType' => array( 1, __( 'Group by', 'wee-builder-pro' ) ),
					'limit' => array( 1, __( 'How many', 'wee-builder-pro' ) ),
					'showCount' => array( 1, __( 'Post count', 'wee-builder-pro' ) ),
				),
				__( 'List', 'wee-builder-pro' ) => array(
					'listStyle' => array( 1, '' ),
					'gap' => array( 1, __( 'Spacing', 'wee-builder-pro' ) ),
					'linkColor' => array( 1, '' ),
				),
			),
			array(
				'limit' => __( '0 = all.', 'wee-builder-pro' ),
			),
			array(),
		);
	}

	protected function raw_schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_select(
					'archiveType',
					__( 'Group by', 'wee-builder-pro' ),
					array(
						'monthly' => __( 'Month', 'wee-builder-pro' ),
						'yearly'  => __( 'Year', 'wee-builder-pro' ),
						'weekly'  => __( 'Week', 'wee-builder-pro' ),
						'daily'   => __( 'Day', 'wee-builder-pro' ),
					),
					'monthly'
				),
				$this->f_number( 'limit', __( 'How many (0 = all)', 'wee-builder-pro' ), 12, 0, 120 ),
				$this->f_toggle( 'showCount', __( 'Show post count', 'wee-builder-pro' ), false ),
			),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$limit = $this->int( $node, 'limit', 12, 0, 120 );
		$html  = wp_get_archives(
			array(
				'type'            => $this->pick( $node, 'archiveType', array( 'monthly', 'yearly', 'weekly', 'daily' ) ),
				'limit'           => 0 === $limit ? '' : $limit,
				'show_post_count' => $this->flag( $node, 'showCount' ),
				'echo'            => 0,
			)
		);

		return $this->shell( $node, 'archives', is_string( $html ) ? $html : '' );
	}
}
