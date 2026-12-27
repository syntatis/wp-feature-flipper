<?php

declare(strict_types=1);

/**
 * Maps the `SYNTATIS_FEATURE_FLIPPER` configuration to plugin option names.
 *
 * Each feature key accepts an array of its supported configuration keys, or
 * a single option name when the feature only takes one scalar value, such
 * as `trash_retention`, where the number of days itself controls whether
 * the feature is enabled.
 *
 * Every option registered in `inc/settings/all.php` should be mapped here so
 * it can be configured from `wp-config.php`.
 *
 * @see https://github.com/syntatis/wp-feature-flipper/issues/332
 */
return [
	// General.
	'gutenberg' => [
		'enabled' => 'gutenberg',
		'post_types' => 'gutenberg_post_types',
	],
	'block_based_widgets' => ['enabled' => 'block_based_widgets'],
	'revisions' => [
		'enabled' => 'revisions',
		'max' => 'revisions_max',
	],
	'self_ping' => ['enabled' => 'self_ping'],
	'post_embed' => ['enabled' => 'post_embed'],
	'comments' => [
		'enabled' => 'comments',
		'min_length_enabled' => 'comment_min_length_enabled',
		'min_length' => 'comment_min_length',
		'max_length_enabled' => 'comment_max_length_enabled',
		'max_length' => 'comment_max_length',
	],
	'feeds' => ['enabled' => 'feeds'],
	'trash_retention' => 'trash_retention',
	'autosave' => [
		'enabled' => 'autosave',
		'interval' => 'autosave_interval',
	],

	// Admin.
	'dashboard_widgets' => [
		'enabled' => 'dashboard_widgets',
		'names' => 'dashboard_widgets_enabled',
	],
	'admin_footer_text' => ['enabled' => 'admin_footer_text'],
	'admin_view_transitions' => ['enabled' => 'admin_view_transitions'],
	'admin_bar' => [
		'enabled' => 'admin_bar',
		'menu' => 'admin_bar_menu',
		'howdy' => 'admin_bar_howdy',
		'env_type' => 'admin_bar_env_type',
	],

	// Media.
	'attachment_page' => ['enabled' => 'attachment_page'],
	'attachment_slug' => ['enabled' => 'attachment_slug'],
	'media_infinite_scroll' => ['enabled' => 'media_infinite_scroll'],
	'jpeg_compression' => [
		'enabled' => 'jpeg_compression',
		'quality' => 'jpeg_compression_quality',
	],
	'big_image_size' => [
		'enabled' => 'big_image_size',
		'threshold' => 'big_image_size_threshold',
	],

	// Site.
	'sitemap' => ['enabled' => 'sitemap'],
	'public_search' => ['enabled' => 'public_search'],
	'emojis' => ['enabled' => 'emojis'],
	'scripts_version' => ['enabled' => 'scripts_version'],
	'jquery_migrate' => ['enabled' => 'jquery_migrate'],
	'lazy_loading' => [
		'enabled' => 'lazy_loading',
		'images' => 'lazy_loading_images',
		'iframes' => 'lazy_loading_iframes',
		'threshold_enabled' => 'lazy_loading_threshold_enabled',
		'threshold' => 'lazy_loading_threshold',
	],
	'rsd_link' => ['enabled' => 'rsd_link'],
	'generator_tag' => ['enabled' => 'generator_tag'],
	'shortlink' => ['enabled' => 'shortlink'],

	// Security.
	'password_reset' => ['enabled' => 'password_reset'],
	'xmlrpc' => ['enabled' => 'xmlrpc'],
	'file_edit' => ['enabled' => 'file_edit'],
	'authenticated_rest_api' => ['enabled' => 'authenticated_rest_api'],
	'application_passwords' => ['enabled' => 'application_passwords'],
	'http_external_requests' => [
		'enabled' => 'http_external_requests',
		'accessible_hosts' => 'http_accessible_hosts',
	],

	// Advanced.
	'mail_sending' => ['enabled' => 'mail_sending'],
	'cron' => ['enabled' => 'cron'],
	'updates' => [
		'enabled' => 'updates',
		'core' => 'update_core',
		'plugins' => 'update_plugins',
		'themes' => 'update_themes',
		'auto_updates' => 'auto_updates',
		'auto_update_core' => 'auto_update_core',
		'auto_update_plugins' => 'auto_update_plugins',
		'auto_update_themes' => 'auto_update_themes',
		'nags' => 'update_nags',
	],
	'heartbeat' => [
		'enabled' => 'heartbeat',
		'admin' => 'heartbeat_admin',
		'admin_interval' => 'heartbeat_admin_interval',
		'post_editor' => 'heartbeat_post_editor',
		'post_editor_interval' => 'heartbeat_post_editor_interval',
	],
];
