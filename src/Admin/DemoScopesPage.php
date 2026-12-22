<?php
/**
 * Demos screen: which imported kits run as their own demo (slug, preview, default kit).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Admin;

use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Demos\Scopes;

defined( 'ABSPATH' ) || exit;

final class DemoScopesPage {

	public const PAGE = 'wee-demos';

	public static function hooks(): void {
		if ( false !== has_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) ) ) {
			return;
		}

		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_demos_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * @param mixed $pages Shell screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( is_array( $pages ) ) {
			$pages[ self::PAGE ] = array( 'title' => __( 'Demos', 'wee-builder-pro' ), 'capability' => 'manage_options', 'callback' => array( self::class, 'render' ), 'group' => 'secondary', 'order' => 31, 'icon' => 'dashicons-admin-multisite' );
		}

		return $pages;
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ! str_ends_with( $hook, '_page_' . self::PAGE ) ) {
			return;
		}

		wp_enqueue_style( 'wee-builder-pro-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		wp_enqueue_style( 'wee-builder-pro-admin', plugins_url( 'assets/admin.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		wp_register_script( 'wee-demos', '', array(), WEE_BUILDER_PRO_VERSION, true );
		wp_enqueue_script( 'wee-demos' );
		wp_add_inline_script( 'wee-demos', "document.addEventListener('click',function(e){var b=e.target.closest('.wee-switch[data-for]');if(!b){return;}var on=b.getAttribute('aria-checked')!=='true';b.setAttribute('aria-checked',on?'true':'false');var i=document.getElementById(b.getAttribute('data-for'));if(i){i.value=on?'1':'0';}});" );
	}

	/**
	 * Clean slug, or '' when unusable.
	 */
	public static function clean_slug( string $slug, string $fallback ): string {
		$slug = sanitize_title( '' !== trim( $slug ) ? $slug : $fallback );

		return in_array( $slug, Scopes::RESERVED, true ) ? '' : $slug;
	}

	public static function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_demos_save' );

		$posted = isset( $_POST['scope'] ) && is_array( $_POST['scope'] ) ? wp_unslash( $_POST['scope'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- checked; every value is cleaned below.
		$kits   = array_keys( (array) get_option( Importer::OPTION, array() ) );
		$out    = array();
		$bad    = false;

		foreach ( $kits as $kit ) {
			$row = isset( $posted[ $kit ] ) && is_array( $posted[ $kit ] ) ? $posted[ $kit ] : array();

			if ( '1' !== ( isset( $row['on'] ) ? (string) $row['on'] : '0' ) ) {
				continue;
			}

			$slug = self::clean_slug( isset( $row['slug'] ) ? (string) $row['slug'] : '', (string) $kit );

			if ( '' === $slug || isset( $out[ $slug ] ) || ( get_page_by_path( $slug ) instanceof \WP_Post ) ) {
				$bad = true;
				continue;
			}

			$out[ $slug ] = (string) $kit;
		}

		$before = Scopes::all();
		Scopes::save( $out );
		Scopes::sync( $before, $out ); // wee-patch-984
		wp_safe_redirect( add_query_arg( 'wee_notice', $bad ? 'slug' : 'saved', admin_url( 'admin.php?page=' . self::PAGE ) ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$kits    = (array) get_option( Importer::OPTION, array() );
		$scopes  = array_flip( Scopes::all() );
		$default = (string) get_option( Importer::LIVE, '' );
		$packs   = Importer::packs();
		$note    = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap wee-col">';

		if ( 'saved' === $note ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Demos saved.', 'wee-builder-pro' ) . '</p></div>';
		} elseif ( 'slug' === $note ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Some demos were not saved: a slug was empty, reserved, repeated or the same as a page.', 'wee-builder-pro' ) . '</p></div>';
		}

		echo '<section class="wee-col__box"><h1>' . esc_html__( 'Demos', 'wee-builder-pro' ) . '</h1><p>' . esc_html__( 'Run several imported templates side by side. A demo is shown under its own address, with its own header, footer, pages and colours. The default kit stays on the main address. Posts and products are shared.', 'wee-builder-pro' ) . '</p></section>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_demos_save' );
		echo '<input type="hidden" name="action" value="wee_demos_save"><table class="wp-list-table widefat fixed striped wee-col__list"><thead><tr><th>' . esc_html__( 'Template', 'wee-builder-pro' ) . '</th><th class="wee-col__type">' . esc_html__( 'Own demo', 'wee-builder-pro' ) . '</th><th>' . esc_html__( 'Address', 'wee-builder-pro' ) . '</th><th class="wee-col__type">' . esc_html__( 'Preview', 'wee-builder-pro' ) . '</th></tr></thead><tbody>';

		if ( array() === $kits ) {
			echo '<tr class="no-items"><td colspan="4">' . esc_html__( 'Import a template first.', 'wee-builder-pro' ) . '</td></tr>';
		}

		foreach ( array_keys( $kits ) as $kit ) {
			$kit   = (string) $kit;
			$on    = isset( $scopes[ $kit ] );
			$slug  = $on ? (string) $scopes[ $kit ] : $kit;
			$title = isset( $packs[ $kit ]['title'] ) ? (string) $packs[ $kit ]['title'] : $kit;
			$id    = 'wee-demo-on-' . $kit;

			echo '<tr><td><strong>' . esc_html( $title ) . '</strong>' . ( $kit === $default ? ' <span class="wee-col__pill wee-col__pill--good">' . esc_html__( 'Default kit', 'wee-builder-pro' ) . '</span>' : '' ) . '</td>';
			echo '<td><div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-label="' . esc_attr( sprintf( /* translators: %s: kit title */ __( 'Own demo for %s', 'wee-builder-pro' ), $title ) ) . '" aria-checked="' . ( $on ? 'true' : 'false' ) . '" data-for="' . esc_attr( $id ) . '"><span class="wee-switch__thumb"></span></button></div>';
			echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="scope[' . esc_attr( $kit ) . '][on]" value="' . ( $on ? '1' : '0' ) . '"></td>';
			echo '<td>' . esc_html( trailingslashit( home_url( '/' ) ) ) . '<input type="text" name="scope[' . esc_attr( $kit ) . '][slug]" value="' . esc_attr( $slug ) . '" class="small-text" style="width:140px" aria-label="' . esc_attr__( 'Demo slug', 'wee-builder-pro' ) . '"></td>';
			echo '<td>' . ( $on ? '<a href="' . esc_url( trailingslashit( home_url( '/' ) ) . $slug . '/' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'wee-builder-pro' ) . '</a>' : '&mdash;' ) . '</td></tr>';
		}

		echo '</tbody></table><p><button type="submit" class="button button-primary wee-col__btn">' . esc_html__( 'Save demos', 'wee-builder-pro' ) . '</button></p></form></div>';
	}
}
