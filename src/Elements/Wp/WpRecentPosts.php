<?php
/**
 * Recent Posts: the newest published posts as a list.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpRecentPosts extends WpElement {

	public function type(): string {
		return 'wp-recent-posts';
	}

	public function label(): string {
		return __( 'Recent Posts', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array(
				$this->f_number( 'number', __( 'Number of posts', 'wee-builder-pro' ), 5, 1, 20 ),
				$this->f_toggle( 'showDate', __( 'Show date', 'wee-builder-pro' ), false ),
			),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$posts = get_posts(
			array(
				'numberposts'         => $this->int( $node, 'number', 5, 1, 20 ),
				'post_status'         => 'publish',
				'orderby'             => 'date',
				'order'               => 'DESC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$html  = '';

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$title = wp_strip_all_tags( get_the_title( $post ) );
			$html .= '<li><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( '' === $title ? __( '(no title)', 'wee-builder-pro' ) : $title ) . '</a>'
				. ( $this->flag( $node, 'showDate' ) ? ' <span class="wee-wp__date">' . esc_html( get_the_date( '', $post ) ) . '</span>' : '' ) . '</li>';
		}

		return $this->shell( $node, 'recent-posts', $html );
	}
}
