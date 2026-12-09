=== Tuckaway – Hide Title, Featured Image & Post Meta ===
Contributors: bigpoppadev
Tags: hide title, featured image, post meta, author, page title
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide the title, featured image, or author and date on any single post or page. One checkbox each.

== Description ==

Some pages look better without their title. Some posts need a featured image for the blog list and for sharing, but not at the top of the post itself. Tuckaway adds three checkboxes to the editor so you can decide page by page:

* Hide the title
* Hide the featured image
* Hide the author and date

The choice applies only where that post or page is viewed on its own. Blog lists, archives, search results, menus and widgets are not changed.

= What stays the same =

* The title in the browser tab, in menus and in search results.
* The featured image in blog lists and archives, and in the social sharing tags that SEO plugins print in the page head.
* Every other post and page.

= Works with classic and block themes =

In block themes, Tuckaway skips the Title, Featured Image, Date and Author blocks for that page. In classic themes it removes the title and featured image from the output, and hides the author and date line with a small piece of CSS that only loads on that page.

= Moving from an older plugin =

If you used Title Remover, Hide Title or Hide Featured Image, go to Tools > Tuckaway. Tuckaway can copy the per-page choices those plugins saved, so you do not have to tick every page again. The old settings are left in place.

Tuckaway is not connected to or endorsed by the authors of those plugins.

= No tracking =

Tuckaway makes no outside requests and collects no data.

== Installation ==

1. In your WordPress admin, go to Plugins > Add New and search for Tuckaway. Or upload the plugin zip.
2. Activate the plugin.
3. Edit a post or page. Find the Tuckaway box and tick what you want hidden.
4. Update the page.

In the block editor, the Tuckaway box is in the document sidebar or in the panel under the content, depending on your screen options.

== Frequently Asked Questions ==

= Will hiding the title hurt my SEO? =

The title tag that search engines show in results is not changed. The visible heading at the top of the page is removed, so add your own main heading in the content if the page needs one.

= My theme still shows the title, image or date. What can I do? =

Themes do not all use the same markup. Go to Tools > Tuckaway and add the CSS selector for the part that still shows under Extra selectors. Your theme's support team can tell you the selector if you are not sure.

= Is the author and date removed from the page source? =

In block themes, yes. In classic themes they are hidden with CSS, so they are still in the page source.

= Some themes show the author, date and categories on one line. What happens then? =

When that line sits in the post header, Tuckaway hides the whole line.

= Does it work with page builders? =

Tuckaway works on titles, images and meta that your theme prints. If a page builder draws its own title or image, use the builder's own setting for that element.

= Does it work on custom post types? =

Yes, on any public post type. Developers can change the list with the `tuckaway_post_types` filter.

= What happens to my settings if I delete the plugin? =

Deactivating keeps your settings. Deleting the plugin removes them.

== Screenshots ==

1. The Tuckaway box in the editor sidebar.
2. Tools > Tuckaway: copy settings from an older plugin, or add extra selectors for your theme.
3. The Pages list shows what is hidden on each page.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
