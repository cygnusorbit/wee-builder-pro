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
		add_action( 'wee_builder_dashboard_after_hero', array( self::class, 'card' ) ); // wee-patch-1331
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

	/**
	 * Registration card under the dashboard's Hello box (wee-patch-1331).
	 *
	 * @param mixed $brand Admin brand (name, logo_url).
	 */
	public static function card( $brand = array() ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$on     = License::enabled();
		$ok     = License::allows_pro();
		$d      = License::data();
		$notice = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts  = array(
			'activated'   => __( 'Your website is now registered.', 'wee-builder-pro' ),
			'deactivated' => __( 'Your website is no longer registered.', 'wee-builder-pro' ),
			'refused'     => '' !== $d['message'] ? $d['message'] : __( 'The key was not accepted.', 'wee-builder-pro' ),
			'error'       => __( 'That did not work. Check the key and your connection, then try again.', 'wee-builder-pro' ),
		);
		$mine   = ! is_array( $brand ) || ! isset( $brand['name'] ) || in_array( $brand['name'], array( 'WeellooW', 'Wee Builder' ), true );
		$key    = '<svg class="wee-reg__key" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.8-9.8M16 7l3 3"/></svg>';

		self::card_style();

		echo '<section class="wee-reg ' . ( $ok ? 'is-registered' : 'is-unregistered' ) . '">';
		echo '<div class="wee-reg__head"><h2><span class="dashicons ' . ( $ok ? 'dashicons-yes-alt' : 'dashicons-warning' ) . '" aria-hidden="true"></span>';
		echo esc_html( $ok ? __( 'Your Website is Registered', 'wee-builder-pro' ) : __( 'Your Website is Not Registered', 'wee-builder-pro' ) ) . '</h2>';
		echo '<button type="button" class="wee-reg__howbtn" aria-expanded="false" aria-controls="wee-reg-how"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span>' . esc_html__( 'How To?', 'wee-builder-pro' ) . '</button></div>';

		if ( isset( $texts[ $notice ] ) ) {
			echo '<p class="wee-reg__notice" role="status">' . esc_html( $texts[ $notice ] ) . '</p>';
		}

		echo '<p>' . esc_html( $ok ? __( 'Congratulations, and thank you for registering your website.', 'wee-builder-pro' ) : __( 'Enter your licence key to register your website.', 'wee-builder-pro' ) );

		if ( $mine ) {
			echo ' ' . esc_html__( 'To manage your licences, sign in on', 'wee-builder-pro' ) . ' <a href="https://1hotdesigns.com/" target="_blank" rel="noopener">1hotdesigns.com</a>.';
		}

		echo '</p>';
		echo '<form class="wee-reg__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_license' );
		echo '<input type="hidden" name="action" value="wee_license"><input type="hidden" name="from" value="dashboard">';
		echo '<label class="wee-reg__field">' . $key . '<span class="screen-reader-text">' . esc_html__( 'Licence key', 'wee-builder-pro' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput

		if ( ! $on ) {
			echo '<input type="text" value="' . esc_attr__( 'No key needed on this site', 'wee-builder-pro' ) . '" readonly></label>';
			echo '<button type="button" class="wee-reg__btn" disabled>' . esc_html__( 'Unregister', 'wee-builder-pro' ) . '</button>';
		} elseif ( $ok ) {
			echo '<input type="text" value="' . esc_attr( (string) preg_replace( '/[^-]/', '*', $d['key'] ) ) . '" readonly></label>';
			echo '<button class="wee-reg__btn" name="do" value="deactivate">' . esc_html__( 'Unregister', 'wee-builder-pro' ) . '</button>';
		} else {
			echo '<input type="text" name="key" value="" placeholder="' . esc_attr__( 'Licence key', 'wee-builder-pro' ) . '" autocomplete="off" required></label>';
			echo '<button class="wee-reg__btn" name="do" value="activate">' . esc_html__( 'Register', 'wee-builder-pro' ) . '</button>';
		}

		echo '</form>';
		echo '<div class="wee-reg__how" id="wee-reg-how" hidden><h3>' . esc_html__( 'How To Find Your Licence Key', 'wee-builder-pro' ) . '</h3><ol>';
		echo '<li>' . esc_html__( 'Your licence key comes with your Wee-Builder Pro purchase.', 'wee-builder-pro' ) . '</li>';
		echo '<li>' . esc_html__( 'Copy the key and paste it in the box above.', 'wee-builder-pro' ) . '</li>';
		echo '<li>' . esc_html__( 'Choose Register.', 'wee-builder-pro' ) . '</li></ol></div>';
		echo '</section>';
		wp_print_inline_script_tag( '(function(){var b=document.querySelector(".wee-reg__howbtn"),p=document.getElementById("wee-reg-how");if(b&&p){b.addEventListener("click",function(){p.hidden=!p.hidden;b.setAttribute("aria-expanded",p.hidden?"false":"true")})}})()' );
	}

	private static function card_style(): void {
		$d = 'body.wee-adm-screen.wee-adm-dark #wpbody-content .wee-reg';

		echo '<style>'
			. '.wee-reg{box-sizing:border-box;margin:0 0 20px;padding:44.8px;background:#fff;border-radius:5.6px;box-shadow:0 1px 2px rgba(0,0,0,.06),0 1px 3px rgba(0,0,0,.1);color:#555d66}'
			. '.wee-reg__head{display:flex;flex-wrap:wrap;align-items:center;gap:9px;margin:0 0 11.2px}'
			. '.wee-reg__head h2{display:flex;align-items:center;gap:9px;margin:0;padding:0;font-size:22.4px;font-weight:600;line-height:1.3;color:#32373c}'
			. '.wee-reg__head h2 .dashicons{width:17px;height:17px;font-size:17px;color:#65bc7b}.wee-reg.is-unregistered h2 .dashicons{color:#dba617}'
			. '.wee-reg__howbtn{display:inline-flex;align-items:center;gap:4px;padding:3.7px 4.3px;border:0;border-radius:4.3px;background:#f8f8f8;color:#32373c;font-size:12.32px;cursor:pointer}'
			. '.wee-reg__howbtn .dashicons{width:13px;height:13px;font-size:13px}'
			. '.wee-reg p{margin:0 0 16px;font-size:16px;line-height:1.7;color:#555d66}.wee-reg__notice{font-weight:600}'
			. '.wee-reg__form{display:flex;flex-wrap:wrap;gap:16px;margin:0}'
			. '.wee-reg__field{display:flex;flex:1 1 320px;align-items:center;gap:16px;box-sizing:border-box;min-height:55px;padding:6.4px 20px;background:#f8f8f8;border:1px solid #dfdfdf;border-radius:5.6px}'
			. '.wee-reg__key{flex:0 0 auto;width:17px;height:17px;color:#9ba0a6}'
			. '.wee-adm-screen .wrap .wee-reg__field input[type=text],.wee-reg__field input[type=text]{flex:1;min-width:0;margin:0;padding:0;border:0;background:transparent;box-shadow:none;font-size:16px;color:#1e1e1e}'
			. '.wee-reg__field:focus-within{border-color:#198fd9}'
			. '.wee-reg__btn{flex:0 0 auto;min-width:150px;min-height:55px;padding:0 32px;border:0;border-radius:5.6px;background:#198fd9;color:#fff;font-size:16px;font-weight:600;cursor:pointer}'
			. '.wee-reg__btn:hover{background:#1a80c0}.wee-reg__btn:disabled{opacity:.5;cursor:default}'
			. '.wee-reg__how{margin:24px 0 0;padding:22.4px;border:1px solid #dfdfdf;border-radius:11px}.wee-reg__how h3{margin:0 0 8px;font-size:18px;color:#32373c}.wee-reg__how li{font-size:14px}'
			. '@media (max-width:600px){.wee-reg{padding:22.4px}.wee-reg__field{flex-basis:100%;min-height:54px}.wee-reg__btn{width:100%;min-height:40px}}'
			. $d . '{background:#1f2227;box-shadow:none}' . $d . ' :is(h2,h3){color:#f0f1f3}' . $d . ' :is(p,li){color:#c3c7cd}'
			. $d . ' .wee-reg__howbtn{background:#2a2e35;color:#e6e8eb}'
			. $d . ' .wee-reg__field{background:#15171a;border-color:#444a52}' . $d . ' .wee-reg__field input[type=text]{background:transparent;border:0;color:#e6e8eb}'
			. $d . ' .wee-reg__how{border-color:#33373d}'
			. '</style>';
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

		$back = isset( $_POST['from'] ) && 'dashboard' === sanitize_key( wp_unslash( (string) $_POST['from'] ) );

		wp_safe_redirect( $back ? add_query_arg( 'wee_notice', $notice, admin_url( 'admin.php?page=weelloow' ) ) : self::url( $notice ) );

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
