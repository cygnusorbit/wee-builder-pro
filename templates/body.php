<?php
/**
 * Classic themes: header, the active theme template, footer.
 *
 * @package WeeBuilderPro
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main class="wee-pro-body wee-pro-<?php echo esc_attr( \WeeBuilderPro\Frontend\PageTemplates::kind() ); ?>">
	<?php echo \WeeBuilder\Frontend::embed( \WeeBuilderPro\Frontend\PageTemplates::active() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the renderer. ?>
</main>
<?php
get_footer();
