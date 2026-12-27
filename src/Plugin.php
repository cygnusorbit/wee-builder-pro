<?php
/**
 * Pro bootstrap: switches on the Pro tier in Core and starts the theme builder.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static bool $booted = false;

	/**
	 * Idempotent boot (runs after Core's `wee_builder_loaded`).
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// Pro tier: on while licensing is off (development, self-hosting) or the licence is active.
		add_filter( 'wee_builder_tier', array( self::class, 'tier' ) );

		Templates\PostType::hooks();
		Templates\Resolver::hooks();
		Templates\Layouts::hooks(); // wee-patch-1209
		Frontend\ThemeParts::hooks();
		Frontend\PageTemplates::hooks();
		Frontend\ClassicParts::hooks();
		Frontend\CanvasHost::hooks(); // wee-patch-1387
		Admin\ThemeBuilderPage::hooks();
		Admin\LayoutsPage::hooks(); // wee-patch-1209
		Admin\TemplateEntry::hooks(); // wee-patch-865
		Admin\TemplatePreview::hooks(); // wee-patch-867
		Admin\Collections::hooks(); // wee-patch-980
		Frontend\CustomIcons::hooks(); // wee-patch-1318
		Admin\Entries::hooks(); // wee-patch-982
		Admin\Wizards::hooks(); // wee-patch-982
		Dynamic\Binder::hooks();
		Rest\Lookup::hooks();
		Rest\WpWidgets::hooks(); // wee-patch-880
		Abilities\ThemeAbilities::hooks();
		Abilities\KitAbilities::hooks(); // wee-patch-429
		Abilities\ItemAbilities::hooks(); // wee-patch-428
		Admin\EditorSettings::hooks();
		Woo\Module::hooks();
		Bp\Module::hooks();
		Edd\Module::hooks();
		Mycred\Module::hooks();
		Extended\Module::hooks();
		Demos\Module::hooks();
		Demos\Scopes::hooks(); // wee-patch-983
		Admin\DemoScopesPage::hooks(); // wee-patch-983
		CloneEngine\Page::hooks(); // wee-patch-985
		CloneEngine\Abilities::hooks(); // wee-patch-985
		CloneEngine\RunAbilities::hooks(); // wee-patch-986
		CloneEngine\CloneSite::hooks(); // wee-patch-1060
		Licensing\Updates::hooks();
		Licensing\Page::hooks();

		add_action( 'wee_builder_register_elements', array( self::class, 'register_elements' ), 20 );
	}

	/**
	 * `wee_builder_register_elements`: the theme-builder elements.
	 *
	 * @param mixed $registry Core registry.
	 */
	public static function register_elements( mixed $registry ): void {
		if ( ! $registry instanceof \WeeBuilder\Elements\Registry ) {
			return;
		}

		foreach ( array(
			new Elements\PostTitle(),
			new Elements\PostContent(),
			new Elements\FeaturedImage(),
			new Elements\PostMeta(),
			new Elements\AuthorBox(), // wee-patch-869
			new Elements\PostToc(), // wee-patch-876
			new Elements\PostComments(),
			new Elements\PostNavigation(),
			new Elements\ArchiveTitle(),
			new Elements\Breadcrumbs(),
			new Elements\LoopGrid(),
		) as $element ) {
			$registry->register( $element );
		}

		foreach ( Elements\Wp\Set::all() as $element ) { // wee-patch-877
			$registry->register( $element );
		}
	}

	/**
	 * `wee_builder_tier` filter.
	 *
	 * @param mixed $tier Tier so far.
	 */
	public static function tier( mixed $tier ): string {
		unset( $tier );

		return Licensing\License::allows_pro() ? 'pro' : 'free';
	}
}
