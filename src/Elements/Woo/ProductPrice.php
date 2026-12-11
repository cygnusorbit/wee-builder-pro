<?php
/**
 * Product Price: the price (with the sale price struck through).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductPrice extends WooElement {

	public function type(): string {
		return 'product-price';
	}

	public function label(): string {
		return __( 'Product Price', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array( self::preset_field() );
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product ) {
			return '';
		}

		self::style();

		return '<div class="' . esc_attr( $this->preset_class( $node, 'wee-product-price price' ) ) . '">' . wp_kses_post( $product->get_price_html() ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Price', 'wee-builder-pro' );
	}
}
