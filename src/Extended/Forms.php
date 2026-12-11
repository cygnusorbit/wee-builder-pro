<?php
/**
 * Contact forms: definitions are stored server-side (a visitor can never
 * choose the recipient), submissions go through admin-post with a honeypot,
 * a signed minimum-time token and a per-IP rate limit.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Extended;

defined( 'ABSPATH' ) || exit;

final class Forms {

	public const ACTION   = 'wee_pro_form';
	public const MAX_RATE = 5;

	public static function hooks(): void {
		add_action( 'admin_post_nopriv_' . self::ACTION, array( self::class, 'handle' ) );
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
	}

	/**
	 * Store a form definition and return its key.
	 *
	 * @param array<string,mixed> $def Clean definition.
	 */
	public static function remember( array $def ): string {
		$key = substr( sha1( (string) wp_json_encode( $def ) ), 0, 16 );

		if ( false === get_option( 'wee_pro_form_' . $key, false ) ) {
			update_option( 'wee_pro_form_' . $key, $def, false );
		}

		return $key;
	}

	/**
	 * A signed time token for the minimum-time check.
	 */
	public static function token(): string {
		$now = time();

		return $now . '.' . hash_hmac( 'sha256', (string) $now, wp_salt( 'nonce' ) );
	}

	/**
	 * Whether a token is valid and old enough (and not a day old).
	 *
	 * @param string $token Token.
	 */
	public static function token_ok( string $token ): bool {
		$parts = explode( '.', $token, 2 );

		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}

		$age = time() - (int) $parts[0];

		return hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), $parts[1] ) && $age >= 3 && $age <= DAY_IN_SECONDS;
	}

	/**
	 * Validate the posted values against a definition.
	 *
	 * @param array<string,mixed>  $def  Definition.
	 * @param array<string,mixed>  $post Raw posted values.
	 * @return array{values:array<int,array{label:string,value:string}>,reply:string,errors:string[]}
	 */
	public static function collect( array $def, array $post ): array {
		$out = array( 'values' => array(), 'reply' => '', 'errors' => array() );

		foreach ( (array) ( $def['fields'] ?? array() ) as $i => $field ) {
			$raw  = isset( $post[ 'f' . $i ] ) && is_scalar( $post[ 'f' . $i ] ) ? wp_unslash( (string) $post[ 'f' . $i ] ) : '';
			$type = (string) ( $field['type'] ?? 'text' );

			switch ( $type ) {
				case 'email':
					$value = sanitize_email( $raw );
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $raw );
					break;
				default:
					$value = sanitize_text_field( $raw );
			}

			$label = (string) ( $field['label'] ?? '' );

			if ( '' === $value ) {
				if ( ! empty( $field['required'] ) ) {
					$out['errors'][] = sprintf( /* translators: %s: field label. */ __( '%s is required.', 'wee-builder-pro' ), $label );
				}

				continue;
			}

			if ( 'email' === $type && ! is_email( $value ) ) {
				$out['errors'][] = sprintf( /* translators: %s: field label. */ __( '%s is not a valid email address.', 'wee-builder-pro' ), $label );
				continue;
			}

			if ( 'select' === $type && ! in_array( $value, (array) ( $field['options'] ?? array() ), true ) ) {
				$out['errors'][] = sprintf( /* translators: %s: field label. */ __( 'Choose a valid option for %s.', 'wee-builder-pro' ), $label );
				continue;
			}

			if ( 'email' === $type && '' === $out['reply'] ) {
				$out['reply'] = $value;
			}

			$out['values'][] = array( 'label' => $label, 'value' => substr( $value, 0, 5000 ) );
		}

		return $out;
	}

	/**
	 * admin-post handler.
	 */
	public static function handle(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form, protected by a signed time token, honeypot and rate limit.
		$ajax = isset( $_POST['wee_ajax'] );
		$key  = isset( $_POST['form'] ) && is_string( $_POST['form'] ) ? sanitize_key( wp_unslash( $_POST['form'] ) ) : '';
		$def  = '' !== $key ? get_option( 'wee_pro_form_' . $key, null ) : null;
		$post = $_POST;
		// phpcs:enable

		$result = self::process( is_array( $def ) ? $def : null, $post, self::client_id() );

		if ( $ajax ) {
			wp_send_json( $result, $result['ok'] ? 200 : 422 );
		}

		$back = wp_get_referer();
		$back = $back ? remove_query_arg( 'wee_form', $back ) : home_url( '/' );

		wp_safe_redirect( add_query_arg( 'wee_form', $key . ( $result['ok'] ? '-ok' : '-err' ), $back ) );
		exit;
	}

	/**
	 * Everything the handler decides, without output (testable).
	 *
	 * @param array<string,mixed>|null $def    Definition.
	 * @param array<string,mixed>      $post   Posted values.
	 * @param string                   $client Rate-limit identity.
	 * @return array{ok:bool,message:string}
	 */
	public static function process( ?array $def, array $post, string $client ): array {
		if ( null === $def ) {
			return array( 'ok' => false, 'message' => __( 'This form is not available.', 'wee-builder-pro' ) );
		}

		// A filled honeypot gets a fake success so bots learn nothing.
		if ( isset( $post['website_url'] ) && '' !== (string) $post['website_url'] ) {
			return array( 'ok' => true, 'message' => (string) ( $def['success'] ?? '' ) );
		}

		if ( ! self::token_ok( isset( $post['tk'] ) && is_string( $post['tk'] ) ? $post['tk'] : '' ) ) {
			return array( 'ok' => false, 'message' => __( 'Please wait a moment and send the form again.', 'wee-builder-pro' ) );
		}

		$rate = 'wee_pro_form_rl_' . md5( $client );
		$hits = (int) get_transient( $rate );

		if ( $hits >= self::MAX_RATE ) {
			return array( 'ok' => false, 'message' => __( 'Too many messages. Please try again later.', 'wee-builder-pro' ) );
		}

		$data = self::collect( $def, $post );

		if ( array() !== $data['errors'] ) {
			return array( 'ok' => false, 'message' => implode( ' ', $data['errors'] ) );
		}

		if ( array() === $data['values'] ) {
			return array( 'ok' => false, 'message' => __( 'The form is empty.', 'wee-builder-pro' ) );
		}

		$to = is_email( (string) ( $def['to'] ?? '' ) ) ? (string) $def['to'] : (string) get_option( 'admin_email' );
		$body = '';

		foreach ( $data['values'] as $row ) {
			$body .= $row['label'] . ': ' . $row['value'] . "\n";
		}

		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		if ( '' !== $data['reply'] ) {
			$headers[] = 'Reply-To: ' . $data['reply'];
		}

		set_transient( $rate, $hits + 1, 10 * MINUTE_IN_SECONDS );

		$sent = wp_mail( $to, wp_specialchars_decode( (string) ( $def['subject'] ?? __( 'New form message', 'wee-builder-pro' ) ), ENT_QUOTES ), $body, $headers );

		/**
		 * Fires after a form was submitted and validated.
		 *
		 * @param array<int,array{label:string,value:string}> $values Submitted values.
		 * @param bool                                        $sent   Whether the mail was sent.
		 */
		do_action( 'wee_builder_pro_form_submitted', $data['values'], $sent );

		return $sent
			? array( 'ok' => true, 'message' => (string) ( $def['success'] ?? '' ) )
			: array( 'ok' => false, 'message' => __( 'The message could not be sent. Please try again later.', 'wee-builder-pro' ) );
	}

	/**
	 * Rate-limit identity: the address of the visitor.
	 */
	private static function client_id(): string {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}
}
