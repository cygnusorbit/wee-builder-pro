<?php
/**
 * Dynamic tags for the product in scope.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Woo;

use WeeBuilderPro\Elements\Woo\WooElement;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Tags {

	/**
	 * A formatted price as plain text.
	 *
	 * @param mixed $value Price.
	 */
	public static function plain_price( mixed $value ): ?string {
		if ( '' === $value || null === $value ) {
			return null;
		}

		return html_entity_decode( wp_strip_all_tags( wc_price( (float) $value ) ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * `wee_builder_pro_dynamic_tags`: add the product tags.
	 *
	 * @param mixed $tags Tags keyed by slug.
	 * @return mixed
	 */
	public static function add( mixed $tags ): mixed {
		if ( ! is_array( $tags ) || ! Module::active() ) {
			return $tags;
		}

		$group    = __( 'Product', 'wee-builder-pro' );
		$fallback = array( 'key' => 'fallback', 'label' => __( 'Fallback', 'wee-builder-pro' ), 'placeholder' => '' );

		$defs = array(
			array(
				'slug'    => 'product_price',
				'label'   => __( 'Product price', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product ? html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' ) : null;
				},
			),
			array(
				'slug'    => 'product_regular_price',
				'label'   => __( 'Product regular price', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product ? self::plain_price( $product->get_regular_price() ) : null;
				},
			),
			array(
				'slug'    => 'product_sale_price',
				'label'   => __( 'Product sale price', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product && $product->is_on_sale() ? self::plain_price( $product->get_sale_price() ) : null;
				},
			),
			array(
				'slug'    => 'product_sku',
				'label'   => __( 'Product SKU', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product && '' !== $product->get_sku() ? $product->get_sku() : null;
				},
			),
			array(
				'slug'    => 'product_stock',
				'label'   => __( 'Product stock status', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					if ( ! $product ) {
						return null;
					}

					$text = (string) ( $product->get_availability()['availability'] ?? '' );

					return '' !== $text ? $text : ( $product->is_in_stock() ? __( 'In stock', 'wee-builder-pro' ) : __( 'Out of stock', 'wee-builder-pro' ) );
				},
			),
			array(
				'slug'    => 'product_sale_label',
				'label'   => __( 'Sale label (empty when not on sale)', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( array( 'key' => 'text', 'label' => __( 'Label', 'wee-builder-pro' ), 'placeholder' => __( 'Sale!', 'wee-builder-pro' ) ), $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					if ( ! $product || ! $product->is_on_sale() ) {
						return null;
					}

					return isset( $a['text'] ) && '' !== $a['text'] ? (string) $a['text'] : __( 'Sale!', 'wee-builder-pro' );
				},
			),
			array(
				'slug'    => 'product_rating',
				'label'   => __( 'Product average rating', 'wee-builder-pro' ),
				'returns' => 'text',
				'args'    => array( $fallback ),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product && (float) $product->get_average_rating() > 0 ? (string) $product->get_average_rating() : null;
				},
			),
			array(
				'slug'    => 'product_add_to_cart_url',
				'label'   => __( 'Add to cart link', 'wee-builder-pro' ),
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static function ( array $a, ?WP_Post $p ): ?string {
					$product = WooElement::product();

					return $product ? $product->add_to_cart_url() : null;
				},
			),
			array(
				'slug'    => 'cart_url',
				'label'   => __( 'Cart page link', 'wee-builder-pro' ),
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => wc_get_cart_url(),
			),
			array(
				'slug'    => 'checkout_url',
				'label'   => __( 'Checkout page link', 'wee-builder-pro' ),
				'returns' => 'url',
				'args'    => array(),
				'resolve' => static fn( array $a, ?WP_Post $p ): ?string => wc_get_checkout_url(),
			),
		);

		foreach ( $defs as $def ) {
			$def['group']        = $group;
			$tags[ $def['slug'] ] = $def;
		}

		return $tags;
	}
}
