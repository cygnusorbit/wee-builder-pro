<?php
/**
 * Product Description: the short or the full description.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductDescription extends WooElement {

	public function type(): string {
		return 'product-description';
	}

	public function label(): string {
		return __( 'Product Description', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'source',
				'label'   => __( 'Show', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'short' => __( 'Short description', 'wee-builder-pro' ),
					'full'  => __( 'Full description', 'wee-builder-pro' ),
				),
				'default' => 'short',
			),
		);
	}

	public function render( array $node, string $children_html ): string {
		$product = self::product();

		if ( null === $product ) {
			return '';
		}

		self::style();

		$full = 'full' === $this->string( $node, 'source' );
		$text = $full ? $product->get_description() : $product->get_short_description();

		if ( '' === trim( wp_strip_all_tags( (string) $text ) ) ) {
			return '';
		}

		$html = $full ? wpautop( wp_kses_post( (string) $text ) ) : (string) apply_filters( 'woocommerce_short_description', $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals

		return '<div class="wee-product-description">' . wp_kses_post( $html ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Description', 'wee-builder-pro' );
	}
}
