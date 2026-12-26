<?php
/**
 * Featured Image of the post in scope.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements;

defined( 'ABSPATH' ) || exit;

final class FeaturedImage extends ThemeElement {

	public function type(): string {
		return 'featured-image';
	}

	public function label(): string {
		return __( 'Featured Image', 'wee-builder-pro' );
	}

	public function category(): string {
		return 'theme';
	}

	public function style_groups(): array {
		return array( 'spacing', 'size', 'border', 'align' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'size',
				'label'   => __( 'Image size', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'thumbnail' => __( 'Thumbnail', 'wee-builder-pro' ),
					'medium'    => __( 'Medium', 'wee-builder-pro' ),
					'large'     => __( 'Large', 'wee-builder-pro' ),
					'full'      => __( 'Full size', 'wee-builder-pro' ),
				),
				'default' => 'large',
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

		// wee-patch-1351: extra images show as a slideshow on the item's own page, never in a grid card.
		if ( null !== $post && ! Scope::is_preview() && 0 === Scope::index() && is_singular() && get_queried_object_id() === $post->ID && true !== $this->content( $node, 'link' ) ) {
			$slides = (string) apply_filters( 'wee_builder_pro_featured_slideshow', '', $post->ID );

			if ( '' !== $slides ) {
				return '<figure class="wee-featured-image weelloow-featured weelloow-featured--slideshow">' . $slides . '</figure>';
			}
		}

		if ( null === $post || ! has_post_thumbnail( $post ) ) {
			return '';
		}

		$size = $this->string( $node, 'size' );
		$size = in_array( $size, array( 'thumbnail', 'medium', 'large', 'full' ), true ) ? $size : 'large';
		$img  = (string) get_the_post_thumbnail( $post, $size, array( 'class' => 'wee-featured-image__img' ) );

		if ( '' === $img ) {
			return '';
		}

		if ( true === $this->content( $node, 'link' ) ) {
			$img = '<a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . $img . '</a>';
		}

		return '<figure class="wee-featured-image">' . $img . '</figure>';
	}

	public function placeholder( array $node ): string {
		return __( 'Featured Image (the post has none)', 'wee-builder-pro' );
	}
}
