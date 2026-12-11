<?php
/**
 * Base of the myCRED elements (category "Community"): each wraps one of
 * myCRED's own shortcodes, with the permission rule of that data.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Mycred;

use WeeBuilderPro\Elements\Module\ModuleElement;
use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

abstract class MycredElement extends ModuleElement {

	public function category(): string {
		return 'community';
	}

	/**
	 * The myCRED shortcode tag(s), first that exists wins.
	 *
	 * @return string[]
	 */
	abstract protected function tags(): array;

	/**
	 * Whether the data belongs to the logged-in member only.
	 */
	protected function private_data(): bool {
		return true;
	}

	/**
	 * Shortcode attributes from the node.
	 *
	 * @param array<string,mixed> $node Node.
	 * @return array<string,string>
	 */
	protected function atts( array $node ): array {
		return array();
	}

	public function render( array $node, string $children_html ): string {
		if ( Scope::is_preview() ) {
			return self::note( sprintf( /* translators: %s: element name. */ __( '%s: myCRED shows live data here on the page.', 'wee-builder-pro' ), $this->label() ) );
		}

		if ( $this->private_data() && ! is_user_logged_in() ) {
			return '';
		}

		foreach ( $this->tags() as $tag ) {
			if ( shortcode_exists( $tag ) ) {
				self::enqueue_style();

				return '<div class="wee-mycred ' . esc_attr( 'wee-mycred--' . $this->type() ) . '">' . self::shortcode( $tag, $this->atts( $node ) ) . '</div>';
			}
		}

		return '';
	}

	public function placeholder( array $node ): string {
		return $this->label();
	}

	/**
	 * A "how many" number field.
	 *
	 * @return array<string,mixed>
	 */
	protected static function count_field( int $default ): array {
		return self::number_field( $default );
	}

	/**
	 * The number from a node, clamped.
	 *
	 * @param array<string,mixed> $node Node.
	 */
	protected function count( array $node, int $default ): string {
		$n = $this->content( $node, 'number' );

		return (string) ( is_numeric( $n ) ? max( 1, min( 24, (int) $n ) ) : $default );
	}
}
