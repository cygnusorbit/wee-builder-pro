<?php
/**
 * Easy Digital Downloads module: loads only when EDD is active.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Edd;

use WeeBuilderPro\Elements\Edd as E;

defined( 'ABSPATH' ) || exit;

final class Module {

	private static bool $hooked = false;

	public static function active(): bool {
		return (bool) apply_filters( 'wee_builder_pro_edd_active', function_exists( 'EDD' ) && function_exists( 'edd_get_download_price' ) );
	}

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;

		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 27 );
		add_filter( 'wee_builder_pro_condition_types', array( self::class, 'types' ) );
		add_filter( 'wee_builder_pro_condition_context', array( self::class, 'context' ) );
		add_filter( 'wee_builder_pro_dynamic_tags', array( self::class, 'tags' ) );
	}

	/**
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! self::active() || ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array( new E\DownloadPrice(), new E\DownloadBuyButton(), new E\DownloadsGrid(), new E\EddCheckout(), new E\EddAccount(), new E\EddCart() ) as $element ) {
			$registry->register( $element );
		}
	}

	/**
	 * @param mixed $types Rule types.
	 * @return mixed
	 */
	public static function types( mixed $types ): mixed {
		if ( ! is_array( $types ) || ! self::active() ) {
			return $types;
		}

		$types['edd_download'] = array( 'label' => __( 'Downloads: a download page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 6 );
		$types['edd_archive']  = array( 'label' => __( 'Downloads: archive or category', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 5 );
		$types['edd_checkout'] = array( 'label' => __( 'Downloads: checkout page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 );
		$types['edd_success']  = array( 'label' => __( 'Downloads: purchase confirmation page', 'wee-builder-pro' ), 'value' => 'none', 'weight' => 7 );

		return $types;
	}

	/**
	 * @param mixed $ctx Context.
	 * @return mixed
	 */
	public static function context( mixed $ctx ): mixed {
		if ( ! is_array( $ctx ) || ! self::active() ) {
			return $ctx;
		}

		$ctx['edd_download'] = is_singular( 'download' );
		$ctx['edd_archive']  = is_post_type_archive( 'download' ) || is_tax( array( 'download_category', 'download_tag' ) );
		$ctx['edd_checkout'] = function_exists( 'edd_is_checkout' ) && edd_is_checkout();
		$ctx['edd_success']  = function_exists( 'edd_is_success_page' ) && edd_is_success_page();

		return $ctx;
	}

	/**
	 * @param mixed $tags Tags.
	 * @return mixed
	 */
	public static function tags( mixed $tags ): mixed {
		if ( ! is_array( $tags ) || ! self::active() ) {
			return $tags;
		}

		$tags['download_price']  = array(
			'slug'    => 'download_price',
			'label'   => __( 'Download price', 'wee-builder-pro' ),
			'group'   => __( 'Download', 'wee-builder-pro' ),
			'returns' => 'text',
			'args'    => array(),
			'resolve' => static function ( array $a, $p ): ?string {
				$id = E\EddElement::download_id();

				return $id > 0 ? E\EddElement::price_text( $id ) : null;
			},
		);
		$tags['edd_checkout_url'] = array(
			'slug'    => 'edd_checkout_url',
			'label'   => __( 'Downloads checkout link', 'wee-builder-pro' ),
			'group'   => __( 'Download', 'wee-builder-pro' ),
			'returns' => 'url',
			'args'    => array(),
			'resolve' => static fn( array $a, $p ): ?string => (string) edd_get_checkout_uri(),
		);

		return $tags;
	}
}
