<?php
/**
 * Base of the Easy Digital Downloads elements (category "Shop").
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Edd;

use WeeBuilderPro\Elements\Module\ModuleElement;
use WeeBuilderPro\Elements\Scope;

defined( 'ABSPATH' ) || exit;

abstract class EddElement extends ModuleElement {

	public function category(): string {
		return 'shop';
	}

	/**
	 * The download in scope: loop item, queried download, or (in the editor)
	 * the newest published download.
	 */
	public static function download_id(): int {
		$post = Scope::post();

		if ( $post && 'download' === $post->post_type ) {
			return (int) $post->ID;
		}

		if ( Scope::is_preview() ) {
			$ids = get_posts( array( 'post_type' => 'download', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'suppress_filters' => true ) );

			return isset( $ids[0] ) ? (int) $ids[0] : 0;
		}

		return 0;
	}

	/**
	 * The price as plain text ("$12.00"), or "Free".
	 *
	 * @param int $id Download id.
	 */
	public static function price_text( int $id ): string {
		if ( function_exists( 'edd_is_free_download' ) && edd_is_free_download( $id ) ) {
			return __( 'Free', 'wee-builder-pro' );
		}

		$price = edd_get_download_price( $id );

		return html_entity_decode( wp_strip_all_tags( (string) edd_currency_filter( edd_format_amount( (float) $price ) ) ), ENT_QUOTES, 'UTF-8' );
	}
}
