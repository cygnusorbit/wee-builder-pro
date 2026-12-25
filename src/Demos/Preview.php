<?php
/**
 * Full-page preview of a kit that is not imported: header, front page and footer
 * with the kit's colours, fonts and options. Nothing is written to the site.
 * The template cards' pictures are taken from this page.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

use WeeBuilder\Frontend;
use WeeBuilder\Render\Renderer;
use WeeBuilder\Style\GlobalStyles;

defined( 'ABSPATH' ) || exit;

final class Preview {

	public const ARG = 'wee_kit_preview';

	private const HOST = 'https://wee-preview.invalid/';

	/** @var array<string,array<string,mixed>> Fake menu id => kit menu. */
	private static array $menus = array();

	/** @var array<string,string> Stand-in URL => picture. */
	private static array $pictures = array();

	public static function hooks(): void {
		add_action( 'template_redirect', array( self::class, 'handle' ), 1 );
	}

	public static function url( string $slug ): string {
		return add_query_arg(
			array( self::ARG => $slug, '_wpnonce' => wp_create_nonce( self::ARG ) ),
			home_url( '/' )
		);
	}

	public static function handle(): void {
		if ( ! isset( $_GET[ self::ARG ] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wee-builder-pro' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( self::ARG );

		$slug = sanitize_key( wp_unslash( (string) $_GET[ self::ARG ] ) );
		$pack = Importer::packs()[ $slug ] ?? null;

		if ( ! is_array( $pack ) ) {
			wp_die( esc_html__( 'Item not found.', 'wee-builder-pro' ), '', array( 'response' => 404 ) );
		}

		wp_set_current_user( 0 ); // The picture is what a visitor sees, never your account.
		self::overlay( $pack );
		$parts = self::parts( $pack );
		$css   = '';
		$html  = '';
		$js    = array();

		foreach ( $parts as $tree ) {
			$renderer = new Renderer();
			$out      = $renderer->render_with_css( self::prepare( $tree, $pack ) );
			$css     .= $out['css'];
			$html    .= '<div class="wee-builder">' . $out['html'] . '</div>';
			$js       = array_merge( $js, $renderer->scripts() );
		}

		add_filter( 'show_admin_bar', '__return_false' );
		add_action(
			'wp_enqueue_scripts',
			static function () use ( $css, $js ) {
				$base = Frontend::boot_assets( array_values( array_unique( $js ) ) );
				wp_add_inline_style( Frontend::HANDLE, $base . $css );
			},
			20
		);

		nocache_headers();
		status_header( 200 );
		ob_start();
		echo '<!doctype html><html ';
		language_attributes();
		echo ' data-wee-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=1280"><meta name="robots" content="noindex">';
		wp_head();
		// A still picture of the light design: animations at their end state, no floating widgets from other plugins.
		echo '<style>:root{color-scheme:light}*,*::before,*::after{-webkit-animation-duration:0s!important;animation-duration:0s!important;-webkit-animation-delay:0s!important;animation-delay:0s!important;transition:none!important}html{margin-top:0!important}.wee-popup{display:none!important}body.wee-kit-preview>:not(.wee-builder){display:none!important}</style>';
		echo '</head><body class="wee-kit-preview">';
		wp_body_open();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered by the builder.
		wp_footer();
		// A dark choice saved in this browser must not darken the picture.
		echo '<script>document.documentElement.setAttribute("data-wee-theme","light")</script>';
		echo '</body></html>';
		echo strtr( (string) ob_get_clean(), self::$pictures + array( ' loading="lazy"' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( ! defined( 'WEE_BUILDER_PRO_TESTING' ) ) {
			exit;
		}
	}

	/**
	 * The kit's header, front page and footer trees, in page order.
	 *
	 * @param array<string,mixed> $pack Pack.
	 * @return array<int,mixed>
	 */
	public static function parts( array $pack ): array {
		$found = array();

		foreach ( (array) ( $pack['templates'] ?? array() ) as $tpl ) {
			$type = is_array( $tpl ) ? (string) ( $tpl['type'] ?? '' ) : '';

			if ( ( 'header' === $type || 'footer' === $type ) && ! isset( $found[ $type ] ) && 'draft' !== ( $tpl['status'] ?? '' ) && isset( $tpl['tree'] ) ) {
				$found[ $type ] = $tpl['tree'];
			}
		}

		$front = null;

		foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) {
			if ( is_array( $page ) && isset( $page['tree'] ) && ( null === $front || ! empty( $page['front'] ) ) ) {
				$front = $page['tree'];

				if ( ! empty( $page['front'] ) ) {
					break;
				}
			}
		}

		return array_values( array_filter( array( $found['header'] ?? null, $front, $found['footer'] ?? null ) ) );
	}

	/**
	 * The kit's colours, fonts and Theme Options, for this request only.
	 *
	 * @param array<string,mixed> $pack Pack.
	 */
	private static function overlay( array $pack ): void {
		if ( ! empty( $pack['tokens'] ) && is_array( $pack['tokens'] ) ) {
			add_filter( 'option_' . GlobalStyles::OPTION, static fn( $now ) => is_array( $now ) ? Importer::merge_tokens( $now, $pack['tokens'] ) : $now );
		}

		if ( ! class_exists( '\\WeeCore\\Options\\Registry' ) ) {
			return;
		}

		$known = array();

		foreach ( \WeeCore\Options\Registry::sections() as $sid => $section ) {
			$known[ $sid ] = isset( $section['fields'] ) && is_array( $section['fields'] ) ? array_fill_keys( array_keys( $section['fields'] ), '' ) : array();
		}

		$over = Importer::overlay_values( $pack, $known );

		add_filter( 'option_weelloow_options', static fn( $now ) => is_array( $now ) ? Scopes::merge_options( $now, $over ) : $now );
	}

	/**
	 * Stand-in menus and pictures for what only exists after an import.
	 *
	 * @param mixed               $tree Tree.
	 * @param array<string,mixed> $pack Pack.
	 * @return mixed
	 */
	private static function prepare( mixed $tree, array $pack ): mixed {
		$named = array();

		foreach ( (array) ( $pack['menus'] ?? array() ) as $def ) {
			if ( is_array( $def ) && ! empty( $def['key'] ) ) {
				$fake                          = (string) ( 9980000 + count( self::$menus ) + 1 );
				$named[ 'kit:' . $def['key'] ] = $fake;
				self::$menus[ $fake ]          = $def;
			}
		}

		$main = '9979999';

		if ( empty( $pack['menus'] ) ) {
			$items = array();

			foreach ( (array) ( $pack['pages'] ?? array() ) as $page ) {
				$items[] = array( 'label' => (string) ( $page['title'] ?? '' ) );
			}

			self::$menus[ $main ] = array( 'items' => $items );
		}

		add_filter( 'wee_builder_nav_menu_options', array( self::class, 'menu_options' ) );
		add_filter( 'wee_builder_nav_menu_preview', array( self::class, 'menu_html' ), 10, 4 );

		return self::pictures( Importer::with_menu( $tree, empty( $pack['menus'] ) ? (int) $main : 0, $named ) );
	}

	/**
	 * @param mixed $options Menu id => name.
	 * @return mixed
	 */
	public static function menu_options( $options ) {
		foreach ( array_keys( self::$menus ) as $fake ) {
			$options[ (string) $fake ] = 'Preview ' . $fake;
		}

		return $options;
	}

	/**
	 * @param mixed $html Markup so far.
	 * @param mixed $menu Menu id.
	 * @param mixed $id   List id.
	 * @param mixed $bar  Bar style.
	 */
	public static function menu_html( $html, $menu, $id, $bar ): string {
		if ( ! is_string( $menu ) || ! isset( self::$menus[ $menu ] ) ) {
			return is_string( $html ) ? $html : '';
		}

		return '<ul id="' . esc_attr( (string) $id ) . '" class="wee-nav-menu__list">' . self::menu_items( (array) ( self::$menus[ $menu ]['items'] ?? array() ), true === $bar ) . '</ul>';
	}

	/**
	 * @param array<int,mixed> $items Items.
	 */
	private static function menu_items( array $items, bool $bar ): string {
		$html = '';

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$label    = esc_html( (string) ( $item['label'] ?? '' ) );
			$children = is_array( $item['children'] ?? null ) ? $item['children'] : array();
			$html    .= '<li class="menu-item' . ( array() !== $children ? ' menu-item-has-children' : '' ) . '"><a href="#">' . ( $bar ? '<span class="wee-nav-menu__label">' . $label . '</span>' : $label ) . '</a>'
				. ( array() !== $children ? '<ul class="sub-menu">' . self::menu_items( $children, $bar ) . '</ul>' : '' ) . '</li>';
		}

		return $html;
	}

	/**
	 * A kit's generated picture ("placeholder") becomes a plain colour image, without a media upload.
	 *
	 * @param mixed $node Tree part.
	 * @return mixed
	 */
	private static function pictures( $node ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}

		if ( 1 === count( $node ) && isset( $node['placeholder'] ) && is_array( $node['placeholder'] ) ) {
			$spec  = $node['placeholder'];
			$w     = max( 1, (int) ( $spec['w'] ?? 1200 ) );
			$h     = max( 1, (int) ( $spec['h'] ?? 800 ) );
			$color = 1 === preg_match( '/\A#[0-9a-fA-F]{3,8}\z/', (string) ( $spec['color'] ?? '' ) ) ? $spec['color'] : '#cccccc';
			$url   = self::HOST . md5( (string) wp_json_encode( $spec ) ) . '.svg';
			$svg   = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '"><rect width="100%" height="100%" fill="' . $color . '"/></svg>';

			self::$pictures[ $url ] = 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions

			return array( 'id' => 0, 'url' => $url, 'alt' => (string) ( $spec['alt'] ?? '' ) );
		}

		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) ) {
				$node[ $key ] = self::pictures( $value );
			}
		}

		return $node;
	}
}
