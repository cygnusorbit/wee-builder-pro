<?php
/**
 * Plugin Name:       Wee-Builder Pro
 * Description:       Pro add-on for Wee-Builder: theme builder (header and footer templates with display conditions) and more.
 * Version:           1.0.16
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Author:            1HotDesigns
 * Author URI:        https://1hotdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wee-builder-pro
 *
 * NOTE: this file must stay parseable on PHP 7.4 so the guard can run on old
 * sites without a fatal error. Do not use PHP 8-only syntax here.
 *
 * @package WeeBuilderPro
 */

defined( 'ABSPATH' ) || exit;

define( 'WEE_BUILDER_PRO_VERSION', '1.0.16' );
define( 'WEE_BUILDER_PRO_FILE', __FILE__ );
define( 'WEE_BUILDER_PRO_PATH', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	function ( $class_name ) {
		$prefix = 'WeeBuilderPro\\';
		if ( strpos( $class_name, $prefix ) !== 0 ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WEE_BUILDER_PRO_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

/**
 * WooCommerce: declare compatibility with High-Performance Order Storage and
 * the Cart and Checkout blocks. It has to happen before WooCommerce
 * initialises, so it is hooked here and not on `wee_builder_loaded`.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WEE_BUILDER_PRO_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WEE_BUILDER_PRO_FILE, true );
		}
	}
);

/**
 * Pro needs Wee-Builder Core (it boots on `wee_builder_loaded`) and PHP 8.1.
 *
 * @return void
 */
function wee_builder_pro_bootstrap() {
	if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p><strong>Wee-Builder Pro</strong> needs PHP 8.1 or newer.</p></div>';
			}
		);
		return;
	}

	if ( ! defined( 'WEE_BUILDER_VERSION' ) ) {
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-warning"><p><strong>Wee-Builder Pro</strong> needs the free Wee-Builder plugin. Install and activate it first.</p></div>';
			}
		);
		return;
	}

	// Core fires wee_builder_loaded once; when it has already fired, boot now.
	if ( did_action( 'wee_builder_loaded' ) ) {
		\WeeBuilderPro\Plugin::boot();
	} else {
		add_action( 'wee_builder_loaded', array( '\WeeBuilderPro\Plugin', 'boot' ) );
	}
}
add_action( 'plugins_loaded', 'wee_builder_pro_bootstrap', 20 );
