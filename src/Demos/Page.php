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
		add_action( 'admin_post_wee_demo_live', array( self::class, 'handle_live' ) ); // wee-patch-926
		add_action( 'admin_post_wee_demo_import_page', array( self::class, 'handle_import_page' ) );
		add_action( 'admin_post_wee_kit_export', array( self::class, 'handle_kit_export' ) ); // kit-exchange-077
		add_action( 'admin_post_wee_kit_import', array( self::class, 'handle_kit_import' ) );
		add_action( 'admin_post_wee_kit_delete', array( self::class, 'handle_kit_delete' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function menu(): void {
		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			return;
		}

		add_theme_page( __( 'Templates', 'wee-builder-pro' ), __( 'Templates', 'wee-builder-pro' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Register the screen with the WeellooW menu (primary tab "Templates").
	 *
	 * @param mixed $pages Registered screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::SLUG ] = array(
			'title'         => __( 'Templates', 'wee-builder-pro' ),
			'menu_title'    => __( 'Templates', 'wee-builder-pro' ),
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

	public static function assets(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		$ver = static fn( string $rel ): string => (string) ( @filemtime( WEE_BUILDER_PRO_PATH . $rel ) ?: WEE_BUILDER_PRO_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style( 'wee-demo-templates', plugins_url( 'assets/demo-templates.css', WEE_BUILDER_PRO_FILE ), array( 'dashicons' ), $ver( 'assets/demo-templates.css' ) );
		wp_enqueue_script( 'wee-demo-templates', plugins_url( 'assets/demo-templates.js', WEE_BUILDER_PRO_FILE ), array(), $ver( 'assets/demo-templates.js' ), true );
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
		$keep   = isset( $_POST['keep_live'] ) && '1' === $_POST['keep_live']; // wee-patch-926
		$result = Importer::import( $slug, $front && ! $keep, $tokens );

		if ( ! is_wp_error( $result ) ) {
			if ( $keep ) {
				Importer::park( $slug ); // the kit in use stays in use.
			} else {
				Importer::switch_to( $slug, false ); // the new kit takes over, the others are parked, not half hidden.
			}
		}

		self::back( is_wp_error( $result ) ? 'error' : 'imported' );
	}

	/**
	 * admin-post: make an imported kit the live one (wee-patch-926).
	 */
	public static function handle_live(): void {
		self::authorize( 'wee_demo_live' );

		$slug   = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( (string) $_POST['pack'] ) ) : '';
		$result = Importer::switch_to( $slug );

		self::back( is_wp_error( $result ) ? 'error' : 'live' );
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

		// wee-patch-1205: one step, the site then looks like the export.
		$done = is_wp_error( $result ) ? $result : Importer::import( $result, true, true );

		self::back( is_wp_error( $done ) ? 'error' : 'imported' );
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

	/**
	 * The thumbnail image URL: the pack's own 'thumbnail', else screenshot.jpg|png|webp next to the kit.
	 *
	 * @param array<string,mixed> $pack Pack.
	 */
	private static function thumb_url( string $slug, array $pack ): string {
		if ( ! empty( $pack['thumbnail'] ) && is_string( $pack['thumbnail'] ) ) {
			return esc_url_raw( $pack['thumbnail'] );
		}

		$slug = sanitize_key( $slug );

		foreach ( array( 'webp', 'jpg', 'png' ) as $ext ) {
			$rel = 'assets/kits/' . $slug . '/screenshot.' . $ext;

			if ( '' !== $slug && is_file( WEE_BUILDER_PRO_PATH . $rel ) ) {
				return plugins_url( $rel, WEE_BUILDER_PRO_FILE );
			}
		}

		return '';
	}

	/**
	 * The card thumbnail: the screenshot, or a small page drawn from the kit colours and fonts.
	 *
	 * @param array<string,mixed> $pack Pack.
	 */
	private static function thumb_html( string $slug, array $pack ): string {
		$url = self::thumb_url( $slug, $pack );

		if ( '' !== $url ) {
			return '<div class="wee-tpl-shot"><img src="' . esc_url( $url ) . '" alt="" loading="lazy" decoding="async"></div>';
		}

		if ( array() !== Preview::parts( $pack ) ) { // wee-patch-1208: no picture file (a kit of your own): the real page, scaled down.
			return '<div class="wee-tpl-shot"><iframe class="wee-tpl-frame" src="' . esc_url( Preview::url( $slug ) ) . '" loading="lazy" tabindex="-1" aria-hidden="true" title="" sandbox="allow-same-origin allow-scripts"></iframe></div>';
		}

		$vars = array( 'bg' => '#ffffff', 'surface' => '#f5f6f8', 'text' => '#1d2327', 'muted' => '#646970', 'line' => '#e2e4e7', 'primary' => '#198fd9', 'secondary' => '#0b5c8e', 'accent' => '#f0b429' );

		foreach ( (array) ( $pack['tokens']['colors'] ?? array() ) as $color ) {
			if ( is_array( $color ) && isset( $color['slug'], $color['value'] ) && isset( $vars[ $color['slug'] ] ) && is_string( $color['value'] ) && 1 === preg_match( '/\A[#a-zA-Z0-9(),.%\s-]{3,40}\z/', $color['value'] ) ) {
				$vars[ $color['slug'] ] = $color['value'];
			}
		}

		$fonts = array( 'heading' => 'system-ui, sans-serif', 'body' => 'system-ui, sans-serif' );

		foreach ( (array) ( $pack['tokens']['fonts'] ?? array() ) as $font ) {
			if ( is_array( $font ) && isset( $font['slug'], $font['stack'] ) && isset( $fonts[ $font['slug'] ] ) && is_string( $font['stack'] ) && 1 === preg_match( '/\A[\w\s\'",.-]{1,160}\z/', $font['stack'] ) ) {
				$fonts[ $font['slug'] ] = $font['stack'];
			}
		}

		$style = '';

		foreach ( $vars as $key => $value ) {
			$style .= '--m-' . $key . ':' . $value . ';';
		}

		$style .= '--m-heading:' . $fonts['heading'] . ';--m-body:' . $fonts['body'] . ';';

		return '<div class="wee-tpl-shot"><div class="wee-tpl-mock" style="' . esc_attr( $style ) . '" aria-hidden="true">'
			. '<div class="wee-tpl-mock__nav"><span class="wee-tpl-mock__logo"></span><span class="wee-tpl-mock__links"><i></i><i></i><i></i><i></i></span></div>'
			. '<div class="wee-tpl-mock__hero"><span class="wee-tpl-mock__blob"></span><p class="wee-tpl-mock__title">' . esc_html( (string) ( $pack['title'] ?? $slug ) ) . '</p>'
			. '<span class="wee-tpl-mock__line" style="width:58%"></span><span class="wee-tpl-mock__line" style="width:44%"></span>'
			. '<span class="wee-tpl-mock__btns"><i></i><i></i></span></div>'
			. '<div class="wee-tpl-mock__cards"><i></i><i></i><i></i></div>'
			. '</div></div>';
	}

	/**
	 * The filter group of a pack: the part of its category before " · ".
	 *
	 * @param array<string,mixed> $pack Pack.
	 * @return array{0:string,1:string} Tag slug and label; empty when the pack has no category.
	 */
	private static function group( array $pack ): array {
		$cat = isset( $pack['category'] ) && is_string( $pack['category'] ) ? trim( $pack['category'] ) : '';

		if ( '' === $cat ) {
			return array( '', '' );
		}

		$label = trim( (string) preg_split( '/\s+·\s+/u', $cat )[0] );

		return array( sanitize_title( $label ), $label );
	}

	/**
	 * Link to the imported front page (or first page) of a pack, if it was imported.
	 *
	 * @param array<string,mixed>|null $rec Import record.
	 */
	private static function preview_url( ?array $rec ): string {
		if ( null === $rec ) {
			return '';
		}

		$id = ! empty( $rec['front'] ) ? (int) $rec['front'] : (int) ( $rec['pages'][0] ?? 0 );

		return $id > 0 && get_post( $id ) ? (string) get_permalink( $id ) : '';
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		$notice = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$texts  = array( 'imported' => __( 'Template imported.', 'wee-builder-pro' ), 'removed' => __( 'Template removed.', 'wee-builder-pro' ), 'live' => __( 'Default kit changed. Its header, footer, templates and homepage are in use on the main address; kits that run as their own demo stay published and the other kits are parked, not deleted.', 'wee-builder-pro' ), 'page' => __( 'Page imported as a draft. Find it under Pages.', 'wee-builder-pro' ), 'kit_added' => __( 'Kit added. It is listed below.', 'wee-builder-pro' ), 'kit_deleted' => __( 'Kit file deleted.', 'wee-builder-pro' ) );
		// Only websites are listed: a clone draft is not one until it is imported. wee-patch-1243.
		$packs  = array_filter( Importer::packs(), static fn( $pack, $slug ): bool => 'recon' !== self::group( (array) $pack )[0] || null !== Importer::record( (string) $slug ), ARRAY_FILTER_USE_BOTH );
		$post   = esc_url( admin_url( 'admin-post.php' ) );
		$groups = array();
		$done_n = 0;

		foreach ( $packs as $slug => $pack ) {
			list( $tag, $label ) = self::group( (array) $pack );

			if ( '' !== $tag ) {
				$groups[ $tag ] = array( $label, ( $groups[ $tag ][1] ?? 0 ) + 1 );
			}

			$done_n += null !== Importer::record( (string) $slug ) ? 1 : 0;
		}

		uasort( $groups, static fn( $a, $b ) => $b[1] <=> $a[1] ?: strcasecmp( $a[0], $b[0] ) );

		echo '<div class="wrap wee-tpl"><h1 class="screen-reader-text">' . esc_html__( 'Templates', 'wee-builder-pro' ) . '</h1>';
		echo '<section class="wee-tpl-card wee-tpl-intro"><h2>' . esc_html__( 'Import A Template', 'wee-builder-pro' ) . '</h2>';
		echo '<p>' . esc_html__( 'Import any of the templates below. Once done, your site will have the same look and feel as the template. Your own content is never changed, and an import can be removed again.', 'wee-builder-pro' ) . '</p>';
		echo '<div class="wee-tpl-note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><p>';

		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			/* translators: %s: System Status link. */
			printf( esc_html__( 'Template imports can vary in time. Please check the %s page to ensure your server meets all requirements for a successful import. Settings that need attention will be listed in red.', 'wee-builder-pro' ), '<a href="' . esc_url( admin_url( 'admin.php?page=weelloow-status' ) ) . '">' . esc_html__( 'System Status', 'wee-builder-pro' ) . '</a>' );
		} else {
			esc_html_e( 'Template imports can vary in time. Pages are imported as Wee-Builder pages; header and footer templates are added to the Theme Builder.', 'wee-builder-pro' );
		}

		echo '</p></div></section>';

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		} elseif ( 'error' === $notice ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'That did not work. Please try again.', 'wee-builder-pro' ) . '</p></div>';
		}

		// Filters.
		echo '<div class="wee-tpl-wrap"><section class="wee-tpl-card wee-tpl-side"><h2>' . esc_html__( 'Filter Templates', 'wee-builder-pro' ) . '</h2>';
		echo '<input type="search" class="wee-tpl-search" placeholder="' . esc_attr__( 'Search templates', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Search templates', 'wee-builder-pro' ) . '"><ul>';
		echo '<li><button type="button" class="wee-tpl-filter is-current" data-tag="all" aria-pressed="true"><span>' . esc_html__( 'All Templates', 'wee-builder-pro' ) . '</span><span class="count">(' . count( $packs ) . ')</span></button></li>';
		echo '<li><button type="button" class="wee-tpl-filter" data-tag="imported" aria-pressed="false"><span>' . esc_html__( 'Imported', 'wee-builder-pro' ) . '</span><span class="count">(' . (int) $done_n . ')</span></button></li>';

		foreach ( $groups as $tag => $group ) {
			echo '<li><button type="button" class="wee-tpl-filter" data-tag="' . esc_attr( $tag ) . '" aria-pressed="false"><span>' . esc_html( $group[0] ) . '</span><span class="count">(' . (int) $group[1] . ')</span></button></li>';
		}

		echo '</ul></section><section class="wee-tpl-main"><div class="wee-tpl-grid">';

		$modals = '';

		foreach ( $packs as $slug => $pack ) {
			$slug  = (string) $slug;
			$pack  = (array) $pack;
			$rec   = Importer::record( $slug );
			$done  = null !== $rec;
			$title = (string) ( $pack['title'] ?? $slug );
			$modal = 'wee-tpl-modal-' . sanitize_html_class( $slug );
			$prev  = self::preview_url( $rec );
			$thumb = self::thumb_html( $slug, $pack );

			list( $tag ) = self::group( $pack );

			echo '<div class="wee-tpl-item" data-tags="' . esc_attr( $tag ) . '" data-title="' . esc_attr( strtolower( $title . ' ' . ( $pack['category'] ?? '' ) ) ) . '" data-imported="' . ( $done ? '1' : '0' ) . '"><div class="wee-tpl-theme"><div class="wee-tpl-box">';
			echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in thumb_html.
			echo ( $done ? '<span class="wee-tpl-badge">' . ( Importer::live() === $slug ? esc_html__( 'Default', 'wee-builder-pro' ) : esc_html__( 'Imported', 'wee-builder-pro' ) ) . '</span>' : '' ) . '<h3 class="wee-tpl-name">' . esc_html( $title ) . '</h3>';
			echo '<div class="wee-tpl-actions"><button type="button" class="wee-tpl-btn wee-tpl-btn--primary" data-wee-tpl-open="' . esc_attr( $modal ) . '" aria-haspopup="dialog">' . ( $done ? esc_html__( 'Manage', 'wee-builder-pro' ) : esc_html__( 'Import', 'wee-builder-pro' ) ) . '</button>';
			echo '' !== $prev ? '<a class="wee-tpl-btn wee-tpl-btn--primary" href="' . esc_url( $prev ) . '" target="_blank" rel="noopener">' . esc_html__( 'Preview', 'wee-builder-pro' ) . '</a>' : '<button type="button" class="wee-tpl-btn wee-tpl-btn--primary" data-wee-tpl-open="' . esc_attr( $modal ) . '" aria-haspopup="dialog">' . esc_html__( 'Preview', 'wee-builder-pro' ) . '</button>'; // wee-patch-973
			echo '</div></div></div></div>';

			// The dialog (wee-patch-973-modal): Avada "Prebuilt Websites" import dialog, single column.
			ob_start();
			$is_live = Importer::live() === $slug;
			$req     = array(
				__( 'Wee Core', 'wee-builder-pro' )        => defined( 'WEE_CORE_PATH' ),
				__( 'Wee Builder', 'wee-builder-pro' )     => class_exists( '\\WeeBuilder\\Admin\\Shell' ),
				__( 'Wee Builder Pro', 'wee-builder-pro' ) => true,
			);

			echo '<div class="wee-tpl-modal" id="' . esc_attr( $modal ) . '" role="dialog" aria-modal="true" aria-labelledby="' . esc_attr( $modal ) . '-title" hidden><div class="wee-tpl-modal__inner">';
			echo '<button type="button" class="wee-tpl-modal__close" aria-label="' . esc_attr__( 'Close', 'wee-builder-pro' ) . '"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>';
			echo '<div class="wee-tpl-modal__thumb">' . $thumb . ( '' !== $prev ? '<a class="wee-tpl-modal__live" href="' . esc_url( $prev ) . '" target="_blank" rel="noopener">' . esc_html__( 'Live Preview', 'wee-builder-pro' ) . '</a>' : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in thumb_html.
			echo '<div class="wee-tpl-modal__body"><h2 class="screen-reader-text" id="' . esc_attr( $modal ) . '-title">' . esc_html( $title ) . '</h2>';
			echo '<h3 class="wee-tpl-modal__h">' . esc_html__( 'Required Plugins To Import Content', 'wee-builder-pro' ) . '</h3>';

			foreach ( $req as $req_name => $req_active ) {
				echo '<div class="wee-tpl-req"><span class="wee-tpl-req__name">' . esc_html( (string) $req_name ) . '</span><span class="wee-tpl-req__line"></span><span class="wee-tpl-req__status' . ( $req_active ? ' is-active' : '' ) . '">' . ( $req_active ? esc_html__( 'Active', 'wee-builder-pro' ) : esc_html__( 'Not active', 'wee-builder-pro' ) ) . '</span></div>';
			}

			$pages = array_filter( (array) ( $pack['pages'] ?? array() ), 'is_array' );

			if ( array() !== $pages ) {
				echo '<h3 class="wee-tpl-modal__h" style="margin-top:28px">' . esc_html__( 'Pages', 'wee-builder-pro' ) . '</h3><ul class="wee-tpl-pages">';

				foreach ( $pages as $page ) {
					if ( empty( $page['key'] ) ) {
						continue;
					}

					echo '<li><span>' . esc_html( (string) ( $page['title'] ?? $page['key'] ) ) . '</span><form method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					wp_nonce_field( 'wee_demo_import_page' );
					echo '<input type="hidden" name="action" value="wee_demo_import_page"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"><input type="hidden" name="key" value="' . esc_attr( (string) $page['key'] ) . '"><button class="button button-small">' . esc_html__( 'Import page', 'wee-builder-pro' ) . '</button></form></li>';
				}

				echo '</ul>';
			}

			echo '<form class="wee-tpl-modal__form" method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo '<div class="wee-tpl-cols"><div class="wee-tpl-col wee-tpl-col--import"><h4 class="wee-tpl-col__h">' . esc_html__( 'Import Content', 'wee-builder-pro' ) . '</h4>';

			if ( $done ) {
				echo '<div class="wee-switch-row"><button type="button" class="wee-switch" role="switch" aria-checked="' . ( $is_live ? 'true' : 'false' ) . '"' . ( $is_live ? ' aria-disabled="true" disabled' : '' ) . ' aria-label="' . esc_attr__( 'Default kit', 'wee-builder-pro' ) . '" data-wee-live-form="live-' . esc_attr( $slug ) . '"><span class="wee-switch__thumb"></span></button> <span>' . ( $is_live ? esc_html__( 'Default kit', 'wee-builder-pro' ) : esc_html__( 'Make this the default kit', 'wee-builder-pro' ) ) . '</span></div>';
				echo '</div><div class="wee-tpl-col wee-tpl-col--remove"><h4 class="wee-tpl-col__h">' . esc_html__( 'Remove Content', 'wee-builder-pro' ) . '</h4><p>' . esc_html__( 'Removes the pages and templates this kit added. Your own content is never changed.', 'wee-builder-pro' ) . '</p></div></div>';
				wp_nonce_field( 'wee_demo_remove' );
				echo '<input type="hidden" name="action" value="wee_demo_remove"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '">';
				echo '<div class="wee-tpl-bar"><button class="wee-tpl-bar__btn">' . esc_html__( 'Remove', 'wee-builder-pro' ) . '</button><button type="button" class="wee-tpl-bar__btn wee-tpl-bar__btn--ghost wee-tpl-modal__done">' . esc_html__( 'Done', 'wee-builder-pro' ) . '</button></div>';
			} else {
				echo self::switch_html( $slug, 'front', __( 'Homepage', 'wee-builder-pro' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switch_html.

				if ( ! empty( $pack['tokens'] ) ) {
					echo self::switch_html( $slug, 'tokens', __( 'Colours and fonts', 'wee-builder-pro' ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switch_html.
				}

				if ( array() !== array_diff( array_keys( (array) get_option( Importer::OPTION, array() ) ), array( $slug ) ) ) { // wee-patch-926: another kit is in use.
					echo self::switch_html( $slug, 'keep_live', __( 'Keep current kit live', 'wee-builder-pro' ), false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* in switch_html.
				}

				echo '</div></div>';
				wp_nonce_field( 'wee_demo_import' );
				echo '<input type="hidden" name="action" value="wee_demo_import"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '">';
				echo '<div class="wee-tpl-bar"><button class="wee-tpl-bar__btn">' . esc_html__( 'Import', 'wee-builder-pro' ) . '</button><button type="button" class="wee-tpl-bar__btn wee-tpl-bar__btn--ghost wee-tpl-modal__done">' . esc_html__( 'Done', 'wee-builder-pro' ) . '</button></div>';
			}

			echo '</form>';

			if ( $done && ! $is_live ) {
				echo '<form id="live-' . esc_attr( $slug ) . '" method="post" action="' . $post . '" hidden>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				wp_nonce_field( 'wee_demo_live' );
				echo '<input type="hidden" name="action" value="wee_demo_live"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"></form>';
			}

			if ( ! empty( $pack['custom'] ) && ! $done ) {
				echo '<form class="wee-tpl-modal__delete" method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				wp_nonce_field( 'wee_kit_delete' );
				echo '<input type="hidden" name="action" value="wee_kit_delete"><input type="hidden" name="pack" value="' . esc_attr( $slug ) . '"><button class="button-link button-link-delete">' . esc_html__( 'Delete this kit file', 'wee-builder-pro' ) . '</button></form>';
			}

			echo '</div></div></div>';
			$modals .= (string) ob_get_clean();
		}

		echo '</div><p class="wee-tpl-card wee-tpl-empty" hidden>' . esc_html__( 'No templates match your search.', 'wee-builder-pro' ) . '</p></section></div>';

		// Share a design.
		echo '<div class="wee-tpl-share"><h2>' . esc_html__( 'Share a design', 'wee-builder-pro' ) . '</h2><div class="wee-tpl-share__grid">';
		echo '<section class="wee-tpl-card"><h3>' . esc_html__( 'Export this site as a kit', 'wee-builder-pro' ) . '</h3><p>' . esc_html__( 'Downloads your Wee-Builder pages, header and footer with their display rules, menus, pictures, theme options, colours and fonts as one JSON file.', 'wee-builder-pro' ) . '</p><form method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		wp_nonce_field( 'wee_kit_export' );
		echo '<input type="hidden" name="action" value="wee_kit_export"><p><label>' . esc_html__( 'Kit name', 'wee-builder-pro' ) . '<br><input type="text" class="regular-text" name="kit_title" value="' . esc_attr( (string) get_bloginfo( 'name' ) ) . '"></label></p><button class="button button-primary">' . esc_html__( 'Download kit file', 'wee-builder-pro' ) . '</button></form></section>';
		echo '<section class="wee-tpl-card"><h3>' . esc_html__( 'Import a kit file', 'wee-builder-pro' ) . '</h3><p>' . esc_html__( 'Imports a kit file in one step: pages, header and footer, menus, pictures, theme options and homepage. You can remove it from the list above.', 'wee-builder-pro' ) . '</p><form method="post" enctype="multipart/form-data" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		wp_nonce_field( 'wee_kit_import' );
		echo '<input type="hidden" name="action" value="wee_kit_import"><p><input type="file" name="kit" accept=".json,application/json" required></p><button class="button button-primary">' . esc_html__( 'Import', 'wee-builder-pro' ) . '</button></form></section></div></div>';

		echo $modals; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* above.
		echo '</div>';
	}
}
