<?php
/**
 * Base of the Shop elements (category "Shop").
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

use WeeBuilderPro\Elements\Scope;
use WeeBuilderPro\Elements\ThemeElement;
use WC_Product;

defined( 'ABSPATH' ) || exit;

abstract class WooElement extends ThemeElement {

	/**
	 * Style presets every shop element understands (a modifier class).
	 *
	 * @return array<string,string>
	 */
	public static function presets(): array {
		return array(
			'default'  => __( 'Default', 'wee-builder-pro' ),
			'minimal'  => __( 'Minimal', 'wee-builder-pro' ),
			'bordered' => __( 'Bordered', 'wee-builder-pro' ),
			'card'     => __( 'Card', 'wee-builder-pro' ),
		);
	}

	public function category(): string {
		return 'shop';
	}

	/**
	 * The preset field, appended to a schema.
	 *
	 * @return array<string,mixed>
	 */
	public static function preset_field(): array {
		return array(
			'key'     => 'preset',
			'label'   => __( 'Style preset', 'wee-builder-pro' ),
			'type'    => 'select',
			'options' => self::presets(),
			'default' => 'default',
		);
	}

	/**
	 * The modifier class of the chosen preset.
	 *
	 * @param array<string,mixed> $node Node.
	 */
	protected function preset_class( array $node, string $base ): string {
		$preset = $this->string( $node, 'preset' );

		return $base . ' wee-shop--' . ( isset( self::presets()[ $preset ] ) ? $preset : 'default' );
	}

	/**
	 * The product in scope: the loop item, the queried product, or (in the
	 * editor) the newest published product.
	 */
	public static function product(): ?WC_Product {
		$post = Scope::post();

		if ( $post && 'product' === $post->post_type ) {
			$product = wc_get_product( $post );

			return $product instanceof WC_Product ? $product : null;
		}

		if ( Scope::is_preview() ) {
			$ids = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'return' => 'ids' ) );

			if ( ! empty( $ids ) ) {
				$product = wc_get_product( (int) $ids[0] );

				return $product instanceof WC_Product ? $product : null;
			}
		}

		return null;
	}

	/**
	 * Run a WooCommerce template function with $product (and the post) set,
	 * and return what it printed.
	 *
	 * @param WC_Product $product  Product.
	 * @param callable   $callback Prints markup.
	 */
	public static function capture( WC_Product $product, callable $callback ): string {
		$post = get_post( $product->get_id() );

		if ( ! $post instanceof \WP_Post ) {
			return '';
		}

		$previous = $GLOBALS['product'] ?? null;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$GLOBALS['product'] = $product;

		try {
			$markup = Scope::in_loop(
				$post,
				static function () use ( $callback ): string {
					ob_start();

					try {
						$callback();
					} finally {
						$out = (string) ob_get_clean();
					}

					return $out;
				}
			);

			return self::as_on_page( $markup );
		} finally {
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			$GLOBALS['product'] = $previous;
		}
	}

	/**
	 * wee-patch-1393: a WooCommerce screen drawn inside the editor, with the
	 * editor's own cart and account; the note stands in when it prints nothing.
	 *
	 * @param callable $markup Returns the markup.
	 * @param string   $note   Shown when there is nothing to draw.
	 */
	protected static function in_editor( callable $markup, string $note ): string {
		try {
			if ( function_exists( 'WC' ) ) {
				WC()->frontend_includes();
				self::cart();
			}

			$html = (string) $markup();
		} catch ( \Throwable $error ) {
			$html = '';
		}

		return '' === trim( wp_strip_all_tags( $html ) ) ? self::note( $note ) : self::as_on_page( $html );
	}

	/**
	 * Shop markup drawn for the editor gets what the theme adds to the finished
	 * page, such as its button class. wee-patch-1403.
	 */
	private static function as_on_page( string $html ): string {
		return Scope::is_preview() ? (string) apply_filters( 'wee_builder_pro_shop_markup', $html ) : $html;
	}

	/**
	 * Make sure the cart exists (REST and admin requests have none by default).
	 */
	protected static function cart(): ?\WC_Cart {
		if ( function_exists( 'wc_load_cart' ) && null === ( WC()->cart ?? null ) ) {
			wc_load_cart();
		}

		return WC()->cart instanceof \WC_Cart ? WC()->cart : null;
	}

	/**
	 * Enqueue the shop stylesheet on the front end.
	 */
	public static function enqueue_style(): void {
		// Block themes render the template before `wp_enqueue_scripts`, so register here too.
		if ( ! wp_style_is( 'wee-pro-shop', 'registered' ) ) {
			wp_register_style( 'wee-pro-shop', plugins_url( 'assets/shop.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		}

		wp_enqueue_style( 'wee-pro-shop' );
	}

	protected static function style(): void {
		self::enqueue_style();
	}

	/**
	 * Markup for an element that has nothing to show yet in the editor.
	 */
	protected static function note( string $text ): string {
		return Scope::is_preview() ? '<div class="wee-shop-note">' . esc_html( $text ) . '</div>' : '';
	}
}
