<?php
/**
 * Checkout: WooCommerce's own the checkout form (the shortcode), so payments,
 * coupons and login keep working.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class CheckoutPage extends WooElement {

	public function type(): string {
		return 'checkout';
	}

	public function label(): string {
		return __( 'Checkout', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		if ( \WeeBuilderPro\Elements\Scope::is_preview() ) {
			return self::note( __( 'Checkout: WooCommerce shows it here on the live page.', 'wee-builder-pro' ) );
		}

		self::style();

		return '<div class="wee-shop-checkout">' . do_shortcode( '[woocommerce_checkout]' ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Checkout', 'wee-builder-pro' );
	}
}
