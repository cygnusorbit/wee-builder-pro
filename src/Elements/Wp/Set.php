<?php
/**
 * The WordPress element set (registered by Plugin::register_elements). wee-patch-877.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\Elements\Wp;

defined( 'ABSPATH' ) || exit;

final class Set {

	/**
	 * @return array<int,\WeeBuilder\Elements\Element>
	 */
	public static function all(): array {
		return array(
			new WpPages(),
			new WpArchives(),
			new WpCategories(),
			new WpRecentPosts(),
			new WpRecentComments(),
			new WpCalendar(),
			new WpMeta(),
			new WpRss(),
			new WpCustomHtml(),
			new WpSidebar(),
			new WpBlock(),
			new WpWidget(), // wee-patch-879
		);
	}
}
