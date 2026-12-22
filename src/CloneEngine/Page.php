<?php
/**
 * Clone Engine admin page: seven tabs over the settings schema. On/off controls are slide switches;
 * locked rules show as a disabled switch with the reason.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Page {

	public const PAGE = 'wee-clone-engine';

	public static function hooks(): void {
		if ( false !== has_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) ) ) {
			return;
		}

		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_clone_save', array( self::class, 'handle_save' ) );
		add_action( 'admin_post_wee_clone_restore', array( self::class, 'handle_restore' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * @param mixed $pages Shell screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( is_array( $pages ) ) {
			$pages[ self::PAGE ] = array( 'title' => __( 'Clone Engine', 'wee-builder-pro' ), 'capability' => 'manage_options', 'callback' => array( self::class, 'render' ), 'group' => 'secondary', 'order' => 33, 'icon' => 'dashicons-controls-repeat' );
		}

		return $pages;
	}

	public static function assets( mixed $hook ): void {
		if ( ! is_string( $hook ) || ! str_ends_with( $hook, '_page_' . self::PAGE ) ) {
			return;
		}

		wp_enqueue_style( 'wee-builder-pro-collections', plugins_url( 'assets/collections.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		wp_enqueue_style( 'wee-builder-pro-admin', plugins_url( 'assets/admin.css', WEE_BUILDER_PRO_FILE ), array(), WEE_BUILDER_PRO_VERSION );
		wp_register_script( 'wee-clone-engine', '', array(), WEE_BUILDER_PRO_VERSION, true );
		wp_enqueue_script( 'wee-clone-engine' );
		wp_add_inline_script( 'wee-clone-engine', "document.addEventListener('click',function(e){var b=e.target.closest('.wee-switch[data-for]');if(!b||b.disabled){return;}var on=b.getAttribute('aria-checked')!=='true';b.setAttribute('aria-checked',on?'true':'false');var i=document.getElementById(b.getAttribute('data-for'));if(i){i.value=on?'1':'0';}});" );
	}

	private static function url( string $tab, array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::PAGE, 'tab' => $tab ), $args ), admin_url( 'admin.php' ) );
	}

	public static function handle_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_clone_save' );

		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( (string) $_POST['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification -- checked.
		$in  = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- checked; cleaned by Settings::sanitize().
		$mine = array();

		foreach ( Settings::fields() as $key => $def ) {
			if ( $def['tab'] === $tab && array_key_exists( $key, $in ) ) {
				$mine[ $key ] = $in[ $key ];
			}
		}

		Settings::save( Settings::sanitize( $mine, Settings::get() ) );
		wp_safe_redirect( self::url( array_key_exists( $tab, Settings::tabs() ) ? $tab : 'general', array( 'wee_notice' => 'saved' ) ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function handle_restore(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do this.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_clone_restore' );
		Settings::restore();
		wp_safe_redirect( self::url( 'general', array( 'wee_notice' => 'restored' ) ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs = Settings::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( (string) $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = array_key_exists( $tab, $tabs ) ? $tab : 'general';
		$note = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$vals = Settings::get();

		echo '<div class="wrap wee-col">';

		if ( in_array( $note, array( 'saved', 'restored' ), true ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( 'saved' === $note ? __( 'Settings saved.', 'wee-builder-pro' ) : __( 'Previous settings restored.', 'wee-builder-pro' ) ) . '</p></div>';
		}

		echo '<nav class="wee-col__nav" aria-label="' . esc_attr__( 'Clone Engine tabs', 'wee-builder-pro' ) . '"><ul>';
		foreach ( $tabs as $slug => $label ) {
			echo '<li><a href="' . esc_url( self::url( $slug ) ) . '"' . ( $slug === $tab ? ' class="is-active" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>';
		}
		echo '</ul></nav><section class="wee-col__box"><h1>' . esc_html__( 'Clone Engine', 'wee-builder-pro' ) . '</h1><p>' . esc_html( $tabs[ $tab ] ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_clone_save' );
		echo '<input type="hidden" name="action" value="wee_clone_save"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';

		foreach ( Settings::fields() as $key => $def ) {
			if ( $def['tab'] === $tab ) {
				self::field( $key, $def, $vals[ $key ] );
			}
		}

		echo '<p><button type="submit" class="button button-primary wee-col__btn">' . esc_html__( 'Save changes', 'wee-builder-pro' ) . '</button></p></form>';

		if ( Settings::can_restore() ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'wee_clone_restore' );
			echo '<input type="hidden" name="action" value="wee_clone_restore"><button type="submit" class="button">' . esc_html__( 'Restore previous settings', 'wee-builder-pro' ) . '</button></form>';
		}

		echo '</section></div>';
	}

	/**
	 * @param array<string,mixed> $def   Field.
	 * @param mixed               $value Current value.
	 */
	private static function field( string $key, array $def, mixed $value ): void {
		$id     = 'wee-clone-' . $key;
		$name   = 's[' . $key . ']';
		$locked = ! empty( $def['locked'] );

		echo '<div class="wee-col__field" style="margin:14px 0">';

		if ( 'toggle' === $def['type'] ) {
			echo '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-label="' . esc_attr( (string) $def['label'] ) . '" aria-checked="' . ( $value ? 'true' : 'false' ) . '" data-for="' . esc_attr( $id ) . '"' . ( $locked ? ' disabled' : '' ) . '><span class="wee-switch__thumb"></span></button><span>' . esc_html( (string) $def['label'] ) . '</span></div>';
			echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . ( $value ? '1' : '0' ) . '"' . ( $locked ? ' disabled' : '' ) . '>';
		} else {
			echo '<label for="' . esc_attr( $id ) . '"><strong>' . esc_html( (string) $def['label'] ) . '</strong></label><br>';

			if ( 'select' === $def['type'] ) {
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( (array) $def['options'] as $opt ) {
					echo '<option value="' . esc_attr( (string) $opt ) . '"' . selected( $value, $opt, false ) . '>' . esc_html( ucfirst( (string) $opt ) ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'number' === $def['type'] ) {
				echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . esc_attr( (string) $def['min'] ) . '" max="' . esc_attr( (string) $def['max'] ) . '" class="small-text">';
			} elseif ( 'masks' === $key ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="4" class="large-text">' . esc_textarea( (string) $value ) . '</textarea>';
			} else {
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" class="regular-text">';
			}
		}

		if ( ! empty( $def['help'] ) ) {
			echo '<p class="description">' . esc_html( (string) $def['help'] ) . '</p>';
		}

		if ( $locked ) {
			echo '<p class="description">' . esc_html__( 'Locked: ', 'wee-builder-pro' ) . esc_html( (string) $def['reason'] ) . '</p>';
		}

		echo '</div>';
	}
}
