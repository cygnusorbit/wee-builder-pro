<?php
/**
 * Download Buy Button: EDD's own purchase form (price options, add to cart).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

final class DownloadBuyButton extends EddElement {

	public function type(): string {
		return 'edd-buy';
	}

	public function label(): string {
		return __( 'Download Buy Button', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'text', 'label' => __( 'Button text (empty: the store default)', 'wee-builder-pro' ), 'type' => 'text', 'default' => '' ),
			array( 'key' => 'price', 'label' => __( 'Show the price on the button', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$id = self::download_id();

		if ( $id <= 0 ) {
			return '';
		}

		self::enqueue_style();

		if ( Scope::is_preview() ) {
			return '<span class="wee-edd-fake-button">' . esc_html( '' !== $this->string( $node, 'text' ) ? $this->string( $node, 'text' ) : __( 'Purchase', 'wee-builder-pro' ) ) . '</span>';
		}

		$args = array( 'download_id' => $id, 'price' => true === $this->content( $node, 'price' ) );

		if ( '' !== $this->string( $node, 'text' ) ) {
			$args['text'] = $this->string( $node, 'text' );
		}

		return '<div class="wee-edd-buy">' . (string) edd_get_purchase_link( $args ) . '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Download Buy Button', 'wee-builder-pro' );
	}
}
