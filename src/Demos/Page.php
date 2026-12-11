<?php
/**
 * Appearance > Demo Import: pick a demo, import it, remove it again.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Page {

	public const SLUG = 'wee-demo-import';

	private static bool $hooked = false;

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_post_wee_demo_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_post_wee_demo_remove', array( self::class, 'handle_remove' ) );
		add_action( 'admin_post_wee_demo_import_page', array( self::class, 'handle_import_page' ) );
		add_action( 'admin_post_wee_kit_export', array( self::class, 'handle_kit_export' ) ); // kit-exchange-077
		add_action( 'admin_post_wee_kit_import', array( self::class, 'handle_kit_import' ) );
		add_action( 'admin_post_wee_kit_delete', array( self::class, 'handle_kit_delete' ) );
		add_action( 'admin_head', array( self::class, 'css' ) );
	}

	public static function menu(): void {
		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			return;
		}

		add_theme_page( __( 'Demo Import', 'wee-builder-pro' ), __( 'Demo Import', 'wee-builder-pro' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Register the screen with the WeellooW menu (primary tab "Websites").
	 *
	 * @param mixed $pages Registered screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::SLUG ] = array(
			'title'         => __( 'Websites (Demo Import)', 'wee-builder-pro' ),
			'menu_title'    => __( 'Websites', 'wee-builder-pro' ),
			'capability'    => 'manage_options',
			'callback'      => array( self::class, 'render' ),
			'group'         => 'primary',
			'order'         => 20,
			'icon'          => 'dashicons-admin-site-alt3',
			'legacy_parent' => 'themes.php',
		);

		return $pages;
	}

	public static function url(): string {
		return (string) apply_filters( 'wee_builder_admin_page_url', admin_url( 'themes.php?page=' . self::SLUG ), self::SLUG );
	}

	public static function css(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		echo '<style>.wee-demos{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px;max-width:900px}.wee-demo{background:#fff;border:1px solid #c3c4c7;border-radius:4px;padding:16px}.wee-demo h2{margin-top:0}.wee-demo .wee-switch-row{display:flex;align-items:center;gap:8px;margin:12px 0}.wee-demo .wee-switch{position:relative;width:40px;height:22px;border:0;border-radius:11px;background:#8c8f94;cursor:pointer;padding:0}.wee-demo .wee-switch[aria-checked=true]{background:#2271b1}.wee-demo .wee-switch__thumb{position:absolute;top:2px;left:2px;width:18px;height:18px;border-radius:50%;background:#fff;transition:transform .15s}.wee-demo .wee-switch[aria-checked=true] .wee-switch__thumb{transform:translateX(18px)}.wee-demo__sw{display:flex;height:34px;border-radius:6px;overflow:hidden;margin:-4px -4px 12px}.wee-demo__sw i{flex:1}.wee-demo__cat{display:inline-block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#2271b1;background:#f0f6fc;border-radius:999px;padding:2px 10px}.wee-demo__pages{margin:8px 0 12px;padding:0;list-style:none}.wee-demo__pages li{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:5px 0;border-bottom:1px solid #f0f0f1}.wee-demo__pages form{margin:0}.wee-demos{grid-template-columns:repeat(auto-fill,minmax(300px,1fr));max-width:1100px}</style>';
	}

	private static function authorize( string $action ): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to import demos.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( $action );
	}

	private static function back( string $notice ): void {
		wp_safe_redirect( add_query_arg( 'wee_notice', $notice, self::url() ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function handle_import(): void {
		self::authorize( 'wee_demo_import' );

		$slug   = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( (string) $_POST['pack'] ) ) : '';
		$front  = isset( $_POST['front'] ) && '1' === $_POST['front'];
		$tokens = isset( $_POST['tokens'] ) && '1' === $_POST['tokens'];
		$result = Importer::import( $slug, $front, $tokens );

		self::back( is_wp_error( $result ) ? 'error' : 'imported' );
	}

	public static function handle_import_page(): void {
		self::authorize( 'wee_demo_import_page' );

		$slug   = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( (string) $_POST['pack'] ) ) : '';
		$key    = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( (string) $_POST['key'] ) ) : '';
		$result = Importer::import_page( $slug, $key );

		self::back( is_wp_error( $result ) ? 'error' : 'page' );
	}

	public static function handle_remove(): void {
		self::authorize( 'wee_demo_remove' );

		$slug = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( (string) $_POST['pack'] ) ) : '';

		self::back( Importer::remove( $slug ) ? 'removed' : 'error' );
	}

	public static function handle_kit_export(): void {
		self::authorize( 'wee_kit_export' );

		$title = isset( $_POST['kit_title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['kit_title'] ) ) : '';
		$kit   = Exchange::export( $title );
		$json  = wp_json_encode( $kit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

		if ( ! is_string( $json ) ) {
			self::back( 'error' );

			return;
		}

		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $kit['slug'] ) . '-kit.json"' );
		}

		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download.

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	public static function handle_kit_import(): void {
		self::authorize( 'wee_kit_import' );

		$file = isset( $_FILES['kit'] ) && is_array( $_FILES['kit'] ) ? $_FILES['kit'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$tmp  = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';

		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || ( isset( $file['size'] ) && (int) $file['size'] > Exchange::MAX_BYTES ) ) {
			self::back( 'error' );

			return;
		}

		$result = Exchange::import( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		self::back( is_wp_error( $result ) ? 'error' : 'kit_added' );
	}

	public static function handle_kit_delete(): void {
		self::authorize( 'wee_kit_delete' );

		$slug = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( (string) $_POST['pack'] ) ) : '';

		self::back( Exchange::delete( $slug ) ? 'kit_deleted' : 'error' );
	}

	/**
	 * A slide toggle row with a hidden 1/0 input named $name.
	 */
	private static function switch_html( string $slug, string $name, string $label, bool $on ): string {
		$id = 'wee-' . $name . '-' . $slug;

		return '<input type="hidden" name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" value="' . ( $on ? '1' : '0' ) . '">'
			. '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-checked="' . ( $on ? 'true' : 'false' ) . '" aria-label="' . esc_attr( $label ) . '" onclick="var t=this,i=document.getElementById(\'' . esc_js( $id ) . '\'),o=t.getAttribute(\'aria-checked\')!==\'true\';t.setAttribute(\'aria-checked\',o?\'true\':\'false\');i.value=o?\'1\':\'0\'"><span class="wee-switch__thumb"></span></button> <span>' . esc_html( $label ) . '</span></div>';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		$notice = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts  = array( 'imported' => __( 'Demo imported.', 'wee-builder-pro' ), 'removed' => __( 'Demo removed.', 'wee-builder-pro' ), 'page' => __( 'Page imported as a draft. Find it under Pages.', 'wee-builder-pro' ), 'kit_added' => __( 'Kit added. It is listed above.', 'wee-builder-pro' ), 'kit_deleted' => __( 'Kit file deleted.', 'wee-builder-pro' ) );

		echo '<div class="wrap"><h1>' . esc_html__( 'Demo Import', 'wee-builder-pro' ) . '</h1>';
		echo '<p>' . esc_html__( 'Import a ready-made site built with Wee-Builder. Your own content is never changed; an import can be removed again.', 'wee-builder-pro' ) . '</p>';

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That did not work. Please try again.', 'wee-builder-pro' ) . '</p></div>';
		}

		echo '<div class="wee-demos">';

		foreach ( Importer::packs() as $slug => $pack ) {
			$done = null !== Importer::record( $slug );
			$cols = '';

			foreach ( array_slice( (array) ( $pack['tokens']['colors'] ?? array() ), 0, 6 ) as $color ) {
				if ( is_array( $color ) && isset( $color['value'] ) && is_string( $color['value'] ) && 1 === preg_match( '/\A[#a-zA-Z0-9(),.%\s-]{3,40}\z/', $color['value'] ) ) {
					$cols .= '<i style="background:' . esc_attr( $color['value'] ) . '"></i>';
				}
			}

			echo '<div class="wee-demo">' . ( '' !== $cols ? '<div class="wee-demo__sw" aria-hidden="true">' . $cols . '</div>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo ( ! empty( $pack['category'] ) ? '<span class="wee-demo__cat">' . esc_html( (string) $pack['category'] ) . '</span>' : '' ) . '<h2>' . esc_html( (string) $pack['title'] ) . '</h2><p>' . esc_html( (string) ( $pack['description'] ?? '' ) ) . '</p>';

			$pages = array_filter( (array) ( $pack['pages'] ?? array() ), 'is_array' );

			if ( array() !== $pages ) {
				echo '<ul class="wee-demo__pages">';

				foreach ( $pages as $page ) {
					if ( empty( $page['key'] ) ) {
						continue;
					}

					echo '<li><span>' . esc_html( (string) ( $page['title'] ?? $page['key'] ) ) . '</span><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
					wp_nonce_field( 'wee_demo_import_page' );
					echo '<input type="hidden" name="action" value="wee_demo_import_page"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"><input type="hidden" name="key" value="' . esc_attr( (string) $page['key'] ) . '"><button class="button button-small">' . esc_html__( 'Import page', 'wee-builder-pro' ) . '</button></form></li>';
				}

				echo '</ul>';
			}

			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';

			if ( $done ) {
				wp_nonce_field( 'wee_demo_remove' );
				echo '<input type="hidden" name="action" value="wee_demo_remove"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"><button class="button">' . esc_html__( 'Remove this demo', 'wee-builder-pro' ) . '</button>';
			} else {
				wp_nonce_field( 'wee_demo_import' );
				echo '<input type="hidden" name="action" value="wee_demo_import"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '">';
				echo self::switch_html( $slug, 'front', __( 'Use as homepage', 'wee-builder-pro' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switch_html.

				if ( ! empty( $pack['tokens'] ) ) {
					echo self::switch_html( $slug, 'tokens', __( 'Apply the kit colours and fonts', 'wee-builder-pro' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switch_html.
				}

				echo '<button class="button button-primary">' . esc_html__( 'Import this demo', 'wee-builder-pro' ) . '</button>';
			}

			echo '</form>';

			if ( ! empty( $pack['custom'] ) && ! $done ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:8px">';
				wp_nonce_field( 'wee_kit_delete' );
				echo '<input type="hidden" name="action" value="wee_kit_delete"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"><button class="button-link button-link-delete">' . esc_html__( 'Delete this kit file', 'wee-builder-pro' ) . '</button></form>';
			}

			echo '</div>';
		}

		echo '</div>';
		echo '<h2 style="margin-top:32px">' . esc_html__( 'Share a design', 'wee-builder-pro' ) . '</h2><div class="wee-demos">';
		echo '<div class="wee-demo"><h2>' . esc_html__( 'Export this site as a kit', 'wee-builder-pro' ) . '</h2><p>' . esc_html__( 'Downloads your Wee-Builder pages, header and footer templates and colours and fonts as one JSON file.', 'wee-builder-pro' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_kit_export' );
		echo '<input type="hidden" name="action" value="wee_kit_export"><p><label>' . esc_html__( 'Kit name', 'wee-builder-pro' ) . '<br><input type="text" class="regular-text" name="kit_title" value="' . esc_attr( (string) get_bloginfo( 'name' ) ) . '"></label></p><button class="button button-primary">' . esc_html__( 'Download kit file', 'wee-builder-pro' ) . '</button></form></div>';
		echo '<div class="wee-demo"><h2>' . esc_html__( 'Import a kit file', 'wee-builder-pro' ) . '</h2><p>' . esc_html__( 'Add a kit exported from another site. It appears above like the built-in kits; nothing is changed until you import it.', 'wee-builder-pro' ) . '</p><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'wee_kit_import' );
		echo '<input type="hidden" name="action" value="wee_kit_import"><p><input type="file" name="kit" accept=".json,application/json" required></p><button class="button button-primary">' . esc_html__( 'Add kit', 'wee-builder-pro' ) . '</button></form></div></div>';

		echo '</div>';
	}
}
