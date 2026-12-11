<?php
/**
 * Product Images: the main image and the gallery thumbnails.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductImages extends WooElement {

	public function type(): string {
		return 'product-images';
	}

	public function label(): string {
		return __( 'Product Images', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'thumbnails',
				'label'   => __( 'Show gallery thumbnails', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'link',
				'label'   => __( 'Open the full image on click', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			self::preset_field(),
		);
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product ) {
			return '';
		}

		self::style();

		$main = (int) $product->get_image_id();
		$ids  = array_values( array_filter( array_map( 'intval', $product->get_gallery_image_ids() ) ) );
		$link = true === $this->content( $node, 'link' );

		if ( $main > 0 ) {
			array_unshift( $ids, $main );
		}

		$html = '<div class="' . esc_attr( $this->preset_class( $node, 'wee-product-images' ) ) . '">';

		if ( array() === $ids ) {
			$html .= '<div class="wee-product-images__main">' . wp_kses_post( wc_placeholder_img( 'woocommerce_single' ) ) . '</div></div>';

			return $html;
		}

		$figure = wp_get_attachment_image( $ids[0], 'woocommerce_single', false, array( 'class' => 'wee-product-images__img' ) );
		$full   = wp_get_attachment_image_url( $ids[0], 'full' );

		$html .= '<div class="wee-product-images__main">'
			. ( $link && $full ? '<a href="' . esc_url( $full ) . '">' . $figure . '</a>' : $figure )
			. '</div>';

		if ( true === $this->content( $node, 'thumbnails' ) && count( $ids ) > 1 ) {
			$html .= '<ul class="wee-product-images__thumbs">';

			foreach ( array_slice( $ids, 0, 8 ) as $id ) {
				$thumb = wp_get_attachment_image( $id, 'woocommerce_gallery_thumbnail' );
				$url   = wp_get_attachment_image_url( $id, 'full' );

				$html .= '<li>' . ( $link && $url ? '<a href="' . esc_url( $url ) . '">' . $thumb . '</a>' : $thumb ) . '</li>';
			}

			$html .= '</ul>';
		}

		return $html . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Images', 'wee-builder-pro' );
	}
}
