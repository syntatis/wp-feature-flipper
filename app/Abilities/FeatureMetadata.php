<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Abilities;

use Syntatis\FeatureFlipper\Concerns\DontInstantiate;

/**
 * Provides the labels and descriptions for the supported features.
 *
 * The identifiers match the keys in `inc/config/features.php`, so the
 * abilities can describe each feature without relying on the dashboard
 * labels. The group matches the settings page section.
 */
final class FeatureMetadata
{
	use DontInstantiate;

	/**
	 * Retrieve feature metadata keyed by the feature identifier.
	 *
	 * @return array<string,array{label:string,description:string,group:string}>
	 */
	public static function all(): array
	{
		return [
			// General.
			'gutenberg' => [
				'label' => __('Block Editor', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the block editor and the post types where it is enabled.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'block_based_widgets' => [
				'label' => __('Block-based Widgets', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether the block-based widgets editor is used instead of classic widgets.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'revisions' => [
				'label' => __('Revisions', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls post revisions and the maximum number of revisions kept per post.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'self_ping' => [
				'label' => __('Self-ping', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether WordPress sends pingbacks to posts on the same site.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'post_embed' => [
				'label' => __('Post Embed', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether other sites can embed posts from this site.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'comments' => [
				'label' => __('Comments', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls WordPress comments and comment length limits.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'feeds' => [
				'label' => __('Feeds', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether RSS and Atom feeds are available.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'trash_retention' => [
				'label' => __('Trash Retention', 'syntatis-feature-flipper'),
				'description' => __(
					'Sets how many days trashed content is kept before permanent deletion. A value of 0 disables the Trash.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],
			'autosave' => [
				'label' => __('Autosave', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether WordPress automatically saves post edits and how often.',
					'syntatis-feature-flipper',
				),
				'group' => 'general',
			],

			// Admin.
			'dashboard_widgets' => [
				'label' => __('Dashboard Widgets', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls which widgets are shown on the WordPress dashboard.',
					'syntatis-feature-flipper',
				),
				'group' => 'admin',
			],
			'admin_footer_text' => [
				'label' => __('Footer Text', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the footer text shown in the WordPress admin area.',
					'syntatis-feature-flipper',
				),
				'group' => 'admin',
			],
			'admin_view_transitions' => [
				'label' => __('View Transitions', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the animated page transitions in the WordPress admin area.',
					'syntatis-feature-flipper',
				),
				'group' => 'admin',
			],
			'admin_bar' => [
				'label' => __('Admin Bar', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the WordPress admin bar, its menu items, howdy text, and environment type display.',
					'syntatis-feature-flipper',
				),
				'group' => 'admin',
			],

			// Media.
			'attachment_page' => [
				'label' => __('Attachment Page', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether dedicated attachment pages are enabled for media files.',
					'syntatis-feature-flipper',
				),
				'group' => 'media',
			],
			'attachment_slug' => [
				'label' => __('Attachment Slug', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether attachment slugs are based on the original file name or randomized.',
					'syntatis-feature-flipper',
				),
				'group' => 'media',
			],
			'media_infinite_scroll' => [
				'label' => __('Media Infinite Scroll', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls infinite scrolling in the Media Library.',
					'syntatis-feature-flipper',
				),
				'group' => 'media',
			],
			'jpeg_compression' => [
				'label' => __('Image Quality', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls JPEG compression and the quality of uploaded JPEG images.',
					'syntatis-feature-flipper',
				),
				'group' => 'media',
			],
			'big_image_size' => [
				'label' => __('Big Image Size', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether large uploaded images are scaled down and the maximum size threshold.',
					'syntatis-feature-flipper',
				),
				'group' => 'media',
			],

			// Site.
			'sitemap' => [
				'label' => __('Sitemap', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the built-in XML sitemap.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'public_search' => [
				'label' => __('Search', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether visitors can search site content.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'emojis' => [
				'label' => __('Emojis', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the emoji detection script, styles, and images.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'scripts_version' => [
				'label' => __('Scripts Version', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether version query strings are added to script and style URLs.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'jquery_migrate' => [
				'label' => __('jQuery Migrate', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether the jQuery Migrate script is loaded.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'lazy_loading' => [
				'label' => __('Lazy Loading', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls native lazy loading for images and iframes and the number of eagerly loaded media elements.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'rsd_link' => [
				'label' => __('RSD Link', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the Really Simple Discovery link in the site\'s HTML head.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'generator_tag' => [
				'label' => __('Generator Tag', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the WordPress version generator meta tag.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],
			'shortlink' => [
				'label' => __('Shortlink', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the shortlink header and link in the site\'s HTML head.',
					'syntatis-feature-flipper',
				),
				'group' => 'site',
			],

			// Security.
			'password_reset' => [
				'label' => __('Password Reset', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether users can reset their passwords.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],
			'xmlrpc' => [
				'label' => __('XML-RPC', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the XML-RPC endpoint.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],
			'file_edit' => [
				'label' => __('File Editor', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the built-in theme and plugin file editor.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],
			'authenticated_rest_api' => [
				'label' => __('API Authentication', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether REST API requests require authentication.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],
			'application_passwords' => [
				'label' => __('Application Passwords', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether application passwords are available.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],
			'http_external_requests' => [
				'label' => __('External HTTP Requests', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls outbound HTTP requests and the hosts that remain accessible.',
					'syntatis-feature-flipper',
				),
				'group' => 'security',
			],

			// Advanced.
			'mail_sending' => [
				'label' => __('Mailing', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls whether WordPress sends outgoing email.',
					'syntatis-feature-flipper',
				),
				'group' => 'advanced',
			],
			'cron' => [
				'label' => __('Cron', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the WP-Cron scheduled task system.',
					'syntatis-feature-flipper',
				),
				'group' => 'advanced',
			],
			'updates' => [
				'label' => __('Updates', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls WordPress core, plugin, and theme updates, automatic updates, and update notifications.',
					'syntatis-feature-flipper',
				),
				'group' => 'advanced',
			],
			'heartbeat' => [
				'label' => __('Heartbeat', 'syntatis-feature-flipper'),
				'description' => __(
					'Controls the Heartbeat API and its admin and post editor intervals.',
					'syntatis-feature-flipper',
				),
				'group' => 'advanced',
			],
		];
	}
}
