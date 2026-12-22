=== Wee-Builder Pro ===
Contributors: cygnusorbit
Requires at least: 7.0
Tested up to: 7.0
Requires PHP: 8.1
Stable tag: 1.0.6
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

= 1.0.6 =
* Editing a page's Single template from the admin bar now previews that page, not the newest blog post.
* Edit with Wee-Builder on the post lists and the edit screen opens the Single template (previewing that post) when the post has no layout of its own, as the admin bar does.
* The same link now finds the product Single template for WooCommerce products.
* Clone Engine: copy a site into an editable kit and draft page from one call. A headless browser captures it, then the engine builds, measures and corrects the draft until it stops improving, checks it against quality gates (capture completeness, Wee-Builder elements only) and returns a report. Settings and runs are also available to AI through abilities.
* Demo scopes: a kit can run as its own demo at its own address (for example /demo-1/) with its own header, footer, templates, front page and colours, while the default kit keeps working at the root.
* Templates page follows Avada's Prebuilt Websites layout.
* Form Entries, Performance Wizard and Setup Wizard screens.
* Clone Engine also compares screenshots of the source and the draft, and carries icons, fonts, grids, button sizes and per-width columns into the clone.
* Studio rebuilt as a gallery with filters.
* Templates: Preview dialog with required plugins, pages and import options.
* New screens: Off Canvas, Icons, Forms, Sliders and Library (create, edit, clone, trash; Icomoon icon sets).
* Lattice lineup cards.
* Clone Engine draft page shows the clone's own header and footer (limited to that page, removed when it is trashed), dismisses popups before screenshots, and hides the admin bar on its own requests.
* Clone Engine: a flex box with no recorded direction is a row, stacked boxes that overlap by a few pixels are no longer rebuilt as a row, and a box with negative side margins gets a matching width.

= 1.0.5 =
* Internal: the Search widget test now declares HTML5 markup support. No change for visitors.

= 1.0.4 =
* Recon to kit: converts a captured page into a kit built only from Wee-Builder elements (recon-to-kit ability), with tablet and mobile styles.
* Recon: correct column widths with row gaps, tick-plus-text rows, sideways sliders, hoisted list gaps and margins, and images that keep their size and ratio per width.

= 1.0.3 =
* Kit switcher: several kits can be imported side by side; one is live, the others are parked as drafts. New ability switch-kit and an inactive option on import-kit.
* Templates screen: Live badge and a Live kit toggle on every imported kit, plus Keep the current kit live on import.
* Pop kit: home slider built from builder settings (no custom classes), review cards wrap on narrow widths.

= 1.0.2 =
* Pop starter kit rebuilt from Wee-Builder elements only: every value is editable in the builder.
* Kit icons use the new solid and duotone variants.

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
