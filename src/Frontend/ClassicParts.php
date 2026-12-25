<?php
/**
 * Header and footer templates for classic (non-block) themes.
 *
 * `get_header` and `get_footer` run before the theme's header.php and
 * footer.php. At that point the template prints the document start (or end)
 * and its own markup, then runs the theme file once into a buffer that is
 * thrown away; get_header() / get_footer() then find the theme file already
 * loaded (require_once) and print nothing more. The theme's own wp_head and
 * wp_footer callbacks run once, before the buffer, so nothing is printed twice.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Frontend;

use WeeBuilder\Document;
use WeeBuilder\Features\Gate;
use WeeBuilder\Frontend;
use WeeBuilderPro\Templates\Resolver;

defined( 'ABSPATH' ) || exit;

final class ClassicParts {

	/**
	 * Hook into WordPress. Safe to call more than once.
	 */
	public static function hooks(): void {
		if ( false === has_action( 'get_header', array( self::class, 'header' ) ) ) {
			add_action( 'get_header', array( self::class, 'header' ), 10, 1 );
			add_action( 'get_footer', array( self::class, 'footer' ), 10, 1 );
		}
	}

	/**
	 * Whether classic handling applies to this request.
	 */
	public static function applies(): bool {
		/**
		 * Filters whether the classic theme header/footer handling runs.
		 *
		 * @param bool $classic Default: the active theme is not a block theme.
		 */
		return (bool) apply_filters( 'wee_builder_pro_classic_mode', ! wp_is_block_theme() )
			&& ! is_admin() && ! is_feed() && Gate::allows( 'theme_builder' );
	}

	/**
	 * The template of a type, 0 when the theme's own part is used.
	 *
	 * @param string $type header|footer.
	 */
	private static function pick( string $type ): int {
		if ( ! self::applies() ) {
			return 0;
		}

		$id = Resolver::pick( $type );

		return $id > 0 && Document::is_enabled( $id ) && apply_filters( 'wee_builder_pro_replace_part', true, $type, $id ) ? $id : 0;
	}

	/**
	 * Run the theme's template file into a discarded buffer.
	 *
	 * @param string       $base File base (header or footer).
	 * @param string|mixed $name Optional name.
	 */
	private static function swallow( string $base, mixed $name ): void {
		$templates = array();
		$name      = (string) $name;

		if ( '' !== $name ) {
			$templates[] = $base . '-' . $name . '.php';
		}

		$templates[] = $base . '.php';

		ob_start();
		locate_template( $templates, true );
		ob_end_clean();
	}

	/**
	 * `get_header`.
	 *
	 * @param mixed $name Optional header name.
	 */
	public static function header( mixed $name = null ): void {
		$id = self::pick( 'header' );

		if ( $id < 1 ) {
			return;
		}

		?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php
		wp_body_open();
		echo '<header class="wee-theme-part wee-theme-header">' . Frontend::embed( $id ) . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the renderer.
		echo ThemeParts::title_bar(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wee-patch-1209.

		remove_all_actions( 'wp_head' );
		self::swallow( 'header', $name );
	}

	/**
	 * `get_footer`.
	 *
	 * @param mixed $name Optional footer name.
	 */
	public static function footer( mixed $name = null ): void {
		$id = self::pick( 'footer' );

		if ( $id < 1 ) {
			return;
		}

		echo '<footer class="wee-theme-part wee-theme-footer">' . Frontend::embed( $id ) . '</footer>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the renderer.
		wp_footer();
		echo "</body>\n</html>";

		remove_all_actions( 'wp_footer' );
		self::swallow( 'footer', $name );
	}
}
