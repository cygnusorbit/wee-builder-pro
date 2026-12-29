=== Wee-Builder Pro ===
Contributors: 1hotdesigns
Requires at least: 7.0
Tested up to: 7.0
Requires PHP: 8.1
Stable tag: 1.0.16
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

= 1.0.16 =
* Add to Cart: for products with options, the quantity box and the button sit on one row.
* Author is now 1HotDesigns (1hotdesigns.com) in the plugin header and the readme.
* Checkout: the card payment box follows the site colours, so its labels can be read on dark sites.
* Loop Grid: new Columns on tablet and Columns on mobile settings in Layout and paging; empty keeps the current layout.

= 1.0.15 =
* Loop Grid: the title follows the item's Highlighted Words and Highlight Color.
* Loop Grid: the Logo Image and Background Image now follow the rounded corners of the card tile.
* Editor: the settings of Product Loop, Loop Grid, Popup, Post Meta, Post Content, Table of Contents, Form, Slider, Categories, Meta, RSS, Pages and Archives are arranged in groups, with shorter labels and short help lines.
* Editor: the look settings of Post Content and Table of Contents are on the Style tab.

= 1.0.14 =
* Off Canvas: page output is held back only when an Off Canvas item is published.
* Fixed: the Off Canvas close icon was invisible on a light panel when the site text colour is light.
* Off Canvas now works on the site: popups and sliding bars with their settings (general, design, overlay, close, animation, conditions, triggers, rules), Off Canvas links and a menu item.
* Theme template settings: each display condition has [-] and [+] buttons.
* Theme template settings: all display conditions are listed, so saving keeps them.
* Layout Sections: "Settings" opens in a popup.
* Layout Sections: type tabs and pagination, 20 per page.
* Lattice kit: the header bar no longer gets a gap above and below its buttons.
* Loop Grid: the Logo Image set in Page Options now shows on cards whose tile has its own colour.

= 1.0.13 =
* Editor: "Add to cart" in shop layouts and cards is styled as a button, as on the shop page.
* Editor: a dynamic image with no picture (for example a post without a featured image) now takes no space, as on the live page.
* Editor: a card (loop item) layout now opens inside the page whose Loop Grid shows it, as one card at its real width with that grid's content.
* Editor: Cart, Checkout and My Account show the real screens.
* Editor: Add to Cart shows the real quantity field and button.
* Editor: each theme layout opens inside a page that uses it.
* Editor: the header and footer layouts around a page can be opened from the page's editor.

= 1.0.12 =
* Look settings of the Pro elements are on the Style tab.

= 1.0.11 =
* Extra featured images show as a slideshow in the Featured Image element on a single post, page or project; grid cards keep the main image.
* "View" in a shared template opens the item you came from; a new or empty draft is edited as itself.
* A never-saved item is no longer remembered as a template preview.
* The WeellooW dashboard shows a registration card under the Hello box: status, masked licence key, Unregister or Register, and How To.
* The registration card says "No key needed on this site" when licensing is off.
* Registration card: one box around the key in day mode.
* Custom icon sets can be picked in the builder ("More Icon" tabs) and show on the page.
* Loop Grid cards use the item's Page Options > Loop Grid color, logo and background image when set.
* Layout sections keep the block template's header and footer on classic themes that use the template canvas (patch 1290).

= 1.0.10 =
* Sliders screens: boxed table, full-size fields, slider search, item count and bulk actions under the tables (patch 1244).
* Sliders screen: the Add Slider form opens from a + button (patch 1248).
* Sliders show on the site with the [wee_slider name="slug"] shortcode: image and video slides, arrows, pagination, autoplay, fade or slide; the Sliders list has a Copy button (patch 1249).
* Sliders screens: stacked sort arrows, size arrows and a full-size Add New Slide button (patches 1245, 1246).
* Importing a website also adds its sections, header, footer and body templates to the Library, and removing it removes them. Clone drafts are no longer listed on the Templates page (patch 1243).
* The Trash link in list screens is red (patch 1242).
* Library screen: type filters, bulk actions, Title and Date sorting, type badges and a Trash view. Templates and Containers are the editor's saved templates, so what you save in the editor is listed there (patch 1241).
* Setup Wizard shows no Open Options button without the WeellooW theme (patch 1500).
* Layouts and Layout Sections screens with a Global Layout, layout cards, section slots, conditions and drag order; new Page Title Bar section (patch 1209).
* Layout Sections list has row selection and bulk Move to Trash; layout names are readable (patch 1210).
* Exit in the editor returns to Off Canvas, Forms, Sliders, Library or Layout Sections (patch 1232).
* Sliders screen with sliders, slider settings, Slides list and Slide Options. (patch 1235).
* Export / Import Sliders: zip with sliders, slides and their media (patch 1239).
* Layout Sections row switches stay on when clicked (patch 1211).
* Layout card height and notice position (patch 1212).
* Save Layout Order button size (patch 1213).
* Layout Section Builder has its own icon in the header drop down (patch 1215).
* The three steps card on the Layouts screens can no longer be closed (patch 1217).
* Off Canvas list has row selection, bulk Move to Trash, title sorting, a Conditions column and actions on hover; the collection screens are as wide as the header (patches 1218-1226).
* The Off Canvas and Layout Sections lists select rows with checkboxes (patches 1227-1229).
* Custom Icons list with CSS Prefix column, and an Edit Icon Set screen that takes an Icomoon zip (patches 1230, 1231).
* Templates: the kit file button reads Import (patch 1207).
* Templates: each card shows the real design, as a picture or as the page itself for your own kits (patch 1208).

