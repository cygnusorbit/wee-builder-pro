<?php
/**
 * Single, archive, search and 404 templates: the design replaces everything
 * between the theme's header and footer.
 *
 * Block themes: the theme's own template is kept for its header and footer
 * template parts (so a Header or Footer template still applies on top), and
 * the rest is replaced by `<main>[wee_pro_body]</main>`. Classic themes get
 * `templates/body.php`, which calls get_header(), the design and get_footer().
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Frontend;

use WeeBuilder\Document;
use WeeBuilder\Features\Gate;
use WeeBuilder\Frontend;
use WeeBuilderPro\Templates\Resolver;

defined( 'ABSPATH' ) || exit;

final class PageTemplates {

	/**
	 * The template shown on this request (0 = none).
	 */
	private static int $active = 0;

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_filter( 'template_include', array( self::class, 'include_template' ) ) ) {
			// After Core's block template lookup (priority 10).
			add_filter( 'template_include', array( self::class, 'include_template' ), 100 );
		}

		add_shortcode( 'wee_pro_body', array( self::class, 'shortcode' ) );
	}

	/**
	 * Forget the template of the request (tests).
	 */
	public static function reset(): void {
		self::$active = 0;
	}

	/**
	 * Which page type the main query is: single, archive, search, error_404, or ''.
	 */
	public static function kind(): string {
		if ( is_404() ) {
			return 'error_404';
		}

		if ( is_search() ) {
			return 'search';
		}

		if ( is_singular() ) {
			return 'single';
		}

		if ( is_archive() || is_home() ) {
			return 'archive';
		}

		return '';
	}

	/**
	 * The template that fills this request, 0 when the theme's own is used.
	 */
	public static function template_id(): int {
		if ( is_admin() || is_feed() || is_embed() || is_robots() || is_trackback() || ! Gate::allows( 'theme_builder' ) ) {
			return 0;
		}

		$kind = self::kind();

		if ( '' === $kind ) {
			return 0;
		}

		$id = Resolver::pick( $kind );

		if ( $id < 1 ) {
			/**
			 * Template to use when no Theme Builder rule matches (WeellooW Options > Generic Pages).
			 *
			 * @param int    $id   Template id, 0 for the theme's own.
			 * @param string $kind Page type.
			 */
			$id = (int) apply_filters( 'wee_builder_pro_fallback_template', 0, $kind );
		}

		// wee-patch-1387: a template being edited may not be saved as a layout yet.
		if ( $id < 1 || ( ! Document::is_enabled( $id ) && ! ( class_exists( '\\WeeBuilder\\Canvas\\PagePreview' ) && \WeeBuilder\Canvas\PagePreview::is_target( $id ) ) ) ) {
			return 0;
		}

		/**
		 * Filters whether a matching template replaces the theme's page template.
		 *
		 * @param bool   $replace Default true.
		 * @param string $kind    Page type.
		 * @param int    $id      Template id.
		 */
		return apply_filters( 'wee_builder_pro_replace_page', true, $kind, $id ) ? $id : 0;
	}

	/**
	 * `template_include`.
	 *
	 * @param mixed $template Template file chosen so far.
	 */
	public static function include_template( mixed $template ): mixed {
		self::$active = 0;

		if ( ! is_string( $template ) ) {
			return $template;
		}

		$id = self::template_id();

		if ( $id < 1 ) {
			return $template;
		}

		// wee-patch-1290: a classic theme may run its block markup through the template canvas too.
		if ( wp_is_block_theme() || 'template-canvas.php' === basename( $template ) ) {
			if ( 'template-canvas.php' !== basename( $template ) ) {
				return $template;
			}

			self::$active = $id;
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the documented way to change a block template at runtime.
			$GLOBALS['_wp_current_template_content'] = self::compose( (string) ( $GLOBALS['_wp_current_template_content'] ?? '' ) );

			return $template;
		}

		self::$active = $id;

		return WEE_BUILDER_PRO_PATH . 'templates/body.php';
	}

	/**
	 * The block template: the theme's header part, the body, the footer part.
	 *
	 * @param string $original The theme template's block markup.
	 */
	public static function compose( string $original ): string {
		$header = null;
		$footer = null;

		self::scan( parse_blocks( $original ), $header, $footer );

		return ( null === $header ? '' : serialize_block( $header ) )
			. '<main class="wee-pro-body wee-pro-' . esc_attr( self::kind() ) . '">[wee_pro_body]</main>'
			. ( null === $footer ? '' : serialize_block( $footer ) );
	}

	/**
	 * Find the first header and the last footer template-part block.
	 *
	 * @param array<int,array<string,mixed>> $blocks Parsed blocks.
	 * @param array<string,mixed>|null       $header First header part.
	 * @param array<string,mixed>|null       $footer Last footer part.
	 */
	private static function scan( array $blocks, ?array &$header, ?array &$footer ): void {
		foreach ( $blocks as $block ) {
			if ( 'core/template-part' === ( $block['blockName'] ?? '' ) ) {
				$type = ThemeParts::part_type( $block );

				if ( 'header' === $type && null === $header ) {
					$header = $block;
				} elseif ( 'footer' === $type ) {
					$footer = $block;
				}
			}

			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				self::scan( $block['innerBlocks'], $header, $footer );
			}
		}
	}

	/**
	 * `[wee_pro_body]`: the design of the active template.
	 */
	public static function shortcode(): string {
		return self::$active > 0 ? Frontend::embed( self::$active ) : '';
	}

	/**
	 * The active template id (classic template file).
	 */
	public static function active(): int {
		return self::$active;
	}
}
