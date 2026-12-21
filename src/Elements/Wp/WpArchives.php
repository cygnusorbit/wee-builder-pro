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

	public function schema(): array {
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
