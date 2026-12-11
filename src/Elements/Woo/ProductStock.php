<?php
/**
 * Product Stock: in stock / low stock / out of stock.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductStock extends WooElement {

	public function type(): string {
		return 'product-stock';
	}

	public function label(): string {
		return __( 'Product Stock', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'quantity',
				'label'   => __( 'Show the number in stock', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product ) {
			return '';
		}

		self::style();

		$state = $product->is_in_stock() ? 'in-stock' : 'out-of-stock';

		if ( $product->is_on_backorder() ) {
			$state = 'on-backorder';
		}

		$text = $product->get_availability()['availability'] ?? '';

		if ( '' === $text ) {
			$text = $product->is_in_stock() ? __( 'In stock', 'wee-builder-pro' ) : __( 'Out of stock', 'wee-builder-pro' );
		}

		if ( true === $this->content( $node, 'quantity' ) && $product->managing_stock() && $product->is_in_stock() && null !== $product->get_stock_quantity() ) {
			$text = sprintf( /* translators: %d: units in stock. */ __( '%d in stock', 'wee-builder-pro' ), (int) $product->get_stock_quantity() );
		}

		return '<p class="wee-product-stock wee-product-stock--' . esc_attr( $state ) . '">' . esc_html( wp_strip_all_tags( (string) $text ) ) . '</p>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Stock', 'wee-builder-pro' );
	}
}
