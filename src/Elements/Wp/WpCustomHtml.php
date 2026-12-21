<?php
/**
 * Custom HTML: arbitrary markup, filtered like post content (no scripts or iframes).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class WpCustomHtml extends WpElement {

	public function type(): string {
		return 'wp-custom-html';
	}

	public function label(): string {
		return __( 'Custom HTML', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array_merge(
			$this->head_fields(),
			array( $this->f_area( 'html', __( 'HTML', 'wee-builder-pro' ), '' ) )
		);
	}

	public function placeholder( array $node ): string {
		return __( 'Custom HTML: type your markup in the settings.', 'wee-builder-pro' );
	}

	public function render( array $node, string $children_html ): string {
		return $this->shell( $node, 'custom-html', wp_kses_post( $this->string( $node, 'html' ) ), false );
	}
}
