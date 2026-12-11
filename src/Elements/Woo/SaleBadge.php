<?php
/**
 * Sale Badge: a label shown only while the product is on sale.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class SaleBadge extends WooElement {

	public function type(): string {
		return 'sale-badge';
	}

	public function label(): string {
		return __( 'Sale Badge', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'text',
				'label'   => __( 'Text', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Sale!', 'wee-builder-pro' ),
			),
			self::preset_field(),
		);
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product || ! $product->is_on_sale() ) {
			return '';
		}

		self::style();

		$text = $this->string( $node, 'text' );

		return '<span class="' . esc_attr( $this->preset_class( $node, 'wee-sale-badge onsale' ) ) . '">' . esc_html( '' !== $text ? $text : __( 'Sale!', 'wee-builder-pro' ) ) . '</span>';
	}

	public function placeholder( array $node ): string {
		return __( 'Sale!', 'wee-builder-pro' );
	}
}
