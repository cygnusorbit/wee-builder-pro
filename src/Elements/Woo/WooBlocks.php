<?php
/**
 * WooCommerce's block-based Cart / Checkout markup, asked from WooCommerce
 * itself so it matches the installed version.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Woo;

defined( 'ABSPATH' ) || exit;

final class WooBlocks {

	/**
	 * Methods of WC_Install that return the default block page content.
	 *
	 * @var array<string,string>
	 */
	private const SOURCES = array(
		'cart'     => 'get_cart_block_content',
		'checkout' => 'get_checkout_block_content',
	);

	/**
	 * The block markup for a page ('cart' or 'checkout'), or '' when this
	 * WooCommerce cannot supply it.
	 */
	public static function markup( string $page ): string {
		if ( ! isset( self::SOURCES[ $page ] ) || ! class_exists( '\WC_Install' ) ) {
			return '';
		}

		$method = self::SOURCES[ $page ];

		try {
			if ( ! method_exists( '\WC_Install', $method ) ) {
				return '';
			}

			$ref = new \ReflectionMethod( '\WC_Install', $method );

			if ( ! $ref->isStatic() ) {
				return '';
			}

			$ref->setAccessible( true );
			$markup = $ref->invoke( null );
		} catch ( \Throwable $e ) {
			return '';
		}

		return is_string( $markup ) && false !== strpos( $markup, 'wp:woocommerce/' . $page ) ? $markup : '';
	}

	/**
	 * Render a page as blocks, or '' to let the caller use the shortcode.
	 */
	public static function render( string $page ): string {
		$markup = self::markup( $page );

		return '' === $markup ? '' : do_blocks( $markup );
	}
}
