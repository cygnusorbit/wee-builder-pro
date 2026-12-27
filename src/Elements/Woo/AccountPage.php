<?php
/**
 * My Account: WooCommerce's own the customer account area (the shortcode), so payments,
 * coupons and login keep working.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class AccountPage extends WooElement {

	public function type(): string {
		return 'my-account';
	}

	public function label(): string {
		return __( 'My Account', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'align' );
	}

	public function schema(): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		if ( \WeeBuilderPro\Elements\Scope::is_preview() ) {
			return self::in_editor(
				fn (): string => $this->markup( $node ),
				__( 'My Account: WooCommerce shows it here on the live page.', 'wee-builder-pro' )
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

		return '<div class="wee-shop-my-account">' . do_shortcode( '[woocommerce_my_account]' ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'My Account', 'wee-builder-pro' );
	}
}
