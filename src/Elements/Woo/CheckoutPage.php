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
		return array(
			array( 'key' => 'useBlocks', 'label' => __( 'Use block version', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => false ),
		);
	}

	public function render( array $node, string $children_html ): string {
		if ( \WeeBuilderPro\Elements\Scope::is_preview() ) {
			return self::in_editor(
				fn (): string => $this->markup( $node ),
				__( 'Checkout: WooCommerce shows it here on the live page.', 'wee-builder-pro' )
			);
		}

		return $this->markup( $node );
	}

	/**
	 * The WooCommerce screen.
	 *
	 * @param array<string,mixed> $node Node.
	 */
	private function markup( array $node ): string {
		self::style();

		$html = true === $this->content( $node, 'useBlocks' ) ? WooBlocks::render( 'checkout' ) : '';

		if ( '' === $html ) {
			$html = do_shortcode( '[woocommerce_checkout]' );
		}

		return '<div class="wee-shop-checkout">' . $html . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Checkout', 'wee-builder-pro' );
	}
}
