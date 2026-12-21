<?php
/**
 * Post Navigation: the previous and the next published post of the same type.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class PostNavigation extends ThemeElement {

	public function type(): string {
		return 'post-navigation';
	}

	public function label(): string {
		return __( 'Post Navigation', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'prevLabel', 'label' => __( 'Previous label', 'wee-builder-pro' ), 'type' => 'text', 'default' => '← Previous' ),
			array( 'key' => 'nextLabel', 'label' => __( 'Next label', 'wee-builder-pro' ), 'type' => 'text', 'default' => 'Next →' ),
		);
	}

	/**
	 * The neighbour post.
	 *
	 * @param \WP_Post $post Current post.
	 * @param bool     $next True for the next (newer) post.
	 */
	private static function neighbour( \WP_Post $post, bool $next ): ?\WP_Post {
		$found = get_posts(
			array(
				'post_type'      => $post->post_type,
				'post_status'    => 'publish',
				'numberposts'    => 1,
				'orderby'        => 'date',
				'order'          => $next ? 'ASC' : 'DESC',
				'post__not_in'   => array( $post->ID ),
				'no_found_rows'  => true,
				'date_query'     => array( array( $next ? 'after' : 'before' => $post->post_date, 'inclusive' => false ) ),
			)
		);

		return isset( $found[0] ) && $found[0] instanceof \WP_Post ? $found[0] : null;
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$prev = self::neighbour( $post, false );
		$next = self::neighbour( $post, true );

		if ( null === $prev && null === $next ) {
			return '';
		}

		$html = '';

		if ( null !== $prev ) {
			$html .= '<a class="wee-post-nav__prev" href="' . esc_url( (string) get_permalink( $prev ) ) . '" rel="prev"><span class="wee-post-nav__label">' . esc_html( $this->string( $node, 'prevLabel' ) ) . '</span><h5 class="wee-post-nav__title">' . esc_html( wp_strip_all_tags( get_the_title( $prev ) ) ) . '</h5></a>';
		}

		if ( null !== $next ) {
			$html .= '<a class="wee-post-nav__next" href="' . esc_url( (string) get_permalink( $next ) ) . '" rel="next"><span class="wee-post-nav__label">' . esc_html( $this->string( $node, 'nextLabel' ) ) . '</span><h5 class="wee-post-nav__title">' . esc_html( wp_strip_all_tags( get_the_title( $next ) ) ) . '</h5></a>';
		}

		return self::base_css() . '<nav class="wee-post-nav" aria-label="' . esc_attr__( 'Posts', 'wee-builder-pro' ) . '">' . $html . '</nav>';
	}
}
