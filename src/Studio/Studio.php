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
						'kind'       => $kind,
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

		echo '<div class="wrap wee-studio"><style>'
			. '.wee-studio{max-width:1400px}.wee-studio h2{margin:0 0 6px}.wee-studio__intro,.wee-studio__bar,.wee-studio__grid{margin-top:16px}'
			. '.wee-studio__intro{background:#fff;border:1px solid #dcdcde;padding:20px 24px}.wee-studio__intro p{margin:0;color:#50575e;max-width:760px}'
			. '.wee-studio__bar{display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;background:#fff;border:1px solid #dcdcde;padding:0 12px}'
			. '.wee-studio__tabs{display:flex;flex-wrap:wrap;gap:0}.wee-studio__tab{appearance:none;background:none;border:0;border-bottom:3px solid transparent;padding:16px 14px 13px;font:inherit;font-weight:500;color:#50575e;cursor:pointer}'
			. '.wee-studio__tab[aria-pressed="true"]{color:#1d2327;border-bottom-color:#2271b1}.wee-studio__tab span{color:#8c8f94;font-weight:400;margin-left:4px}'
			. '.wee-studio__tools{display:flex;gap:8px;align-items:center}.wee-studio__tools input,.wee-studio__tools select{min-height:34px}'
			. '.wee-studio__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px}'
			. '.wee-studio__card{background:#fff;border:1px solid #dcdcde;display:flex;flex-direction:column;overflow:hidden}.wee-studio__card[hidden]{display:none}'
			. '.wee-studio__shot{position:relative;aspect-ratio:16/10;overflow:hidden;background:#f0f0f1;border-bottom:1px solid #dcdcde}'
			. '.wee-studio__shot iframe{position:absolute;left:0;top:0;width:1280px;height:800px;border:0;transform-origin:0 0;pointer-events:none;background:#fff}'
			. '.wee-studio__body{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:12px 14px}.wee-studio__body h3{margin:0;font-size:14px}.wee-studio__body small{color:#646970}'
			. '.wee-studio__badge{display:inline-block;padding:1px 8px;border-radius:99px;background:#edfaef;color:#007017;font-size:11px;font-weight:600}'
			. '.wee-studio__empty{padding:40px;text-align:center;color:#646970;background:#fff;border:1px solid #dcdcde;margin-top:16px}'
			. '</style>';
		echo '<h1 class="screen-reader-text">' . esc_html__( 'Studio', 'wee-builder-pro' ) . '</h1>';

		$texts = array(
			'saved'  => __( 'Saved to your Library.', 'wee-builder-pro' ),
			'failed' => __( 'That item could not be saved.', 'wee-builder-pro' ),
		);

		if ( isset( $texts[ $notice ] ) ) {
			echo '<div class="notice ' . ( 'saved' === $notice ? 'notice-success' : 'notice-error' ) . ' is-dismissible"><p>' . esc_html( $texts[ $notice ] ) . '</p></div>';
		}

		echo '<section class="wee-studio__intro"><h2>' . esc_html__( 'Studio', 'wee-builder-pro' ) . '</h2><p>'
			. esc_html__( 'Preview every header, footer, section, page and post card that ships with a template, and save any of them to your local Library. Headers and footers are saved as inactive drafts in Theme Builder (assign them there); sections and pages go to the template library in the editor.', 'wee-builder-pro' )
			. '</p></section>';

		echo '<div class="wee-studio__bar"><div class="wee-studio__tabs" role="group" aria-label="' . esc_attr__( 'Content type', 'wee-builder-pro' ) . '">'
			. '<button type="button" class="wee-studio__tab" data-kind="" aria-pressed="true">' . esc_html__( 'All', 'wee-builder-pro' ) . '<span>' . count( $items ) . '</span></button>';

		foreach ( $kinds as $kind => $count ) {
			echo '<button type="button" class="wee-studio__tab" data-kind="' . esc_attr( $kind ) . '" aria-pressed="false">' . esc_html( $labels[ $kind ] ?? ucfirst( str_replace( '_', ' ', $kind ) ) ) . '<span>' . (int) $count . '</span></button>';
		}

		echo '</div><div class="wee-studio__tools"><select id="wee-studio-kit" aria-label="' . esc_attr__( 'Template', 'wee-builder-pro' ) . '"><option value="">' . esc_html__( 'All templates', 'wee-builder-pro' ) . '</option>';

		foreach ( $kits as $slug => $title ) {
			echo '<option value="' . esc_attr( (string) $slug ) . '">' . esc_html( (string) $title ) . '</option>';
		}

		echo '</select><input type="search" id="wee-studio-search" placeholder="' . esc_attr__( 'Search', 'wee-builder-pro' ) . '" aria-label="' . esc_attr__( 'Search', 'wee-builder-pro' ) . '"></div></div>';

		if ( array() === $items ) {
			echo '<div class="wee-studio__empty">' . esc_html__( 'No templates are installed yet.', 'wee-builder-pro' ) . '</div></div>';

			return;
		}

		echo '<div class="wee-studio__grid" id="wee-studio-grid">';

		foreach ( $items as $item ) {
			$id      = (string) $item['id'];
			$is_done = isset( $saved[ $id ] );
			$preview = self::nonce_url( 'wee_studio_preview', array( 'item' => $id ) );

			echo '<article class="wee-studio__card" data-kind="' . esc_attr( (string) $item['kind'] ) . '" data-kit="' . esc_attr( (string) $item['kit'] ) . '" data-title="' . esc_attr( strtolower( $item['title'] . ' ' . $item['kit_title'] ) ) . '">'
				. '<div class="wee-studio__shot"><iframe src="' . esc_url( $preview ) . '" loading="lazy" sandbox="" tabindex="-1" aria-hidden="true" title="' . esc_attr( $item['title'] ) . '"></iframe></div>'
				. '<div class="wee-studio__body"><div><h3>' . esc_html( $item['title'] ) . '</h3><small>' . esc_html( ( $labels[ $item['kind'] ] ?? ucfirst( str_replace( '_', ' ', (string) $item['kind'] ) ) ) . ' · ' . $item['kit_title'] ) . '</small></div>';

			if ( $is_done ) {
				echo '<span class="wee-studio__badge">' . esc_html__( 'In your Library', 'wee-builder-pro' ) . '</span>';
			} else {
				echo '<form method="post" action="' . $post . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				wp_nonce_field( 'wee_studio_import' );
				echo '<input type="hidden" name="action" value="wee_studio_import"><input type="hidden" name="item" value="' . esc_attr( $id ) . '">'
					. '<button type="submit" class="button button-primary">' . esc_html__( 'Add to Library', 'wee-builder-pro' ) . '</button></form>';
			}

			echo '</div></article>';
		}

		echo '</div><div class="wee-studio__empty" id="wee-studio-none" hidden>' . esc_html__( 'Nothing matches.', 'wee-builder-pro' ) . '</div>';
		echo '<script>(function(){var g=document.getElementById("wee-studio-grid"),cards=[].slice.call(g.children),tabs=[].slice.call(document.querySelectorAll(".wee-studio__tab")),q=document.getElementById("wee-studio-search"),k=document.getElementById("wee-studio-kit"),none=document.getElementById("wee-studio-none"),kind="";'
			. 'function scale(){[].forEach.call(document.querySelectorAll(".wee-studio__shot"),function(s){var f=s.firstChild;if(f&&s.clientWidth){f.style.transform="scale("+(s.clientWidth/1280)+")";}});}'
			. 'function apply(){var t=(q.value||"").toLowerCase(),n=0;cards.forEach(function(c){var ok=(!kind||c.dataset.kind===kind)&&(!k.value||c.dataset.kit===k.value)&&(!t||c.dataset.title.indexOf(t)>-1);c.hidden=!ok;if(ok)n++;});none.hidden=n>0;scale();}'
			. 'tabs.forEach(function(b){b.addEventListener("click",function(){kind=b.dataset.kind;tabs.forEach(function(x){x.setAttribute("aria-pressed",x===b?"true":"false");});apply();});});'
			. 'q.addEventListener("input",apply);k.addEventListener("change",apply);window.addEventListener("resize",scale);scale();})();</script></div>';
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

		if ( in_array( $item['kind'], array( 'section', 'page' ), true ) ) {
			$made = Library::create( $item['title'], $item['kind'], $tree );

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
