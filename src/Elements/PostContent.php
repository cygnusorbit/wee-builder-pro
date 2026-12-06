<?php
/**
 * Post Content: the content of the post in scope (any editor: Wee-Builder,
 * blocks or classic).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class PostContent extends ThemeElement {

	/**
	 * Depth guard: a post's content must not contain a Post Content that
	 * shows the same post again.
	 */
	private static int $depth = 0;

	public function type(): string {
		return 'post-content';
	}

	public function label(): string {
		return __( 'Post Content', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'typography', 'color', 'align' );
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post || PostType::NAME === $post->post_type || self::$depth > 0 ) {
			return '';
		}

		if ( post_password_required( $post ) ) {
			return '<div class="wee-post-content">' . get_the_password_form( $post ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core markup.
		}

		++self::$depth;

		try {
			$html = Scope::in_loop(
				$post,
				static function () use ( $post ) {
					/** This filter is documented in wp-includes/post-template.php */
					return (string) apply_filters( 'the_content', (string) $post->post_content );
				}
			);
		} finally {
			--self::$depth;
		}

		return '<div class="wee-post-content">' . $html . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Post Content', 'wee-builder-pro' );
	}
}
