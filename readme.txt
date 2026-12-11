=== Wee-Builder Pro ===
Contributors: cygnusorbit
Requires at least: 7.0
Tested up to: 7.0
Requires PHP: 8.1
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Pro add-on for Wee-Builder: theme builder (header and footer templates with display conditions) and more.

== Description ==

Pro add-on for Wee-Builder: theme builder (header and footer templates with display conditions) and more.

Wee-Builder Pro is part of the WeellooW family: WeellooW (theme), Wee-Builder (builder), Wee-Builder Pro, Wee-Core and Wee-White-Label.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate it in the WordPress admin.

== Changelog ==

= 1.0.1 =
* Builder elements wiring

= 1.0.0 =
* First Version.
* Theme Builder: header and footer templates with display conditions, plus an admin screen to manage them.
* Page templates for single posts, archives, search results, 404 pages and loop items.
* Display conditions with a picker for post types, roles, terms and specific authors (`author_id` rule), backed by a lookup REST endpoint.
* Theme elements: Post Title, Post Content, Post Meta, Featured Image, Archive Title and Breadcrumbs.
* Loop Grid element.
* 19 dynamic tags that bind to any supported field in the editor.
* Classic (non-block) theme support for header and footer parts.
* Requires Wee-Builder; shows a notice and stays inactive when Wee-Builder or PHP 8.1 is missing.
* PHPUnit tests, including REST saving.
