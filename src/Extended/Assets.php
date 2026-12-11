<?php
/**
 * Front-end assets of the extended elements: one script and one stylesheet,
 * enqueued only when a page renders one of them (or a motion class).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Extended;

defined( 'ABSPATH' ) || exit;

final class Assets {

	/**
	 * Register (lazily: block themes render before `wp_enqueue_scripts`) and enqueue.
	 */
	public static function use(): void {
		if ( ! wp_style_is( 'wee-pro-ext', 'registered' ) ) {
			wp_register_style( 'wee-pro-ext', plugins_url( 'assets/extended.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
			wp_register_script( 'wee-pro-ext', plugins_url( 'assets/extended.js', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}

		wp_enqueue_style( 'wee-pro-ext' );
		wp_enqueue_script( 'wee-pro-ext' );
	}
}
