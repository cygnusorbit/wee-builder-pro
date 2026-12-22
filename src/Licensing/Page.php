<?php
/**
 * The "License" screen (WeellooW menu, secondary tab).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Licensing;

defined( 'ABSPATH' ) || exit;

final class Page {

	public const SLUG = 'wee-license';

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_license', array( self::class, 'handle' ) );
		add_filter( 'wee_builder_admin_registration', array( self::class, 'registration' ) );
	}

	/**
	 * @param mixed $pages Screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::SLUG ] = array(
			'title'      => __( 'License', 'wee-builder-pro' ),
			'capability' => 'manage_options',
			'callback'   => array( self::class, 'render' ),
			'group'      => 'secondary',
			'order'      => 70,
			'icon'       => 'dashicons-admin-network',
		);

		return $pages;
	}

	/**
	 * Header badge: registered when Pro may run (licensing off counts as registered).
	 *
	 * @param mixed $current Value so far.
	 */
	public static function registration( $current ): string {
		return License::allows_pro() ? 'registered' : 'unregistered';
	}

	public static function url( string $notice = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );

		return '' === $notice ? $url : add_query_arg( 'wee_notice', $notice, $url );
	}

	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_license' );

		$do     = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( (string) $_POST['do'] ) ) : '';
		$notice = 'error';

		if ( 'activate' === $do ) {
			$key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['key'] ) ) : '';
			$result = License::activate( $key );
			$notice = is_wp_error( $result ) ? 'error' : ( 'active' === $result['status'] ? 'activated' : 'refused' );
		} elseif ( 'deactivate' === $do ) {
			License::deactivate();
			$notice = 'deactivated';
		} elseif ( 'check' === $do ) {
			$notice = is_wp_error( License::check() ) ? 'error' : 'checked';
		}

		wp_safe_redirect( self::url( $notice ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		$d      = License::data();
		$notice = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts  = array( 'activated' => __( 'Licence activated.', 'wee-builder-pro' ), 'deactivated' => __( 'Licence removed from this site.', 'wee-builder-pro' ), 'checked' => __( 'Licence checked.', 'wee-builder-pro' ) );
		$labels = array( 'active' => __( 'Active', 'wee-builder-pro' ), 'expired' => __( 'Expired', 'wee-builder-pro' ), 'invalid' => __( 'Not valid', 'wee-builder-pro' ), 'inactive' => __( 'Not activated', 'wee-builder-pro' ) );

		echo '<div class="wrap wee-adm-wrap"><h1 class="screen-reader-text">' . esc_html__( 'License', 'wee-builder-pro' ) . '</h1>';

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		} elseif ( 'refused' === $notice ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( '' !== $d['message'] ? $d['message'] : __( 'The key was not accepted.', 'wee-builder-pro' ) ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That did not work. Check the key and your connection, then try again.', 'wee-builder-pro' ) . '</p></div>';
		}

		echo '<section class="wee-adm-card"><h2>' . esc_html__( 'Wee-Builder Pro licence', 'wee-builder-pro' ) . '</h2>';

		if ( ! License::enabled() ) {
			echo '<p>' . esc_html__( 'Licensing is not set up on this site, so every Pro feature is on. A licence server address can be added with the WEE_BUILDER_PRO_LICENSE_URL constant.', 'wee-builder-pro' ) . '</p></section></div>';

			return;
		}

		echo '<p><strong>' . esc_html__( 'Status:', 'wee-builder-pro' ) . '</strong> ' . esc_html( $labels[ $d['status'] ] ) . ( '' !== $d['expires'] ? ' · ' . esc_html( sprintf( /* translators: %s: date */ __( 'renews or ends %s', 'wee-builder-pro' ), $d['expires'] ) ) : '' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_license' );
		echo '<input type="hidden" name="action" value="wee_license">';

		if ( '' === $d['key'] || 'active' !== $d['status'] ) {
			echo '<p><label>' . esc_html__( 'Licence key', 'wee-builder-pro' ) . '<br><input type="text" class="regular-text" name="key" value="" autocomplete="off" required></label></p><button class="button button-primary" name="do" value="activate">' . esc_html__( 'Activate', 'wee-builder-pro' ) . '</button>';
		} else {
			echo '<p>' . esc_html__( 'Key:', 'wee-builder-pro' ) . ' <code>' . esc_html( substr( $d['key'], 0, 4 ) . str_repeat( '•', 8 ) . substr( $d['key'], -4 ) ) . '</code></p><button class="button" name="do" value="check">' . esc_html__( 'Check now', 'wee-builder-pro' ) . '</button> <button class="button" name="do" value="deactivate">' . esc_html__( 'Deactivate on this site', 'wee-builder-pro' ) . '</button>';
		}

		echo '</form></section></div>';
	}
}
