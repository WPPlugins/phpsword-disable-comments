=== Pk Disable Comments ===
Contributors: phpsword
Donate link: https://pkplugins.com/wordress-disable-comments/
Tags: disable comments, remove comments, turn off comments, pingbacks, trackbacks
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Completely disable comments, trackbacks, and pingbacks across your WordPress website or selectively for specific post types.

== Description ==

[Pk Disable Comments](https://pkplugins.com/wordress-disable-comments/ "Pk Disable Comments WordPress plugin") (formerly PhpSword Disable Comments) is a fast, lightweight WordPress plugin that lets you completely disable comments across your entire website or turn them off selectively for specific post types such as posts, pages, media attachments, or custom post types.

You can also disable trackbacks and pingbacks globally or per post type to eliminate pingback spam and strengthen your site against XML-RPC pingback abuse.

Designed for speed, security, and modern WordPress versions (including Block Themes and Full Site Editing), Pk Disable Comments registers only the hooks required for your active settings, performs zero database writes on front-end page loads, and loads no front-end CSS or JavaScript.

= Key Features =

* **Disable Comments Everywhere:** Shut down comments across your entire website with one setting — closes comments on all existing and future content, hides comment forms and core comment blocks, removes the Comments admin menu, toolbar icon, dashboard widget, and legacy Recent Comments widget, disables comment feeds, and removes comments REST API endpoints.
* **Custom Post Type Control:** Keep comments open on blog posts while disabling them on pages, media attachments, or any custom post type.
* **Trackbacks & Pingbacks Protection:** Independently enable or disable trackbacks and pingbacks globally or by post type. When disabled globally, the plugin removes the `X-Pingback` HTTP header, disables XML-RPC pingback methods, and blocks self-pings.
* **Direct Submission Blocking:** Prevents spam bots from bypassing your theme by blocking direct `wp-comments-post.php` and REST API comment submissions on disabled content.
* **Fast & Lightweight:** Zero front-end CSS/JS overhead, zero jQuery dependencies, and zero database writes on front-end visits.
* **Clean Tabbed Admin Panel:** Simple interface with dedicated **Plugin Settings**, **Documentation**, and **More Plugins** tabs.
* **WordPress 7.2 & PHP 8.x Compatible:** Fully refactored for WordPress 7.2, Block Themes, and PHP 7.4–8.x, with automatic settings migration for existing v1.x users.

= More Information and Support =

* Official homepage of [Pk Disable Comments](https://pkplugins.com/wordress-disable-comments/ "Pk Disable Comments WordPress plugin")
* Browse more [Free WordPress Plugins by Pradnyankur Nikam](https://profiles.wordpress.org/phpsword/ "WordPress plugins by Pradnyankur Nikam")
* Visit [pkplugins.com](https://pkplugins.com/ "Free WordPress plugins by pkplugins.com") for documentation, updates, and support

== Installation ==

Follow either method below to install and configure Pk Disable Comments on your WordPress website.

= Install from the WordPress Admin Panel =

1. Log in to your WordPress admin dashboard and go to **Plugins > Add New**.
2. Search for **Pk Disable Comments**.
3. Locate **Pk Disable Comments** by Pradnyankur Nikam and click **Install Now**.
4. Click **Activate** once installation completes.
5. Open **Pk Disable Comments** in the left admin menu (or click the **Settings** link on the Plugins screen) to configure your comment, trackback, and pingback preferences.

= Manual Installation =

1. Download the plugin ZIP file (`phpsword-disable-comments.zip`) from the [Pk Disable Comments plugin page](https://pkplugins.com/wordress-disable-comments/ "Download Pk Disable Comments").
2. In your WordPress admin dashboard, go to **Plugins > Add New > Upload Plugin**, select `phpsword-disable-comments.zip`, and click **Install Now**.
3. Alternatively, extract the ZIP file and upload the `phpsword-disable-comments` folder to your site's `wp-content/plugins/` directory via FTP or your hosting file manager.
4. Go to **Plugins > Installed Plugins** and activate **Pk Disable Comments**.
5. Open **Pk Disable Comments** in the admin sidebar to choose whether to disable comments and trackbacks/pingbacks globally or for specific post types.

== Frequently Asked Questions ==

= How do I disable comments across my entire WordPress website? =

After activating the plugin, go to **Pk Disable Comments** in the WordPress admin sidebar. Under **Comments Option**, choose **Disable Comments Everywhere** and click **Save Settings**. Comments, comment menus, widgets, comment blocks, comment feeds, and comments REST API endpoints will be turned off across your site.

= Can I turn off comments only for specific post types? =

Yes. Under **Comments Option**, select **Custom Comments Setting**, check the post types where you want comments disabled (such as Pages or Media), and click **Save Settings**. Comments will be disabled on the selected post types while remaining available on unchecked post types.

= Does this plugin work with WordPress Block Themes and the Block Editor? =

Yes. Version 2.0 removes comment and trackback support from post types (hiding Discussion panels in both the Block Editor and Classic Editor) and suppresses core comment blocks in Block Themes when comments are globally disabled.

= Can I disable trackbacks and pingbacks without disabling regular comments? =

Yes. Trackbacks and pingbacks have their own independent setting. You can disable them globally (which also removes the `X-Pingback` header, disables XML-RPC pingbacks, and stops self-pings) or only for specific post types.

= Will upgrading from PhpSword Disable Comments v1.x preserve my existing settings? =

Yes. Version 2.0 automatically migrates your previously saved v1.x settings on activation or first load with no manual reconfiguration required.

= Does uninstalling the plugin clean up its data? =

Yes. When you delete Pk Disable Comments through WordPress, its saved plugin options are automatically removed from the database.

== Screenshots ==

1. Pk Disable Comments settings page with global and per-post-type options for comments, trackbacks, and pingbacks.

== Changelog ==

= 2.1 =
* Renamed the "More Info" admin tab to "More Plugins" and upgraded it to load the Pk Plugins directory dynamically via API with 12-hour transient caching.
* Added responsive plugin cards with featured image hover effects, interactive JavaScript "Learn More" button effects, conditional asset loading, and automatic exclusion of the active plugin.

= 2.0 =
* Rebranded plugin from "PhpSword Disable Comments" to "Pk Disable Comments" and updated the official plugin URL.
* Added a clean tabbed admin panel with **Plugin Settings**, **Documentation**, and **More Plugins** tabs, plus a quick **Settings** link on the Plugins screen.
* Upgraded full compatibility for WordPress 7.2, Block Themes (core comment blocks), and PHP 7.4–8.x (fixed legacy PHP 4 constructors and static method calls).
* Hardened security with CSRF nonces, `manage_options` capability checks, strict input sanitization, post-type allowlists, output escaping, and prepared SQL queries (`$wpdb->prepare()`).
* Improved performance by removing front-end database writes (`dbDelta()` on `get_header`), conditionally registering hooks only when active, short-circuiting admin comment counts when disabled, and loading zero jQuery or front-end assets.
* Added comprehensive protection when comments or pings are disabled: blocks direct `wp-comments-post.php` requests, disables comment feeds and REST API comment endpoints, removes the `X-Pingback` header, disables XML-RPC pingback methods, and blocks self-pings.
* Added automatic settings migration from v1.x and clean data removal via `uninstall.php`.

= 1.1 =
* Added administrator menu dashicon for WordPress version 3.9 and later.

= 1.0 =
* Initial release of the plugin.

== Upgrade Notice ==

= 2.1 =
Adds the new API-powered "More Plugins" card showcase tab in the plugin admin panel with conditional asset loading and transient caching.

= 2.0 =
Major update: rebranded to Pk Disable Comments with WordPress 7.2 & PHP 8.x compatibility, tabbed admin UI (Plugin Settings, Documentation, More Plugins), major security and performance improvements, Block Theme/REST API/XML-RPC protection, and automatic migration of v1.x settings.

= 1.0 =
Initial release of the plugin.

== Support and License ==

* If you find Pk Disable Comments useful, please leave a rating and review to help other WordPress users.
* Report bugs, request features, or browse documentation at [pkplugins.com](https://pkplugins.com/wordress-disable-comments/ "Pk Disable Comments at pkplugins.com").
* Licensed under the GPLv3 or later. You may use this plugin freely on personal or commercial websites.
