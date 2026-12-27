<?php

declare(strict_types=1);

// If this file is called directly, abort.
if (! defined('ABSPATH')) {
	exit;
}

use SFFV\Codex\Settings\Setting;

/**
 * In WordPress 7.1, the Media Library infinite scroll is back enabled, and
 * allows each user to enable or disable it from their profile settings.
 * The default will now be true on WordPress 7.1 and above, and false
 * on WordPress 7.0 and below.
 *
 * @see https://github.com/WordPress/WordPress/blob/5a57baa3352953e1f9cef97fc480ed14a8135335/wp-includes/media.php#L5043-L5061
 */
$mediaInfiniteScroll = version_compare(wp_get_wp_version(), '7.1', '>=');
$supportsViewTransitions = version_compare(wp_get_wp_version(), '7.0', '>=');

/**
 * Defines the options to be used by the plugin. Aside the name and type,
 * each option may also define some constraints and default. Feel free
 * modify it to suit your needs.
 */
return [
	/**
	 * --------------------------------------------------------
	 * General
	 * --------------------------------------------------------
	 *
	 * Defines the options to manage features grouped in the General section.
	 *
	 * Features in the General section are those that are not specific to
	 * any particular area of the WordPress site. They also generally
	 * are safe to be disabled.
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\General
	 */
	(new Setting('gutenberg', 'boolean'))
		->withDefault(true),
	/**
	 * Since it is too early to determine all the post types registered on the
	 * site, the default value for the `gutenberg_post_types` options will
	 * be provided through the default option filter.
	 *
	 * @see Syntatis\FeatureFlipper\Features\Gutenberg
	 * @see https://developer.wordpress.org/reference/hooks/default_option_option/
	 */
	(new Setting('gutenberg_post_types', 'array'))
		->apiSchema(['items' => ['type' => 'string']]),
	/**
	 * Since it's too early to determine whether the current theme supports the
	 * block-based widgets, the default value for the `block_based_widgets`
	 * options will be provided through the default option filter.
	 *
	 * @see Syntatis\FeatureFlipper\Modules\General
	 * @see https://developer.wordpress.org/reference/hooks/default_option_option/
	 */
	new Setting('block_based_widgets', 'boolean'),
	(new Setting('revisions', 'boolean'))
		->withDefault(defined('WP_POST_REVISIONS') ? (bool) WP_POST_REVISIONS : true),
	/**
	 * The number of revisions to keep per post. A value of -1 (or any value
	 * below 1) keeps WordPress' default behavior of unlimited revisions.
	 *
	 * @see https://developer.wordpress.org/reference/hooks/wp_revisions_to_keep/
	 */
	(new Setting('revisions_max', 'integer'))
		->withDefault(-1)
		->apiSchema(['type' => 'integer', 'minimum' => -1, 'maximum' => 100]),
	(new Setting('self_ping', 'boolean'))
		->withDefault(true),
	(new Setting('post_embed', 'boolean'))
		->withDefault(true),
	(new Setting('comments', 'boolean'))
		->withDefault(true),
	(new Setting('comment_min_length_enabled', 'boolean'))
		->withDefault(false),
	(new Setting('comment_min_length', 'number'))
		->withDefault(10),
	(new Setting('comment_max_length_enabled', 'boolean'))
		->withDefault(false),
	(new Setting('comment_max_length', 'number'))
		->withDefault(100),
	(new Setting('feeds', 'boolean'))
		->withDefault(true),
	(new Setting('trash_retention', 'integer'))
		->withDefault(30)
		->apiSchema(['type' => 'integer', 'minimum' => 0, 'maximum' => 3650]),
	/**
	 * Manage the WordPress autosave feature.
	 *
	 * Autosave is enabled by default and can be switched off entirely. When
	 * enabled, the interval can be customized through the `AUTOSAVE_INTERVAL`
	 * constant.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\Autosave
	 * @see https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#modify-autosave-interval
	 */
	(new Setting('autosave', 'boolean'))
		->withDefault(true),
	(new Setting('autosave_interval', 'integer'))
		->withDefault(60)
		->apiSchema(['type' => 'integer', 'minimum' => 5, 'maximum' => 3600]),

	/**
	 * --------------------------------------------------------
	 * Admin
	 * --------------------------------------------------------
	 *
	 * Defines the options to manage features grouped in the Admin section.
	 *
	 * Features in the Admin section are those that are specific to the
	 * WordPress admin area. Users won't see the changes unless they
	 * have access to the admin area.
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\Admin
	 */
	(new Setting('dashboard_widgets', 'boolean'))
		->withDefault(true),
	(new Setting('dashboard_widgets_enabled', 'array'))
		->apiSchema(['items' => ['type' => 'string']])
		->withDefault(null),
	(new Setting('admin_footer_text', 'boolean'))
		->withDefault(true),
	/**
	 * WordPress 7.0 introduced View Transitions in the admin area, animating
	 * navigation between pages and admin menu dropdowns. The option is only
	 * registered when running WordPress 7.0 or later, where the View
	 * Transitions API is available.
	 *
	 * @see https://core.trac.wordpress.org/ticket/64470
	 */
	...(
		$supportsViewTransitions
			? [(new Setting('admin_view_transitions', 'boolean'))->withDefault(true)]
			: []
	),

	// Admin: Admin Bar.
	(new Setting('admin_bar', 'boolean'))
		->withDefault(true),
	(new Setting('admin_bar_menu', 'array'))
		->apiSchema(['items' => ['type' => 'string']])
		->withDefault(null),
	(new Setting('admin_bar_howdy', 'boolean'))
		->withDefault(true),
	(new Setting('admin_bar_env_type', 'boolean'))
		->withDefault(false),

	/**
	 * --------------------------------------------------------
	 * Media
	 * --------------------------------------------------------
	 *
	 * Defines the options to manage the WordPress Media features.
	 *
	 * These features generally will affect the Media library screen, and how
	 * WordPress will handle the uploaded media files.
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\Media
	 */
	new Setting('attachment_page', 'boolean'),
	(new Setting('attachment_slug', 'boolean'))
		->withDefault(true),
	(new Setting('media_infinite_scroll', 'boolean'))
		->withDefault($mediaInfiniteScroll),
	(new Setting('jpeg_compression', 'boolean'))
		->withDefault(true),
	/**
	 * @see https://developer.wordpress.org/reference/hooks/jpeg_quality/
	 * @see https://github.com/WordPress/wordpress-develop/blob/trunk/src/wp-includes/class-wp-image-editor.php#L24 - Default value.
	 */
	(new Setting('jpeg_compression_quality', 'integer'))
		->withDefault(82),
	/**
	 * Whether WordPress should automatically scale large uploaded images.
	 *
	 * When switched off, WordPress will not scale down images that exceed
	 * the big image size threshold.
	 */
	(new Setting('big_image_size', 'boolean'))
		->withDefault(true),
	/**
	 * The maximum width or height (in pixels) an uploaded image can have
	 * before WordPress scales it down.
	 *
	 * @see https://developer.wordpress.org/reference/hooks/big_image_size_threshold/
	 */
	(new Setting('big_image_size_threshold', 'integer'))
		->withDefault(2560)
		->apiSchema(['minimum' => 1, 'maximum' => 10000]),

	/**
	 * --------------------------------------------------------
	 * Site
	 * --------------------------------------------------------
	 *
	 * Defines the options to manage features affecting the site, in general.
	 *
	 * Features in this section will manage how the site will handle scripts, styles,
	 * content, and anything in between that's rendered on the site page.
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\Site
	 */
	(new Setting('sitemap', 'boolean'))
		->withDefault(true),
	(new Setting('public_search', 'boolean'))
		->withDefault(true),
	// Site: Assets.
	(new Setting('emojis', 'boolean'))
		->withDefault(true),
	(new Setting('scripts_version', 'boolean'))
		->withDefault(true),
	(new Setting('jquery_migrate', 'boolean'))
		->withDefault(true),

	// Site: Lazy Loading.
	/**
	 * Whether WordPress should add the `loading="lazy"` attribute to the
	 * images and iframes it renders.
	 *
	 * Lazy loading is enabled by default. The `lazy_loading_images` and
	 * `lazy_loading_iframes` options can disable the attribute for each
	 * element type individually.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\LazyLoading
	 */
	(new Setting('lazy_loading', 'boolean'))
		->withDefault(true),
	(new Setting('lazy_loading_images', 'boolean'))
		->withDefault(true),
	(new Setting('lazy_loading_iframes', 'boolean'))
		->withDefault(true),
	/**
	 * Whether the number of content media elements loaded eagerly should
	 * be customized.
	 *
	 * When switched off, WordPress's own heuristics apply. Starting in
	 * WordPress 6.3, the first 3 content media elements are loaded eagerly
	 * by default.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\LazyLoading
	 */
	(new Setting('lazy_loading_threshold_enabled', 'boolean'))
		->withDefault(false),
	/**
	 * The number of first content media elements to load eagerly.
	 *
	 * A value of 0 loads every content media element lazily. The value only
	 * applies when `lazy_loading_threshold_enabled` is on.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\LazyLoading
	 */
	(new Setting('lazy_loading_threshold', 'integer'))
		->withDefault(3)
		->apiSchema(['type' => 'integer', 'minimum' => 0, 'maximum' => 100]),

	// Site: Metadata.
	(new Setting('rsd_link', 'boolean'))
		->withDefault(true),
	(new Setting('generator_tag', 'boolean'))
		->withDefault(true),
	(new Setting('shortlink', 'boolean'))
		->withDefault(true),

	/**
	 * --------------------------------------------------------
	 * Security
	 * --------------------------------------------------------
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\Security
	 */
	(new Setting('password_reset', 'boolean'))
		->withDefault(true),
	(new Setting('xmlrpc', 'boolean'))
		->withDefault(true),
	(new Setting('file_edit', 'boolean'))
		->withDefault(true),
	(new Setting('authenticated_rest_api', 'boolean'))
		->withDefault(false),
	(new Setting('application_passwords', 'boolean'))
		->withDefault(true),
	/**
	 * Controls outbound HTTP requests made by WordPress.
	 *
	 * When enabled, WordPress can make outbound HTTP requests as usual.
	 * When disabled, the `WP_HTTP_BLOCK_EXTERNAL` constant is defined as
	 * true to prevent requests to hosts that are not listed in the
	 * accessible hosts option.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\HttpExternalRequests
	 */
	(new Setting('http_external_requests', 'boolean'))
		->withDefault(true),
	/**
	 * Hosts that remain accessible when outbound HTTP requests are blocked.
	 *
	 * The list is applied through the `WP_ACCESSIBLE_HOSTS` constant as a
	 * comma-separated list. Wildcard entries such as `*.wordpress.org`
	 * are supported.
	 *
	 * @see \Syntatis\FeatureFlipper\Features\HttpExternalRequests
	 */
	(new Setting('http_accessible_hosts', 'array'))
		->withDefault([])
		->apiSchema(['items' => ['type' => 'string']]),
	/**
	 * --------------------------------------------------------
	 * Advanced
	 * --------------------------------------------------------
	 *
	 * @see \Syntatis\FeatureFlipper\Modules\Advanced
	 */
	(new Setting('mail_sending', 'boolean'))
		->withDefault(true),
	(new Setting('cron', 'boolean'))
		->withDefault(true),

	// Updates.
	(new Setting('updates', 'boolean'))
		->withDefault(true),
	(new Setting('update_core', 'boolean'))
		->withDefault(true),
	(new Setting('update_plugins', 'boolean'))
		->withDefault(true),
	(new Setting('update_themes', 'boolean'))
		->withDefault(true),

	// Updates: Auto Updates
	(new Setting('auto_updates', 'boolean'))
		->withDefault(true),
	(new Setting('auto_update_core', 'boolean'))
		->withDefault(true),
	(new Setting('auto_update_plugins', 'boolean'))
		->withDefault(true),
	(new Setting('auto_update_themes', 'boolean'))
		->withDefault(true),
	(new Setting('update_nags', 'boolean'))
		->withDefault(true),

	// Heartbeat.
	(new Setting('heartbeat', 'boolean'))
		->withDefault(true),
	(new Setting('heartbeat_admin', 'boolean'))
		->withDefault(true),
	(new Setting('heartbeat_admin_interval', 'integer'))
		->withDefault(60),
	(new Setting('heartbeat_post_editor', 'boolean'))
		->withDefault(true),
	(new Setting('heartbeat_post_editor_interval', 'integer'))
		->withDefault(15),
];
