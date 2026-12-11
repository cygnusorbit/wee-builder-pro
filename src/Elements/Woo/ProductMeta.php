<?php
/**
 * Product Meta: SKU, categories and tags.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class ProductMeta extends WooElement {

	public function type(): string {
		return 'product-meta';
	}

	public function label(): string {
		return __( 'Product Meta', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'sku',
				'label'   => __( 'Show SKU', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'categories',
				'label'   => __( 'Show categories', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'tags',
				'label'   => __( 'Show tags', 'wee-builder-pro' ),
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

		$rows = array();

		if ( true === $this->content( $node, 'sku' ) && wc_product_sku_enabled() && '' !== $product->get_sku() ) {
			$rows[] = '<li class="wee-product-meta__sku"><span>' . esc_html__( 'SKU:', 'wee-builder-pro' ) . '</span> ' . esc_html( $product->get_sku() ) . '</li>';
		}

		foreach ( array( 'categories' => 'product_cat', 'tags' => 'product_tag' ) as $key => $taxonomy ) {
			if ( true !== $this->content( $node, $key ) ) {
				continue;
			}

			$list = get_the_term_list( $product->get_id(), $taxonomy, '', ', ' );

			if ( is_string( $list ) && '' !== $list ) {
				$label  = 'categories' === $key ? __( 'Categories:', 'wee-builder-pro' ) : __( 'Tags:', 'wee-builder-pro' );
				$rows[] = '<li class="wee-product-meta__' . esc_attr( $key ) . '"><span>' . esc_html( $label ) . '</span> ' . wp_kses_post( $list ) . '</li>';
			}
		}

		return array() === $rows ? '' : '<ul class="wee-product-meta">' . implode( '', $rows ) . '</ul>';
	}

	public function placeholder( array $node ): string {
		return __( 'Product Meta', 'wee-builder-pro' );
	}
}
