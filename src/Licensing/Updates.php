<?php
/**
 * Updates for the Pro add-on from the licence server (valid licence only), the
 * daily licence re-check, and the `wee_builder_tier` answer.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Licensing;

defined( 'ABSPATH' ) || exit;

final class Updates {

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_filter( 'pre_set_site_transient_update_plugins', array( self::class, 'inject' ) );
		add_action( License::CRON, array( License::class, 'check' ) );
		add_action( 'init', array( self::class, 'schedule' ) );
	}

	public static function schedule(): void {
		if ( License::enabled() && false === wp_next_scheduled( License::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', License::CRON );
		}
	}

	/**
	 * Add a newer Pro version to the update list.
	 *
	 * @param mixed $transient Update transient.
	 * @return mixed
	 */
	public static function inject( $transient ) {
		if ( ! is_object( $transient ) || ! License::enabled() || ! defined( 'WEE_BUILDER_PRO_FILE' ) ) {
			return $transient;
		}

		$d = License::data();

		if ( '' === $d['key'] || 'active' !== $d['status'] ) {
			return $transient;
		}

		$answer = License::request( 'update', $d['key'] );

		if ( is_wp_error( $answer ) || empty( $answer['version'] ) || empty( $answer['package'] ) || ! is_string( $answer['version'] ) || ! is_string( $answer['package'] ) ) {
			return $transient;
		}

		if ( ! defined( 'WEE_BUILDER_PRO_VERSION' ) || ! version_compare( $answer['version'], WEE_BUILDER_PRO_VERSION, '>' ) || 0 !== strpos( $answer['package'], 'https://' ) ) {
			return $transient;
		}

		$basename = plugin_basename( WEE_BUILDER_PRO_FILE );

		$transient->response[ $basename ] = (object) array(
			'id'           => $basename,
			'slug'         => License::PRODUCT,
			'plugin'       => $basename,
			'new_version'  => $answer['version'],
			'package'      => $answer['package'],
			'url'          => isset( $answer['url'] ) && is_string( $answer['url'] ) ? esc_url_raw( $answer['url'] ) : '',
			'tested'       => isset( $answer['tested'] ) && is_string( $answer['tested'] ) ? sanitize_text_field( $answer['tested'] ) : '',
			'requires_php' => '8.1',
		);

		return $transient;
	}
}
