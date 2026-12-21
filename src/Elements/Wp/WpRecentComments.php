<?php
/**
 * Recent Comments: the newest approved comments.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpRecentComments extends WpElement {

	public function type(): string {
		return 'wp-recent-comments';
	}

	public function label(): string {
		return __( 'Recent Comments', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array( $this->f_number( 'number', __( 'Number of comments', 'wee-builder-pro' ), 5, 1, 20 ) ),
			$this->list_fields()
		);
	}

	public function render( array $node, string $children_html ): string {
		$comments = get_comments(
			array(
				'number'      => $this->int( $node, 'number', 5, 1, 20 ),
				'status'      => 'approve',
				'post_status' => 'publish',
				'type'        => 'comment',
			)
		);
		$html     = '';

		foreach ( $comments as $comment ) {
			if ( ! $comment instanceof \WP_Comment || post_password_required( (int) $comment->comment_post_ID ) ) {
				continue;
			}

			$html .= '<li>' . wp_kses_post(
				sprintf(
					/* translators: 1: comment author, 2: linked post title. */
					_x( '%1$s on %2$s', 'recent comments', 'wee-builder-pro' ),
					'<span class="wee-wp__author">' . esc_html( get_comment_author( $comment ) ) . '</span>',
					'<a href="' . esc_url( get_comment_link( $comment ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( (int) $comment->comment_post_ID ) ) ) . '</a>'
				)
			) . '</li>';
		}

		return $this->shell( $node, 'recent-comments', $html );
	}
}
