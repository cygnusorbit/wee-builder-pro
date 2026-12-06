<?php
/**
 * Post Title: the title of the post in scope, optionally linked to it.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class PostTitle extends ThemeElement {

	public function type(): string {
		return 'post-title';
	}

	public function label(): string {
		return __( 'Post Title', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'tag',
				'label'   => __( 'HTML tag', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => self::tag_options(),
				'default' => 'h1',
			),
			array(
				'key'     => 'link',
				'label'   => __( 'Link to the post', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$post = Scope::post();

		if ( null === $post ) {
			return '';
		}

		$tag   = self::tag( $this->string( $node, 'tag' ) );
		$title = (string) get_the_title( $post );

		if ( '' === $title ) {
			return '';
		}

		$inner = esc_html( $title );

		if ( true === $this->content( $node, 'link' ) ) {
			$inner = '<a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . $inner . '</a>';
		}

		return '<' . $tag . ' class="wee-post-title">' . $inner . '</' . $tag . '>';
	}

	public function placeholder( array $node ): string {
		return __( 'Post Title', 'wee-builder-pro' );
	}
}
