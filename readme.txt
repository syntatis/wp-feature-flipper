=== Feature Flipper ===

Contributors: tfirdaus
Tags: mcp, tweaks, comments, admin, security
Requires at least: 6.6
Tested up to: 7.2
Stable tag: 3.0.0
Requires PHP: 7.4
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Disable Comments, Gutenberg, Emojis, and other features you might not need in WordPress®. Now, with MCP support

== Description ==

This plugin gives you the ability to manage core WordPress features like Comments, the Block Editor (Gutenberg), Emojis, XML-RPC, Feeds, Updates, Automatic Updates, Cron, Heartbeat, and more. If you don't need certain features, you can easily toggle them off or customize their behavior.

It also includes additional utility features, like showing your site's environment type in the admin bar, customizing the admin bar items, or using random URLs for media pages, which you can enable or disable as needed.

When the [WordPress Abilities API](https://developer.wordpress.org/apis/abilities-api/) is available, the plugin registers abilities for listing, inspecting, and updating its features. These abilities can be used with the [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/) so MCP-compatible AI assistants can manage supported settings when the connected user has the permissions and capabilities.

### Features

This plugin organizes these settings into sections so you can quickly find and manage what you need:

#### General

Tweak key WordPress features to fit your needs:

* **Block Editor**: Prefer the Classic Editor? Disable the Block Editor for all or specific post types.
* **Block-based Widgets**: Turn off the "Block Widgets Editor".
* **Comments**: Disable comments and remove related elements in the admin area.
* **Revisions**: Disable or limit the number of post revisions to save to improve performance.
* **Post Embed**: Stop other sites from embedding your post content.
* **Self-ping**: Prevent pingbacks to your own site.
* **Feeds**: Disable RSS feeds if you don't need them.
* **Trash Retention**: Set how long deleted posts and comments stay in the Trash before they are permanently deleted, or disable the Trash entirely.
* **Autosave**: Disable autosave or change how frequently WordPress automatically saves post and page edits.

#### Admin

Customize your admin experience:

* **Dashboard Widgets**: Remove unwanted or all dashboard widgets.
* **Footer Text**: Get rid of the <q>Thank you for creating with WordPress</q> footer text.
* **Update Nags**: Hide update notices for WordPress, plugins, and themes.
* **View Transitions**: Disable the animated page transitions introduced in WordPress 7.0 in the admin area.
* **Admin Bar**: Remove the admin bar on your site's front end.
* **Howdy Text**: Replace the <q>Howdy</q> greeting in the admin bar.
* **Environment Type**: Display site's environment type (e.g. Development, Staging, Production) in the admin bar.

#### Media

Adjust media-related settings:

* **Attachment Page**: Disable attachment pages or re-enable them on WordPress 6.4+.
* **Attachment Slug**: Use random URLs for media pages to avoid slug conflicts.
* **Infinite Scroll**: Restore infinite scroll in the Media Library.
* **Big Image Size**: Prevent WordPress to scale down big images.
* **Image Quality**: Adjust the quality of uploaded images (JPEG only).

#### Site

Control access and assets on your site:

* **Search**: Prevent use from using search on your site to find posts, pages, and other content.
* **Sitemap**: Disable built-in XML sitemaps in WordPress.

Unload some of the assets that are not always necessary for your site:

* **Emojis**: Improve performance by removing emoji scripts and styles.
* **Script Version**: Remove version query strings from scripts and styles URLs.
* **jQuery Migrate**: Disable jQuery Migrate if it’s not needed.
* **Lazy Loading**: Configure native lazy loading for images and iframes, and how many media load eagerly.

Clean-up some unused metadata from your site:

* **RSD Link**: Remove the Really Simple Discovery (RSD) tag.
* **Generator Meta Tag**: Remove the WordPress version meta tag.
* **Shortlink**: Remove the shortlink meta tag.

#### Security

Improve your site's security by disabling or limiting access to certain features:

* **File Edit**: Disable the built-in file editor for themes and plugins.
* **XML-RPC**: Disable the XML-RPC endpoint.
* **API Authentication**: Require authentication for all REST API requests.
* **External HTTP Requests**: Allow or block outbound HTTP requests and specify the hosts that remain accessible.

Manage passwords policy on the site:

* **Reset Password**: Prevent users from resetting their passwords.
* **Application Passwords**: Disable Application Passwords and remove related UI elements.

#### Advanced

For advanced users, you may configure these following features, but do it carefully:

* **Mailing**: Prevent WordPress to send outgoing mail.
* **Updates**: Enable or disable updates for WordPress, plugins, and themes.
* **Cron**: Disable WP-Cron and use a real cron job.
* **Heartbeat**: Adjust or disable the Heartbeat API to reduce resource usage.

### MCP

When the WordPress Abilities API is available, the plugin registers abilities that can be used with the official [WordPress MCP Adapter](https://wordpress.org/plugins/mcp-adapter/), so MCP-compatible AI assistants can inspect and manage the plugin settings:

* `syntatis-feature-flipper/list`: Lists the features with their state, supported options, and whether they can be modified.
* `syntatis-feature-flipper/get`: Retrieves the current configuration of a feature, including its options, defaults, and locked state.
* `syntatis-feature-flipper/update`: Updates one or more options of a feature, including enabling or disabling it.

Using the abilities requires the `manage_options` capability. Options defined by a constant remain read-only, and attempts to change them return an error. The MCP Adapter is optional; the plugin continues to work normally when the adapter is not installed or the Abilities API is unavailable.

== Installation ==

= Installation from within WordPress =

1. Visit **Plugins › Add New**.
2. Search for **Feature Flipper**.
3. Install and activate the **Feature Flipper** plugin.

= Manual upload =

1. Upload the entire `syntatis-feature-flipper` folder to the `/wp-content/plugins/` directory.
2. Visit **Plugins**.
3. Activate the **Feature Flipper** plugin.

Learn more [about installing plugins](https://wordpress.org/documentation/article/manage-plugins/#installing-plugins).

== Frequently Asked Questions ==

= Is this plugin compatible with WordPress Multisite? =

Not yet, but it's on the plan!

= How do I configure the features from wp-config.php? =

Define the `SYNTATIS_FEATURE_FLIPPER` constant in `wp-config.php` with the options to set, for example `define('SYNTATIS_FEATURE_FLIPPER', ['comments' => ['enabled' => false], 'autosave' => ['enabled' => true, 'interval' => 120], 'trash_retention' => 14]);`.

Values defined this way take precedence over the settings page, and the affected controls are shown as locked. The WordPress constants `AUTOSAVE_INTERVAL`, `EMPTY_TRASH_DAYS`, and `WP_HTTP_BLOCK_EXTERNAL` are respected as well.

= How can I report security bugs? =

You can report security bugs through the Patchstack Vulnerability Disclosure Program. The Patchstack team help validate, triage and handle any security vulnerabilities. [Report a security vulnerability](https://patchstack.com/database/wordpress/plugin/syntatis-feature-flipper/vdp).

== Screenshots ==

1. The "General" section provides an easy way to enable and disable core features in like the Block Editor, Block-based Widgets, Comments, etc.
2. The "Admin" section allows you to manage features that are in the admin area, like the Admin Bar, Dashboard Widgets, etc.
3. In "Media" section, you can manage the Media Library as well as how the media upload is handled.
4. The "Site" section lets you manage search, sitemap, lazy loading, and other assets that are not always necessary for your site.
5. Hardening your site? The "Security" section provides an easy way to disable some features that could be a security risk.
6. And more...

== Changelog ==

= 3.0.0 =

* Added abilities for MCP clients to list, inspect, and update features.
* Added External HTTP Requests controls to block outbound requests while allowing specific hosts.
* Added controls for native lazy loading, autosave, Trash retention, the Big Image threshold, and admin View Transitions.
* Added the `SYNTATIS_FEATURE_FLIPPER` constant to configure features from `wp-config.php`.
* Improved the Revisions option with a single maximum value, and migrated the legacy setting on update.
* Fixed automatic updates, comment REST routes for product reviews, and sitemap compatibility with third-party plugins.
* Improved validation of filtered values, settings UI, and code quality.
* Improved compatibility with WordPress 7.2; minimum supported version is now 6.6.

= 2.2.0 =

* Improved compatibility with WordPress 7.1.

= 2.1.0 =

* Tested compatibility for WordPress 7.0.
* Improved input sanitization for option values.
* Various code quality and static analysis improvements.

= 2.0.0 =

* Refocusing plugin features to handle WordPress core features only, instead of adding new ones.
* Fix UI compatibility issues on WordPress 6.4.
* Bumped minimum WordPress compatibility to 6.4.
* Tested compatibility for WordPress 6.8.
* Various performance optimizations.
