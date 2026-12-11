<?php
/**
 * Download Price.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

defined( 'ABSPATH' ) || exit;

final class DownloadPrice extends EddElement {

	public function type(): string {
		return 'edd-price';
	}

	public function label(): string {
		return __( 'Download Price', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		$id = self::download_id();

		if ( $id <= 0 ) {
			return '';
		}

		self::enqueue_style();

		return '<div class="wee-edd-price">' . esc_html( self::price_text( $id ) ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Download Price', 'wee-builder-pro' );
	}
}
