<?php
/**
 * Mini Cart: item count and total with a dropdown of the cart. Its markup is a
 * cart fragment, so it refreshes when something is added to the cart.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class MiniCart extends WooElement {

	public function type(): string {
		return 'mini-cart';
	}

	public function label(): string {
		return __( 'Mini Cart', 'wee-builder-pro' );
	}

	public function style_groups(): array {
		return array( 'spacing', 'color', 'align' );
	}

	public function schema(): array {
		return array(
			array(
				'key'     => 'total',
				'label'   => __( 'Show the cart total', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'dropdown',
				'label'   => __( 'Show the cart in a dropdown', 'wee-builder-pro' ),
				'type'    => 'toggle',
				'default' => true,
			),
			array(
				'key'     => 'label',
				'label'   => __( 'Label', 'wee-builder-pro' ),
				'type'    => 'text',
				'default' => __( 'Cart', 'wee-builder-pro' ),
			),
			self::preset_field(),
		);
	}

	/**
	 * The count and total: refreshed as a cart fragment.
	 */
	public static function badge(): string {
		$cart  = self::cart();
		$count = $cart ? (int) $cart->get_cart_contents_count() : 0;

		return '<span class="wee-mini-cart__badge">'
			. '<span class="wee-mini-cart__count">' . $count . '</span>'
			. '<span class="wee-mini-cart__total">' . ( $cart ? wp_kses_post( $cart->get_cart_subtotal() ) : '' ) . '</span></span>';
	}

	/**
	 * The cart contents of the dropdown: refreshed as a cart fragment.
	 */
	public static function list(): string {
		$cart = self::cart();
		$html = '';

		if ( $cart ) {
			ob_start();
			woocommerce_mini_cart();
			$html = (string) ob_get_clean();
		}

		return '<div class="wee-mini-cart__list">' . $html . '</div>';
	}

	/**
	 * `woocommerce_add_to_cart_fragments`.
	 *
	 * @param mixed $fragments Fragments.
	 * @return mixed
	 */
	public static function fragments( mixed $fragments ): mixed {
		if ( ! is_array( $fragments ) ) {
			return $fragments;
		}

		$fragments['.wee-mini-cart__badge'] = self::badge();
		$fragments['.wee-mini-cart__list']  = self::list();

		return $fragments;
	}

	public function render( array $node, string $children_html ): string {
		self::style();

		$label    = $this->string( $node, 'label' );
		$label    = '' !== $label ? $label : __( 'Cart', 'wee-builder-pro' );
		$total    = true === $this->content( $node, 'total' );
		$dropdown = true === $this->content( $node, 'dropdown' );
		$cart     = self::cart();
		$count    = $cart ? (int) $cart->get_cart_contents_count() : 0;
		$url      = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '';

		if ( ! \WeeBuilderPro\Elements\Scope::is_preview() ) {
			wp_enqueue_script( 'wc-cart-fragments' );
		}

		$class = $this->preset_class( $node, 'wee-mini-cart' ) . ( $total ? '' : ' wee-mini-cart--no-total' ) . ( $dropdown ? '' : ' wee-mini-cart--no-dropdown' );
		/* translators: %d: items in the cart. */
		$aria = sprintf( _n( 'View cart, %d item', 'View cart, %d items', $count, 'wee-builder-pro' ), $count );

		return '<div class="' . esc_attr( $class ) . '">'
			. '<a class="wee-mini-cart__toggle" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $aria ) . '"><span class="wee-mini-cart__label">' . esc_html( $label ) . '</span>' . self::badge() . '</a>'
			. ( $dropdown ? '<div class="wee-mini-cart__dropdown">' . self::list() . '</div>' : '' )
			. '</div>';
	}

	public function placeholder( array $node ): string {
		return __( 'Mini Cart', 'wee-builder-pro' );
	}
}
