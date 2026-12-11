<?php
/**
 * Cart: WooCommerce's own the cart (the shortcode), so payments,
 * coupons and login keep working.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class CartPage extends WooElement {

	public function type(): string {
		return 'cart';
	}

	public function label(): string {
		return __( 'Cart', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		if ( \WeeBuilderPro\Elements\Scope::is_preview() ) {
			return self::note( __( 'Cart: WooCommerce shows it here on the live page.', 'wee-builder-pro' ) );
		}

		self::style();

		return '<div class="wee-shop-cart">' . do_shortcode( '[woocommerce_cart]' ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Cart', 'wee-builder-pro' );
	}
}
