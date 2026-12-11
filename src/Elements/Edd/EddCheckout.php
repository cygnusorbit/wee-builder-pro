<?php
/**
 * EDD Checkout: the store's own checkout form (shortcode).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

final class EddCheckout extends EddElement {

	public function type(): string {
		return 'edd-checkout';
	}

	public function label(): string {
		return __( 'Downloads Checkout', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		if ( Scope::is_preview() ) {
			return self::note( __( 'Downloads Checkout: the store shows it here on the live page.', 'wee-builder-pro' ) );
		}

		self::enqueue_style();

		return '<div class="wee-edd-checkout">' . self::shortcode( 'download_checkout' ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Downloads Checkout', 'wee-builder-pro' );
	}
}
