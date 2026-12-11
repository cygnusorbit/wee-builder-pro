<?php
/**
 * Pro license: activation, status, grace period.
 *
 * The licence server is any HTTPS endpoint that speaks this JSON protocol
 * (POST, JSON body: action = activate|deactivate|check|update, key, site,
 * product, version). It answers {"success":bool,"status":"active|expired|invalid",
 * "expires":"YYYY-MM-DD"|"","message":""}. Set its address with the constant
 * WEE_BUILDER_PRO_LICENSE_URL or the filter `wee_builder_pro_license_url`.
 * With no address, licensing is off and Pro stays on (development, self-hosting).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Licensing;

defined( 'ABSPATH' ) || exit;

final class License {

	public const OPTION  = 'wee_pro_license';
	public const PRODUCT = 'wee-builder-pro';
	public const CRON    = 'wee_pro_license_check';
	/** How long a valid answer is trusted when the server cannot be reached. */
	public const GRACE = 7 * DAY_IN_SECONDS;

	/**
	 * The server address ('' = licensing off).
	 */
	public static function server(): string {
		$url = defined( 'WEE_BUILDER_PRO_LICENSE_URL' ) ? (string) WEE_BUILDER_PRO_LICENSE_URL : '';
		$url = (string) apply_filters( 'wee_builder_pro_license_url', $url );

		return 0 === strpos( $url, 'https://' ) || 0 === strpos( $url, 'http://localhost' ) ? $url : '';
	}

	public static function enabled(): bool {
		return '' !== self::server();
	}

	/**
	 * Stored licence data.
	 *
	 * @return array{key:string,status:string,expires:string,checked:int,message:string}
	 */
	public static function data(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		return array(
			'key'     => isset( $raw['key'] ) && is_string( $raw['key'] ) ? $raw['key'] : '',
			'status'  => isset( $raw['status'] ) && in_array( $raw['status'], array( 'active', 'expired', 'invalid', 'inactive' ), true ) ? $raw['status'] : 'inactive',
			'expires' => isset( $raw['expires'] ) && is_string( $raw['expires'] ) ? $raw['expires'] : '',
			'checked' => isset( $raw['checked'] ) ? (int) $raw['checked'] : 0,
			'message' => isset( $raw['message'] ) && is_string( $raw['message'] ) ? $raw['message'] : '',
		);
	}

	/**
	 * May Pro features run? Yes when licensing is off, or an active licence was
	 * confirmed recently enough.
	 */
	public static function allows_pro(): bool {
		if ( ! self::enabled() ) {
			return true;
		}

		$d = self::data();

		return 'active' === $d['status'] && time() - $d['checked'] <= self::GRACE;
	}

	/**
	 * Ask the server.
	 *
	 * @param string $action activate|deactivate|check|update.
	 * @param string $key    Licence key.
	 * @return array<string,mixed>|\WP_Error Decoded answer.
	 */
	public static function request( string $action, string $key ): array|\WP_Error {
		if ( ! self::enabled() ) {
			return new \WP_Error( 'wee_pro_license_off', __( 'No licence server is set up.', 'wee-builder-pro' ) );
		}

		$response = wp_remote_post(
			self::server(),
			array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json', 'Accept' => 'application/json' ),
				'body'    => (string) wp_json_encode(
					array(
						'action'  => $action,
						'key'     => $key,
						'site'    => home_url(),
						'product' => self::PRODUCT,
						'version' => defined( 'WEE_BUILDER_PRO_VERSION' ) ? WEE_BUILDER_PRO_VERSION : '',
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) || ! is_array( $data ) ) {
			return new \WP_Error( 'wee_pro_license_bad', __( 'The licence server gave an unexpected answer.', 'wee-builder-pro' ) );
		}

		return $data;
	}

	/**
	 * @param array<string,mixed> $answer Server answer.
	 */
	private static function store( string $key, array $answer ): array {
		$status = isset( $answer['status'] ) && is_string( $answer['status'] ) ? $answer['status'] : ( ! empty( $answer['success'] ) ? 'active' : 'invalid' );
		$status = in_array( $status, array( 'active', 'expired', 'invalid' ), true ) ? $status : 'invalid';
		$data   = array(
			'key'     => $key,
			'status'  => $status,
			'expires' => isset( $answer['expires'] ) && is_string( $answer['expires'] ) && 1 === preg_match( '/\A\d{4}-\d{2}-\d{2}\z/', $answer['expires'] ) ? $answer['expires'] : '',
			'checked' => time(),
			'message' => isset( $answer['message'] ) && is_string( $answer['message'] ) ? sanitize_text_field( $answer['message'] ) : '',
		);

		update_option( self::OPTION, $data, false );

		return $data;
	}

	/**
	 * Activate a key on this site.
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function activate( string $key ): array|\WP_Error {
		$key = trim( sanitize_text_field( $key ) );

		if ( 1 !== preg_match( '/\A[A-Za-z0-9-]{8,64}\z/', $key ) ) {
			return new \WP_Error( 'wee_pro_license_key', __( 'That does not look like a licence key.', 'wee-builder-pro' ) );
		}

		$answer = self::request( 'activate', $key );

		if ( is_wp_error( $answer ) ) {
			return $answer;
		}

		return self::store( $key, $answer );
	}

	/**
	 * Free the key and forget it here (also when the server cannot be reached).
	 */
	public static function deactivate(): void {
		$d = self::data();

		if ( '' !== $d['key'] && self::enabled() ) {
			self::request( 'deactivate', $d['key'] );
		}

		delete_option( self::OPTION );
	}

	/**
	 * Re-check the stored key. A server that cannot be reached changes nothing
	 * (the grace period decides).
	 *
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function check(): array|\WP_Error {
		$d = self::data();

		if ( '' === $d['key'] ) {
			return new \WP_Error( 'wee_pro_license_none', __( 'There is no licence key.', 'wee-builder-pro' ) );
		}

		$answer = self::request( 'check', $d['key'] );

		return is_wp_error( $answer ) ? $answer : self::store( $d['key'], $answer );
	}
}
