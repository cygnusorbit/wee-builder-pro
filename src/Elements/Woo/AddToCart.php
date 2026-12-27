<?php
/**
 * Add to Cart: WooCommerce's own add-to-cart form (all product types).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

final class AddToCart extends WooElement {

	public function type(): string {
		return 'add-to-cart';
	}

	public function label(): string {
		return __( 'Add to Cart', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'context',
				'label'   => __( 'Form', 'wee-builder-pro' ),
				'type'    => 'select',
				'options' => array(
					'single' => __( 'Full form (quantity, variations)', 'wee-builder-pro' ),
					'loop'   => __( 'Button only (links to the product when options are needed)', 'wee-builder-pro' ),
				),
				'default' => 'single',
			),
			array(
				'key'     => 'full',
				'label'   => __( 'Full width button', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => false,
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

		$loop = 'loop' === $this->string( $node, 'context' );
		$out  = '';

		// wee-patch-1391: the editor shows the same control as the page.
		if ( Scope::is_preview() ) {
			self::cart();
		}

		$out = self::capture(
			$product,
			static function () use ( $loop ): void {
				if ( $loop ) {
					woocommerce_template_loop_add_to_cart();
				} else {
					woocommerce_template_single_add_to_cart();
				}
			}
		);

		if ( '' === trim( $out ) && Scope::is_preview() ) {
			$out = '<span class="button wee-shop-fake-button">' . esc_html( $product->single_add_to_cart_text() ) . '</span>';
		}

		$class = $this->preset_class( $node, 'wee-add-to-cart' ) . ( true === $this->content( $node, 'full' ) ? ' wee-add-to-cart--full' : '' );

		return '<div class="' . esc_attr( $class ) . '">' . $out . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Add to Cart', 'wee-builder-pro' );
	}
}
