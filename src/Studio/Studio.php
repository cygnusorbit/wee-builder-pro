<?php
/**
 * Studio: every part of every kit (headers, footers, sections, pages, post cards)
 * listed by type with a live preview and an "Add to Library" button.
 *
 * - Headers, footers and other theme templates are saved as inactive drafts in Theme Builder.
 * - Sections and pages are saved to the template library of the editor.
 * Nothing is activated or published by saving; the kit's own import still does the whole site.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Studio;

use WeeBuilder\Document;
use WeeBuilder\Render\Renderer;
use WeeBuilder\Templates\Library;
use WeeBuilder\Templates\PostType as LibraryType;
use WeeBuilderPro\Demos\Exchange;
use WeeBuilderPro\Demos\Importer;
use WeeBuilderPro\Demos\Kits;
use WeeBuilderPro\Templates\PostType;

defined( 'ABSPATH' ) || exit;

final class Studio {

	public const SLUG = 'wee-studio';

	/**
	 * Post meta that marks a saved copy with the Studio item it came from.
	 */
	public const META_SRC = '_wee_studio_src';

	private static bool $hooked = false;

	/**
	 * Menus of the kit being previewed (key => definition).
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private static array $preview_menus = array();

	public static function hooks(): void {
		if ( self::$hooked ) {
			return;
		}

		self::$hooked = true;
		add_filter( 'wee_builder_admin_pages', array( self::class, 'shell_pages' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_post_wee_studio_import', array( self::class, 'handle_import' ) );
		add_action( 'admin_post_wee_studio_preview', array( self::class, 'handle_preview' ) );
	}

	public static function menu(): void {
		if ( apply_filters( 'wee_builder_admin_shell_active', false ) ) {
			return;
		}

		add_theme_page( __( 'Studio', 'wee-builder-pro' ), __( 'Studio', 'wee-builder-pro' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Register the screen with the WeellooW menu (right after Templates).
	 *
	 * @param mixed $pages Registered screens.
	 * @return mixed
	 */
	public static function shell_pages( $pages ) {
		if ( ! is_array( $pages ) ) {
			return $pages;
		}

		$pages[ self::SLUG ] = array(
			'title'         => __( 'Studio', 'wee-builder-pro' ),
			'menu_title'    => __( 'Studio', 'wee-builder-pro' ),
			'capability'    => 'manage_options',
			'callback'      => array( self::class, 'render' ),
			'group'         => 'primary',
			'order'         => 21,
			'icon'          => 'dashicons-art',
			'legacy_parent' => 'themes.php',
		);

		return $pages;
	}

	public static function url(): string {
		return (string) apply_filters( 'wee_builder_admin_page_url', admin_url( 'themes.php?page=' . self::SLUG ), self::SLUG );
	}

	/**
	 * Tab labels by item kind.
	 *
	 * @return array<string,string>
	 */
	private static function kind_labels(): array {
		return array(
			'header'    => __( 'Headers', 'wee-builder-pro' ),
			'footer'    => __( 'Footers', 'wee-builder-pro' ),
			'section'   => __( 'Sections', 'wee-builder-pro' ),
			'page'      => __( 'Pages', 'wee-builder-pro' ),
			'loop_item' => __( 'Post cards', 'wee-builder-pro' ),
			'single'    => __( 'Single', 'wee-builder-pro' ),
			'archive'   => __( 'Archive', 'wee-builder-pro' ),
			'search'    => __( 'Search', 'wee-builder-pro' ),
			'error_404' => __( '404', 'wee-builder-pro' ),
			'off_canvas' => __( 'Off Canvas', 'wee-builder-pro' ),
			'form'      => __( 'Forms', 'wee-builder-pro' ),
			'slider'    => __( 'Sliders', 'wee-builder-pro' ),
		);
	}

	/**
	 * Every part of every kit.
	 *
	 * @return array<int,array<string,mixed>> id, kit, kit_title, kind, title, tree, conditions, tokens, menus, pages.
	 */
	public static function items(): array {
		$items = array();

		foreach ( Kits::load() + Exchange::kits() as $slug => $kit ) {
			if ( ! is_array( $kit ) ) {
				continue;
			}

			$base = array(
				'kit'       => (string) $slug,
				'kit_title' => (string) ( $kit['title'] ?? $slug ),
				'tokens'    => is_array( $kit['tokens'] ?? null ) ? $kit['tokens'] : array(),
				'menus'     => is_array( $kit['menus'] ?? null ) ? $kit['menus'] : array(),
				'pages'     => is_array( $kit['pages'] ?? null ) ? $kit['pages'] : array(),
			);

			foreach ( (array) ( $kit['templates'] ?? array() ) as $tpl ) {
				if ( ! is_array( $tpl ) || empty( $tpl['title'] ) || empty( $tpl['type'] ) || ! isset( $tpl['tree'] ) ) {
					continue;
				}

				$items[] = $base + array(
					'id'         => $slug . '|' . $tpl['type'] . '|' . $tpl['title'],
					'kind'       => (string) $tpl['type'],
					'title'      => (string) $tpl['title'],
					'tree'       => $tpl['tree'],
					'conditions' => is_array( $tpl['conditions'] ?? null ) ? $tpl['conditions'] : array(),
				);
			}

			foreach ( array( 'section' => 'sections', 'page' => 'pages' ) as $kind => $list ) {
				foreach ( (array) ( $kit[ $list ] ?? array() ) as $doc ) {
					if ( ! is_array( $doc ) || empty( $doc['key'] ) || ! isset( $doc['tree'] ) ) {
						continue;
					}

					$items[] = $base + array(
						'id'         => $slug . '|' . $kind . '|' . $doc['key'],
						'kind'       => 'section' === $kind && isset( $doc['studio'] ) && in_array( $doc['studio'], array( 'off_canvas', 'form', 'slider' ), true ) ? (string) $doc['studio'] : $kind,
						'title'      => (string) ( $doc['title'] ?? $doc['key'] ),
						'tree'       => $doc['tree'],
						'conditions' => array(),
					);
				}
			}
		}

		return $items;
	}

	/**
	 * One item by id, or null.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function item( string $id ): ?array {
		foreach ( self::items() as $item ) {
			if ( $item['id'] === $id ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * Studio ids that already have a saved copy on this site.
	 *
	 * @return array<string,int> item id => post id.
	 */
	private static function saved(): array {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'      => array( PostType::NAME, LibraryType::NAME ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::META_SRC, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		foreach ( $posts as $post_id ) {
			$src = get_post_meta( (int) $post_id, self::META_SRC, true );

			if ( is_string( $src ) && '' !== $src ) {
				$out[ $src ] = (int) $post_id;
			}
		}

		return $out;
	}

	private static function nonce_url( string $action, array $args ): string {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		$labels = self::kind_labels();
		$items  = self::items();
		$saved  = self::saved();
		$kinds  = array();
		$kits   = array();

		foreach ( $items as $item ) {
			$kinds[ $item['kind'] ] = ( $kinds[ $item['kind'] ] ?? 0 ) + 1;
			$kits[ $item['kit'] ]   = $item['kit_title'];
		}

		$order = array_keys( $labels );
		uksort( $kinds, static fn( $a, $b ) => ( array_search( $a, $order, true ) === false ? 99 : array_search( $a, $order, true ) ) <=> ( array_search( $b, $order, true ) === false ? 99 : array_search( $b, $order, true ) ) );

		$notice = isset( $_GET['wee_notice'] ) ? sanitize_key( wp_unslash( (string) $_GET['wee_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$post   = esc_url( admin_url( 'admin-post.php' ) );

		$icons = array(
			''          => 'screenoptions',
			'header'    => 'table-row-before',
			'footer'    => 'table-row-after',
			'section'   => 'index-card',
			'page'      => 'media-document',
			'loop_item' => 'grid-view',
			'single'    => 'admin-post',
			'archive'   => 'archive',
			'search'    => 'search',
			'error_404' => 'warning',
		);
		$kit_counts = array();

		foreach ( $items as $item ) {
			$kit_counts[ $item['kit'] ] = ( $kit_counts[ $item['kit'] ] ?? 0 ) + 1;
		}

		echo '<div class="wrap wee-studio"><style>' . self::css() . '</style>';
		echo '<h1 class="screen-reader-text">' . esc_html__( 'Studio', 'wee-builder-pro' ) . '</h1>';

		$texts = array(
			'saved'  => __( 'Saved to your Library.', 'wee-builder-pro' ),
			'failed' => __( 'That item could not be saved.', 'wee-builder-pro' ),
			'synced' => __( 'Wee Studio is up to date.', 'wee-builder-pro' ),
		);

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice ' . ( 'failed' === $notice ? 'notice-error' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		}

		echo '<section class="wee-studio__card wee-studio__start"><h2>' . esc_html__( 'Studio', 'wee-builder-pro' ) . '</h2><p>'
			. esc_html__( 'Preview every header, footer, section, page and post card that ships with a template, and save any of them to your local Library.', 'wee-builder-pro' )
			. '</p><div class="wee-studio__notes"><div class="wee-studio__note"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><p>'
			. esc_html__( 'Wee Studio content comes from your templates. You can also sync manually with the button.', 'wee-builder-pro' )
			. '</p></div><div class="wee-studio__note wee-studio__note--action"><a class="wee-studio__btn wee-studio__sync" href="' . esc_url( add_query_arg( array( 'page' => self::SLUG, 'wee_notice' => 'synced' ), admin_url( 'admin.php' ) ) ) . '"><span>'
			. esc_html__( 'Sync Wee Studio', 'wee-builder-pro' ) . '</span></a></div></div></section>';

		// Content tabs in the order of the Avada Studio; only tabs that have items are shown.
		$tab_defs = array(
			array( __( 'Templates', 'wee-builder-pro' ), 'media-document', array( 'page' ) ),
			array( __( 'Headers', 'wee-builder-pro' ), 'table-row-before', array( 'header' ) ),
			array( __( 'Content', 'wee-builder-pro' ), 'index-card', array( 'section' ) ),
			array( __( 'Footers', 'wee-builder-pro' ), 'table-row-after', array( 'footer' ) ),
			array( __( 'Forms', 'wee-builder-pro' ), 'feedback', array( 'form' ) ),
			array( __( 'Post Cards', 'wee-builder-pro' ), 'grid-view', array( 'loop_item' ) ),
			array( __( 'Off Canvas', 'wee-builder-pro' ), 'align-pull-right', array( 'off_canvas' ) ),
			array( __( 'Sliders', 'wee-builder-pro' ), 'images-alt2', array( 'slider' ) ),
			array( __( 'Layouts', 'wee-builder-pro' ), 'layout', array( 'single', 'archive', 'search', 'error_404' ) ),
		);
		$known = array();

		foreach ( $tab_defs as $def ) {
			$known = array_merge( $known, $def[2] );
		}

		$tab_defs[ count( $tab_defs ) - 1 ][2] = array_merge( $tab_defs[ count( $tab_defs ) - 1 ][2], array_values( array_diff( array_keys( $kinds ), $known ) ) );
		$tab_defs = array_values( array_filter( $tab_defs, static fn( array $d ): bool => array() !== array_intersect( $d[2], array_keys( $kinds ) ) ) );
		$first_kinds = array() !== $tab_defs ? $tab_defs[0][2] : array();
		$tab_total   = 0;
		$tab_kits    = array();

		foreach ( $items as $item ) {
			if ( in_array( (string) $item['kind'], $first_kinds, true ) ) {
				++$tab_total;
				$tab_kits[ $item['kit'] ] = ( $tab_kits[ $item['kit'] ] ?? 0 ) + 1;
			}
		}

		echo '<section class="wee-studio__card wee-studio__tabs"><ul role="group" aria-label="' . esc_attr__( 'Content type', 'wee-builder-pro' ) . '">';

		foreach ( $tab_defs as $i => $def ) {
			echo '<li class="' . ( 0 === $i ? 'is-active' : '' ) . '" data-kinds="' . esc_attr( implode( ',', $def[2] ) ) . '" role="button" tabindex="0" aria-pressed="' . ( 0 === $i ? 'true' : 'false' ) . '"><span class="dashicons dashicons-' . esc_attr( $def[1] ) . '" aria-hidden="true"></span><span>' . esc_html( $def[0] ) . '</span></li>';
		}

		echo '</ul></section>';

		if ( array() === $items ) {
			echo '<div class="wee-studio__empty">' . esc_html__( 'No templates are installed yet.', 'wee-builder-pro' ) . '</div></div>';

			return;
		}

		echo '<section class="wee-studio__body"><aside class="wee-studio__card wee-studio__side"><input type="search" id="wee-studio-search" placeholder="' . esc_attr__( 'Search', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Search', 'wee-builder-pro' ) . '">'
			. '<nav aria-label="' . esc_attr__( 'Template', 'wee-builder-pro' ) . '"><a href="#" class="is-active" data-kit="">' . esc_html__( 'All', 'wee-builder-pro' ) . '<span>' . $tab_total . '</span></a>';

		foreach ( $kits as $slug => $title ) {
			echo '<a href="#" data-kit="' . esc_attr( (string) $slug ) . '"' . ( empty( $tab_kits[ $slug ] ) ? ' hidden' : '' ) . '>' . esc_html( (string) $title ) . '<span>' . (int) ( $tab_kits[ $slug ] ?? 0 ) . '</span></a>';
		}

		echo '</nav></aside><main class="wee-studio__main"><div class="wee-studio__grid" id="wee-studio-grid">';

		foreach ( $items as $item ) {
			$id      = (string) $item['id'];
			$is_done = isset( $saved[ $id ] );
			$preview = self::nonce_url( 'wee_studio_preview', array( 'item' => $id ) );
			$sub     = ( $labels[ $item['kind'] ] ?? ucfirst( str_replace( '_', ' ', (string) $item['kind'] ) ) ) . ' · ' . $item['kit_title'];

			echo '<article class="wee-studio__item"' . ( in_array( (string) $item['kind'], $first_kinds, true ) ? '' : ' hidden' ) . ' data-kind="' . esc_attr( (string) $item['kind'] ) . '" data-kit="' . esc_attr( (string) $item['kit'] ) . '" data-title="' . esc_attr( strtolower( $item['title'] . ' ' . $item['kit_title'] ) ) . '">'
				. '<div class="wee-studio__shot"><iframe src="' . esc_url( $preview ) . '" loading="lazy" sandbox="" tabindex="-1" aria-hidden="true" title="' . esc_attr( $item['title'] ) . '"></iframe></div>'
				. '<div class="wee-studio__bar"><h3 title="' . esc_attr( $sub ) . '">' . esc_html( $item['title'] ) . '</h3>';

			if ( $is_done ) {
				echo '<span class="wee-studio__act is-done" title="' . esc_attr__( 'In your Library', 'wee-builder-pro' ) . '"><span class="dashicons dashicons-yes" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'In your Library', 'wee-builder-pro' ) . '</span></span>';
			} else {
				echo '<form method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				wp_nonce_field( 'wee_studio_import' );
				echo '<input type="hidden" name="action" value="wee_studio_import"><input type="hidden" name="item" value="' . esc_attr( $id ) . '">'
					. '<button type="submit" class="wee-studio__act" title="' . esc_attr__( 'Add to Library', 'wee-builder-pro' ) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Add to Library', 'wee-builder-pro' ) . '</span></button></form>';
			}

			echo '</div></article>';
		}

		echo '</div><div class="wee-studio__empty" id="wee-studio-none" hidden>' . esc_html__( 'Nothing matches.', 'wee-builder-pro' ) . '</div></main></section>';
		echo '<script>' . self::js() . '</script></div>';
	}

	/**
	 * Studio page styles: scoped to .wee-studio, mirrors the Avada Studio layout.
	 */
	public static function css(): string {
		$b = '#198fd9';
		$t = '#eef7fd';

		return '.wee-studio{max-width:1200px;margin-top:0;font-size:16px;line-height:1.4}'
			. '.wee-studio__card{background:#fff;border-radius:5.6px;box-shadow:0 1px 2px rgba(0,0,0,.06),0 1px 3px rgba(0,0,0,.1);margin-top:27px}'
			. '/*1073*/.wee-studio__start{padding:44.8px;margin-top:51px}.wee-studio__start h2{margin:0 0 14px;font-size:28.8px;line-height:1.3;font-weight:600;color:#32373c;padding:0}'
			. '.wee-studio__start>p{margin:0 0 16px;font-size:16px;line-height:1.7;color:#555d66}'
			. '.wee-studio__notes{display:flex;justify-content:space-around;align-items:stretch;margin:16px -2px 0}'
			. '.wee-studio__note{display:flex;align-items:center;background:#f8f8f8;border-radius:11px;padding:23px 22px 22px;margin:0 2px;box-sizing:border-box}'
			. '.wee-studio__note:first-child{flex:1 1 auto}.wee-studio__note p{margin:0 6px;font-size:16px;line-height:1.7;color:#555d66}'
			. '.wee-studio__note .dashicons-info-outline{color:' . $b . ';font-size:19px;width:19px;height:19px;margin:0 8px}'
			. '.wee-studio__note--action{flex:0 0 auto;margin-left:24px}'
			. '.wee-studio__btn{display:inline-flex;justify-content:center;align-items:center;gap:6px;padding:10.2px 12.8px;background:#fff;color:#2a3035;font-weight:600;font-size:16px;line-height:1.3;border:1px solid #dfdfdf;border-radius:4px;box-shadow:0 1px 3px rgba(0,0,0,.05),inset 0 -1px 0 rgba(0,0,0,.05);text-decoration:none;cursor:pointer;transition:color .2s cubic-bezier(.21,.6,.35,1)}'
			. '.wee-studio__btn:hover,.wee-studio__btn:focus{color:' . $b . ';outline:0}.wee-studio__btn:focus-visible{box-shadow:0 0 0 2px ' . $b . '}'
			. '.wee-studio__tabs{padding:0 9.6px}.wee-studio__tabs ul{display:flex;flex-wrap:wrap;justify-content:space-between;margin:0;padding:0;list-style:none}'
			. '.wee-studio__tabs li{flex:0 1 auto;margin:0;padding:22.4px 9.6px;text-align:center;cursor:pointer;color:#555d66;border-bottom:3px solid transparent;transition:color .3s cubic-bezier(.21,.6,.35,1),border-color .3s cubic-bezier(.21,.6,.35,1)}'
			. '.wee-studio__tabs li .dashicons{display:block;margin:0 auto;font-size:25.6px;width:25.6px;height:25.6px;line-height:25.6px}'
			. '.wee-studio__tabs li span:last-child{display:block;margin-top:13.6px;font-size:14.4px;line-height:1.4;white-space:nowrap}'
			. '.wee-studio__tabs li:hover,.wee-studio__tabs li:focus-visible,.wee-studio__tabs li.is-active{color:' . $b . ';outline:0}.wee-studio__tabs li.is-active{border-bottom-color:' . $b . '}'
			. '.wee-studio__body{display:flex;align-items:flex-start}'
			. '.wee-studio__side{box-sizing:border-box;width:263px;flex:0 0 263px;padding:22.4px;margin-top:27px}'
			. '.wee-studio.wrap .wee-studio__side input[type=search]{display:block;box-sizing:border-box;width:100%;height:48px;min-height:48px;margin:0 0 32px;padding:0 16px;background:#f9fafb;color:#2a3035;border:0;border-radius:10px;box-shadow:none;font-size:16px;line-height:1.7;transition:border-color .2s cubic-bezier(.21,.6,.35,1)}'
			. '.wee-studio.wrap .wee-studio__side input[type=search]::placeholder{color:#93999f}.wee-studio.wrap .wee-studio__side input[type=search]:focus{outline:0;box-shadow:0 0 0 2px ' . $b . '}'
			. '.wee-studio__side nav a{display:flex;justify-content:space-between;gap:8px;margin:0 0 1px;padding:16px;border-radius:10px;font-size:16px;font-weight:500;line-height:1.1;color:#2a3035;text-decoration:none;transition:color .2s cubic-bezier(.21,.6,.35,1)}'
			. '.wee-studio__side nav a span{color:#93999f}.wee-studio__side nav a:hover,.wee-studio__side nav a.is-active{background:' . $t . ';color:' . $b . ';outline:0}'
			. '.wee-studio__side nav a:hover span,.wee-studio__side nav a.is-active span{color:' . $b . '}.wee-studio__side nav a:focus-visible{box-shadow:0 0 0 2px ' . $b . '}'
			. '.wee-studio__main{flex:1 1 0;min-width:0;position:relative}'
			. '.wee-studio__grid{column-width:270px;column-gap:20px;padding:19px 0 0 27px;overflow:hidden}'
			. '.wee-studio__item{display:inline-block;width:100%;box-sizing:border-box;margin:8px 0;background:#fff;border:2px solid transparent;border-radius:5.6px;box-shadow:0 2px 10px rgba(0,0,0,.08),0 1px 2px rgba(0,0,0,.1);overflow:hidden;break-inside:avoid;transition:.3s ease-in-out}'
			. '.wee-studio__side nav a[hidden]{display:none}'
			. '.wee-studio__item[hidden]{display:none}.wee-studio__item:hover{border-color:' . $b . '}'
			. '.wee-studio__shot{position:relative;aspect-ratio:16/10;overflow:hidden;background:' . $t . '}'
			. '.wee-studio__shot iframe{position:absolute;left:0;top:0;width:1280px;height:800px;border:0;transform-origin:0 0;pointer-events:none;background:#fff}'
			. '.wee-studio__bar{display:flex;justify-content:space-between;align-items:center;height:50px;padding:0 10px;border-top:1px solid #efefef;background:#fff;color:#32373c;font-weight:600;box-sizing:border-box}'
			. '.wee-studio__bar h3{margin:0 3px;padding:0;font-size:13.6px;line-height:1.3;letter-spacing:-.01em;font-weight:600;color:#32373c;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
			. '.wee-studio__bar form{margin:0 -3px;flex-shrink:0}'
			. '.wee-studio__act{display:inline-flex;justify-content:center;align-items:center;box-sizing:border-box;width:30px;height:30px;margin:0 6px;padding:0;border:0;border-radius:0;background:#93999f;color:#fff;cursor:pointer;transition:background .2s cubic-bezier(.21,.6,.35,1)}'
			. '.wee-studio__act .dashicons{font-size:13px;width:13px;height:13px;line-height:13px}.wee-studio__act:hover,.wee-studio__act:focus-visible{background:' . $b . ';outline:0}'
			. '.wee-studio__act.is-done{background:#65bc7b;cursor:default}'
			. '.wee-studio__empty{padding:40px;text-align:center;color:#646970;background:#fff;border-radius:5.6px;margin:27px 0 0 27px}.wee-studio__empty[hidden]{display:none}'
			. '@media (max-width:1100px){.wee-studio__notes{flex-direction:column}.wee-studio__note{margin:0 2px 8px}.wee-studio__note--action{margin-left:2px}}'
			. '@media (prefers-reduced-motion:reduce){.wee-studio *{transition:none!important}}';
	}

	/**
	 * Studio page behaviour: type tabs, template list, search, preview scaling.
	 */
	public static function js(): string {
		return '(function(){var g=document.getElementById("wee-studio-grid");if(!g){return;}var cards=[].slice.call(g.children),tabs=[].slice.call(document.querySelectorAll(".wee-studio__tabs li")),kits=[].slice.call(document.querySelectorAll(".wee-studio__side nav a")),q=document.getElementById("wee-studio-search"),none=document.getElementById("wee-studio-none"),on=document.querySelector(".wee-studio__tabs li.is-active"),kinds=(on?on.dataset.kinds:"").split(","),kit="";'
			. 'function scale(){[].forEach.call(document.querySelectorAll(".wee-studio__shot"),function(s){var f=s.firstChild;if(f&&s.clientWidth){f.style.transform="scale("+(s.clientWidth/1280)+")";}});}'
			. 'function apply(){var t=(q.value||"").toLowerCase(),n=0,total=0,counts={};cards.forEach(function(c){if(kinds.indexOf(c.dataset.kind)>-1){counts[c.dataset.kit]=(counts[c.dataset.kit]||0)+1;total++;}});if(kit&&!counts[kit]){kit="";}'
			. 'kits.forEach(function(a){var k=a.dataset.kit,m=k===""?total:(counts[k]||0);a.lastChild.textContent=m;a.hidden=k!==""&&m===0;a.classList.toggle("is-active",k===kit);});'
			. 'cards.forEach(function(c){var ok=kinds.indexOf(c.dataset.kind)>-1&&(!kit||c.dataset.kit===kit)&&(!t||c.dataset.title.indexOf(t)>-1);c.hidden=!ok;if(ok){n++;}});none.hidden=n>0;scale();}'
			. 'function pick(b){kinds=b.dataset.kinds.split(",");tabs.forEach(function(x){var o=x===b;x.classList.toggle("is-active",o);x.setAttribute("aria-pressed",o?"true":"false");});apply();}'
			. 'tabs.forEach(function(b){b.addEventListener("click",function(){pick(b);});b.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();pick(b);}});});'
			. 'kits.forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();kit=a.dataset.kit;apply();});});'
			. 'q.addEventListener("input",apply);window.addEventListener("resize",scale);scale();})();';
	}

	/**
	 * Save one item to the local Library.
	 */
	public static function handle_import(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_studio_import' );

		$id   = isset( $_POST['item'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['item'] ) ) : '';
		$item = '' === $id ? null : self::item( $id );
		$ok   = null !== $item && self::save( $item );

		wp_safe_redirect( add_query_arg( 'wee_notice', $ok ? 'saved' : 'failed', self::url() ) );

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	/**
	 * Create the local copy of an item. Returns true when it was saved.
	 *
	 * @param array<string,mixed> $item Studio item.
	 */
	public static function save( array $item ): bool {
		$tree = self::with_menus( $item['tree'], $item );

		if ( in_array( $item['kind'], array( 'section', 'page', 'off_canvas', 'form', 'slider' ), true ) ) {
			$made = Library::create( $item['title'], 'page' === $item['kind'] ? 'page' : 'section', $tree );

			if ( is_wp_error( $made ) || ! isset( $made['id'] ) ) {
				return false;
			}

			update_post_meta( (int) $made['id'], self::META_SRC, $item['id'] );

			return true;
		}

		$post_id = PostType::create( $item['title'], (string) $item['kind'] );

		if ( is_wp_error( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, self::META_SRC, $item['id'] );

		if ( array() !== $item['conditions'] ) {
			$rules = \WeeBuilderPro\Conditions\Rules::sanitize( $item['conditions'] );

			if ( array() !== $rules ) {
				update_post_meta( $post_id, PostType::META_CONDITIONS, wp_slash( wp_json_encode( $rules ) ) );
			}
		}

		Document::save( (int) $post_id, $tree );

		return true;
	}

	/**
	 * Replace "kit:<key>" menus in a tree by real WordPress menus made from the kit's menu definitions.
	 *
	 * @param mixed               $tree Tree.
	 * @param array<string,mixed> $item Studio item.
	 * @return mixed
	 */
	private static function with_menus( mixed $tree, array $item ): mixed {
		$json = wp_json_encode( $tree );

		if ( ! is_string( $json ) || false === strpos( $json, 'kit:' ) || array() === $item['menus'] ) {
			return $tree;
		}

		$used = array();

		foreach ( $item['menus'] as $def ) {
			if ( is_array( $def ) && ! empty( $def['key'] ) && false !== strpos( $json, 'kit:' . $def['key'] ) ) {
				$used[] = $def;
			}
		}

		$keymap = array();

		foreach ( $item['pages'] as $page ) {
			if ( ! is_array( $page ) || empty( $page['key'] ) ) {
				continue;
			}

			$found = get_page_by_path( sanitize_title( (string) ( $page['title'] ?? '' ) ), OBJECT, 'page' );

			if ( $found ) {
				$keymap[ (string) $page['key'] ] = (int) $found->ID;
			}
		}

		$rec   = array( 'menus' => array() );
		$named = Importer::create_named_menus( $used, $keymap, $rec );

		return Importer::with_menu( $tree, 0, $named );
	}

	/**
	 * Preview document of one item (loaded in the card's iframe).
	 */
	public static function handle_preview(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'wee_studio_preview' );

		$id   = isset( $_GET['item'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['item'] ) ) : '';
		$item = '' === $id ? null : self::item( $id );

		if ( null === $item ) {
			wp_die( esc_html__( 'Item not found.', 'wee-builder-pro' ), '', array( 'response' => 404 ) );
		}

		self::$preview_menus = array();
		$named               = array();
		$n                   = 0;

		foreach ( $item['menus'] as $def ) {
			if ( is_array( $def ) && ! empty( $def['key'] ) ) {
				$fake                                = (string) ( 9990000 + ( ++$n ) );
				$named[ 'kit:' . $def['key'] ]       = $fake;
				self::$preview_menus[ $fake ]        = $def;
			}
		}

		$item['tree'] = Importer::with_menu( $item['tree'], 0, $named );

		add_filter(
			'wee_builder_nav_menu_options',
			static function ( $options ) {
				foreach ( array_keys( self::$preview_menus ) as $fake ) {
					$options[ (string) $fake ] = 'Preview ' . $fake;
				}

				return $options;
			}
		);
		add_filter( 'wee_builder_nav_menu_preview', array( self::class, 'menu_preview' ), 10, 4 );

		$out    = ( new Renderer() )->render_with_css( $item['tree'] );
		$vars   = '';
		$colors = array();

		foreach ( (array) ( $item['tokens']['colors'] ?? array() ) as $color ) {
			if ( is_array( $color ) && isset( $color['slug'], $color['value'] ) && 1 === preg_match( '/\A[a-z0-9-]{1,30}\z/', (string) $color['slug'] ) && 1 === preg_match( '/\A[#a-zA-Z0-9(),.%\s-]{3,40}\z/', (string) $color['value'] ) ) {
				$vars                           .= '--wee-color-' . $color['slug'] . ':' . $color['value'] . ';';
				$colors[ (string) $color['slug'] ] = (string) $color['value'];
			}
		}

		foreach ( (array) ( $item['tokens']['fonts'] ?? array() ) as $font ) {
			if ( is_array( $font ) && isset( $font['slug'], $font['stack'] ) && 1 === preg_match( '/\A[a-z0-9-]{1,30}\z/', (string) $font['slug'] ) && 1 === preg_match( '/\A[\w\s\'",.-]{1,160}\z/', (string) $font['stack'] ) ) {
				$vars .= '--wee-font-' . $font['slug'] . ':' . $font['stack'] . ';';
			}
		}

		$css = plugins_url( 'assets/frontend.css', WEE_BUILDER_FILE );

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( "Content-Security-Policy: sandbox; script-src 'none'" );

		echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=1280"><link rel="stylesheet" href="' . esc_url( $css ) . '"><style>:root{' . $vars . '--wee-accent:' . esc_html( $colors['accent'] ?? '#2271b1' ) . '}'
			. '*{box-sizing:border-box}body{margin:0;background:' . esc_html( $colors['bg'] ?? '#fff' ) . ';color:' . esc_html( $colors['text'] ?? '#1d2327' ) . ';font-family:var(--wee-font-body,system-ui,sans-serif)}'
			. $out['css'] . '</style></head><body>' . $out['html'] . '</body></html>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by the builder.

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	/**
	 * Markup of a kit menu for the previews (no real menu exists yet).
	 *
	 * @param mixed $html Markup so far.
	 * @param mixed $menu "kit:<key>".
	 * @param mixed $id   List id.
	 * @param mixed $bar  Whether the Nav Menu uses the bar style.
	 */
	public static function menu_preview( $html, $menu, $id, $bar ): string {
		if ( ! is_string( $menu ) || ! isset( self::$preview_menus[ $menu ] ) ) {
			return is_string( $html ) ? $html : '';
		}

		$items = (array) ( self::$preview_menus[ $menu ]['items'] ?? array() );

		return '<ul id="' . esc_attr( (string) $id ) . '" class="wee-nav-menu__list">' . self::menu_items( $items, true === $bar, true ) . '</ul>';
	}

	/**
	 * List items of a kit menu.
	 *
	 * @param array<int,mixed> $items Items.
	 */
	private static function menu_items( array $items, bool $bar, bool $top ): string {
		$html = '';

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$label    = (string) ( $item['label'] ?? '' );
			$children = is_array( $item['children'] ?? null ) ? $item['children'] : array();
			$class    = 'menu-item' . ( array() !== $children ? ' menu-item-has-children' : '' ) . ( $top && 'home' === ( $item['page'] ?? '' ) ? ' current-menu-item' : '' );
			$text     = $bar ? '<span class="wee-nav-menu__label">' . esc_html( $label ) . '</span>' : esc_html( $label );

			$html .= '<li class="' . esc_attr( $class ) . '"><a href="#">' . $text . '</a>'
				. ( array() !== $children ? '<ul class="sub-menu">' . self::menu_items( $children, $bar, false ) . '</ul>' : '' ) . '</li>';
		}

		return $html;
	}
}