= 1.0.9 =
* Kit files carry pictures, menus, display rules, priority, status, page addresses and theme options, and Import applies the file in one step (patch 1205).

= 1.0.8 =
* The Templates screen and the kit abilities call the kit used on the main address the "Default kit" (was "Live kit"), the same word as the Demos screen. Only the wording changed.
* Demo scopes: links to a page of the site (`/about`), the page links of Posts Grid and the Shop sorting form keep the demo prefix inside a demo (`/pop/about`).
* Clone Engine keeps the colour and bold weight of links inside a text (Text setting "Link colour" and a <strong> wrapper), so inline links no longer fall back to the theme link style.
* Demo scopes: a demo's kit sets its Theme Options and colours only inside that demo. Making a kit a demo takes back what its import had written site-wide (only fields still at the kit's value), and importing a kit that is already a demo no longer writes them site-wide.

= 1.0.7 =
* Clone Engine: when the source page's main area clips sideways, the sections taken out of it keep that clip in the same views.
* Clone Engine: a padded, centred wrapper around a row with negative side margins stays a box of its own, so the row no longer sticks out of the page.
* Clone Engine: a box that clips its overflow sideways keeps the clip, so decorative rows that stick out of it no longer widen the page.
* Clone Engine: the nesting budget follows the builder's 14 levels (was 12), so boxes nested 11 or 12 deep keep their layout instead of being flattened.
* Clone Engine: a small square filled or bordered box that only holds an icon (a step badge) keeps its width and height.
* Clone Engine: a box whose children are all absolutely positioned (an image slider) keeps its measured height instead of collapsing.
* Clone Engine: container items of a column that is a flex row (a list of stats) take their content's width instead of the full row.
* Clone Engine: a styled box one level past the nesting budget whose only content is absolute overlays keeps its background, radius and height instead of being flattened.
* Clone Engine: a box that held a video, canvas or iframe keeps that element's height, so demo panels no longer collapse to zero.
* Clone Engine: a section that holds decorative layers sticking out of it clips them (overflow hidden), so the clone no longer scrolls sideways.
* Clone Engine: an empty absolutely positioned layer (grid, glow, backdrop) is cloned as an absolute layer inside its positioned parent instead of an in-flow box, so it no longer adds its height to the section.
* Clone Engine: an empty absolutely positioned or fixed layer (backdrop, glow) no longer keeps a height of its own in the capture.
* Clone Engine: a box hidden or changed at tablet but matching desktop again at mobile now says so for mobile (tablet rules no longer leak down).
* Clone Engine: the top and bottom margin of a dissolved wrapper box is handed to its first and last element per view, so tablet and mobile spacing matches the source.
* Clone Engine: a text + icon row rebuilt as a link button keeps its own font size, line height, margin and gap at tablet and mobile.
* Clone Engine: a one-line row kept on one line at desktop still wraps at tablet and mobile when its own capture wraps there.
* Clone Engine: a box whose only children are empty boxes keeps its captured height per view (icon-style buttons around a masked logo no longer collapse).
* Clone Engine: an empty box that gets its size from its own CSS (a masked logo, a fixed-height spacer) keeps that height instead of collapsing to zero.
* Clone Engine: a desktop element that is missing from the tablet or mobile capture is hidden at that width, and an element that only a tablet or mobile capture has (a separate responsive version of a sidebar or menu) is built and shown at those widths only.
* Clone Engine: a position, offset or overflow that exists on desktop and is gone at tablet or mobile is reset for that view (an absolutely placed sidebar list no longer collapses its column).
* Clone Engine: a one-line wrapping row whose rounded column widths add up to more than 100% (six sixths) keeps its items on one line instead of wrapping the last one.
* Clone Engine: a flex item pushed to the end of its row by `margin-left:auto` keeps `auto` instead of a fixed pixel margin, so the item no longer wraps once the siblings are snapped to columns.
* Clone Engine keeps the text of list items whose bullet icon is positioned outside the item (pricing feature lists were coming out empty).
* Clone Engine capture keeps the height of grid cells sized by aspect-ratio (icon grids came out too short).
* Clone Engine capture ignores a bottom margin that is flush with its parent and takes no space in the source (cards were rebuilt 32 px too tall).
* Clone Engine capture no longer drops plain text nodes (a stray `if` had split the element-kind chain in the page extractor).
* Clone Engine keeps one-line labels in icon + text rows on one line (white-space: nowrap).
* Clone Engine keeps a one-line icon + text row on one line (no flex-wrap), so rebuilt rows do not grow taller than the source.
* Clone Engine's gutter wrapper check also holds per view and with a full-width cap.
* Clone Engine keeps the width of a box centred with auto margins (it was filling its parent).
* Clone Engine keeps an empty illustration column in a flex or grid row as a spacer, so the content beside it stays in its half of the row.
* Clone Engine drops a gutter wrapper (equal side padding and negative margin) that holds one box, saving nesting levels so deep boxes keep their fill, padding and radius.
* Clone Engine copies white-space and overflow-wrap of text, so code lines wrap like the source.
* Clone Engine keeps bordered or filled form fields (an input with an icon): as a box, or past the nesting limit as one styled button with the field's border, fill, size and icon.
* Clone Engine rebuilds form fields like the source: icon inline, same height and width, and the input's own placeholder text.
* Clone Engine keeps the margin the browser used between block-level siblings and through block wrappers: collapsed margins are no longer added together in the rebuilt page.
* Clone Engine page loads wait for the document to be ready and up to 15 seconds of quiet network, then continue, so sites with constant background requests no longer time out.
* Clone Engine keeps rows of buttons and card rows that fill their row as columns; only centred, wrapping lists of small boxes or text keep their own item widths.
* Clone Engine turns a short link row with an icon into a link-style button at any nesting depth, not only in deep boxes.
* Clone Engine capture keeps the icon of a short link that ends in an icon (such as a "More" link with an arrow) as a link-style button with its icon.
* Clone Engine no longer caps a row that bleeds over its parent's padding at 100% width, so rows with negative side margins keep the source width.
* Clone Engine keeps a centred, wrapping row of small items (a pill list) as a flex flow with each item's own width, instead of snapping the items to column fractions.
* Clone Engine capture treats a bordered link with an icon and a label as a button, so pill links keep their border, padding and icon.
* Clone Engine capture leaves screen-reader-only text out of headings and button labels too, so a heading no longer repeats its hidden label.
* Clone Engine turns a deeply nested link row (text and icon) into a link-style button with the icon, so the icon stays on the text's line; capture keeps the target of a link box.
* Clone Engine capture leaves out screen-reader-only text inside a text (for example a hidden "Link to ..." label), so it no longer shows as an extra visible line.
* Clone Engine keeps the width of a box that sits in a flex row and is much narrower than the row, so it no longer stretches and squeezes the text next to it.
* Clone Engine keeps a centred block at its captured maximum width instead of shrinking it to its content (width 100% with the maximum width).
* Cards in a Loop Grid with the lines style no longer lift on hover, so the accent line on the first row is no longer hidden under the heading above it.
* Clone Engine keeps a row's negative side margins (the bleed over its parent's padding) at tablet and mobile widths, so cards no longer wrap their text more than the source.
* Clone Engine no longer corrects spacing between text boxes that are very different heights in the clone and the source.
* Clone Engine runs list the gaps they corrected with the source and clone values.
* Clone Engine runs list the leaves whose width is far from the source, so a wrongly paired text is easy to see.
* Clone Engine corrections no longer turn a line-height difference between short text lines into extra spacing.
* Lattice header: drop-down links use the reference's muted text colour (Drop-down link color setting on all four menus).
* Clone Engine capture keeps absolutely positioned badges and images inside cards in place, so cards no longer grow taller than the source.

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
