<?php
/**
 * EDD Cart: item count and total with a link to the checkout.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

defined( 'ABSPATH' ) || exit;

final class EddCart extends EddElement {

	public function type(): string {
		return 'edd-cart';
	}

	public function label(): string {
		return __( 'Downloads Cart', 'wee-builder-pro' );
	}

	public function schema(): array {
		return array(
			array( 'key' => 'label', 'label' => __( 'Label', 'wee-builder-pro' ), 'type' => 'text', 'default' => __( 'Cart', 'wee-builder-pro' ) ),
			array( 'key' => 'total', 'label' => __( 'Show the total', 'wee-builder-pro' ), 'type' => 'toggle', 'default' => true ),
		);
	}

	public function render( array $node, string $children_html ): string {
		$count = function_exists( 'edd_get_cart_quantity' ) ? (int) edd_get_cart_quantity() : 0;
		$total = true === $this->content( $node, 'total' ) && function_exists( 'edd_cart_total' ) ? html_entity_decode( wp_strip_all_tags( (string) edd_currency_filter( edd_format_amount( (float) edd_get_cart_total() ) ) ), ENT_QUOTES, 'UTF-8' ) : '';

		self::enqueue_style();

		/* translators: %d: items in the cart. */
		$aria = sprintf( _n( 'View cart, %d item', 'View cart, %d items', $count, 'wee-builder-pro' ), $count );

		return '<a class="wee-edd-cart" href="' . esc_url( (string) edd_get_checkout_uri() ) . '" aria-label="' . esc_attr( $aria ) . '"><span class="wee-edd-cart__label">' . esc_html( $this->string( $node, 'label' ) ) . '</span><span class="wee-edd-cart__count">' . $count . '</span>' . ( '' !== $total ? '<span class="wee-edd-cart__total">' . esc_html( $total ) . '</span>' : '' ) . '</a>';
	}

	public function placeholder( array $node ): string {
		return __( 'Downloads Cart', 'wee-builder-pro' );
	}
}
