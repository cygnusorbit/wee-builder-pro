<?php
/**
 * WooCommerce module: loads only when WooCommerce is active.
 *
 * Registers the Shop elements, the product dynamic tags and the mini cart
 * fragment. HPOS / cart-checkout-blocks compatibility is declared from the
 * main plugin file (it must happen on `before_woocommerce_init`).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Woo;

use WeeBuilderPro\Elements\Woo as E;

defined( 'ABSPATH' ) || exit;

final class Module {

	private static bool $hooked = false;

	/**
	 * Whether WooCommerce is active.
	 */
	public static function active(): bool {
		/**
		 * Filters whether the WooCommerce module counts WooCommerce as active.
		 *
		 * @param bool $active Default: the WooCommerce class and its product API exist.
		 */
		return (bool) apply_filters( 'wee_builder_pro_woo_active', class_exists( 'WooCommerce' ) && function_exists( 'wc_get_product' ) );
	}

	/**
	 * Hook into WordPress and Core. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 25 );
		add_filter( 'wee_builder_pro_dynamic_tags', array( Tags::class, 'add' ) );
		add_filter( 'woocommerce_add_to_cart_fragments', array( E\MiniCart::class, 'fragments' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * Register the stylesheet (enqueued by the elements that need it).
	 */
	public static function assets(): void {
		wp_register_style( 'wee-pro-shop', plugins_url( 'assets/shop.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
	}

	/**
	 * `wee_builder_register_elements`.
	 *
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! self::active() || ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array(
			new E\ProductPrice(),
			new E\ProductImages(),
			new E\AddToCart(),
			new E\ProductRating(),
			new E\ProductDescription(),
			new E\ProductMeta(),
			new E\ProductStock(),
			new E\SaleBadge(),
			new E\ProductLoop(),
			new E\ResultCount(),
			new E\CatalogOrdering(),
			new E\MiniCart(),
			new E\CartPage(),
			new E\CheckoutPage(),
			new E\AccountPage(),
		) as $element ) {
			$registry->register( $element );
		}
	}
}
