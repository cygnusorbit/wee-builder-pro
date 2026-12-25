<?php
/**
 * Demos and starter sites (Pro).
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Demos;

defined( 'ABSPATH' ) || exit;

final class Module {

	public static function hooks(): void {
		// Kit sections show in the editor's template library (REST and admin).
		add_filter( 'wee_builder_starter_templates', array( Kits::class, 'starters' ) );

		// Items: a general content type that kits can fill with sample records.
		Items::hooks();

		Preview::hooks(); // wee-patch-1208

		if ( is_admin() ) {
			Page::hooks();
			LibraryParts::hooks(); // wee-patch-1243
			\WeeBuilderPro\Studio\Studio::hooks();
		}
	}
}
