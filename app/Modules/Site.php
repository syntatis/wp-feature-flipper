<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Modules;

use _WP_Dependency;
use SFFV\Codex\Contracts\Extendable;
use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use SFFV\Psr\Container\ContainerInterface;
use Syntatis\FeatureFlipper\Features\LazyLoading;
use Syntatis\FeatureFlipper\Features\PublicSearch;
use Syntatis\FeatureFlipper\Features\Sitemap;
use Syntatis\FeatureFlipper\Helpers\Option;
use WP_Scripts;

use function array_diff;
use function is_string;

final class Site implements Hookable, Extendable
{
	public function hook(Hook $hook): void
	{
		if (! Option::isOn('emojis')) {
			/**
			 * WordPress 6.4 deprecated the use of `print_emoji_styles` function, but it has
			 * been retained for backward compatibility purposes.
			 *
			 * @see https://make.wordpress.org/core/2023/10/17/replacing-hard-coded-style-tags-with-wp_add_inline_style/
			 */
			$hook->removeAction('admin_print_scripts', 'print_emoji_detection_script');
			$hook->removeAction('admin_print_styles', 'print_emoji_styles');
			$hook->removeAction('wp_head', 'print_emoji_detection_script', 7);
			$hook->removeAction('wp_print_styles', 'print_emoji_styles');
			$hook->removeFilter('comment_text_rss', 'wp_staticize_emoji');
			$hook->removeFilter('the_content_feed', 'wp_staticize_emoji');
			$hook->removeFilter('wp_mail', 'wp_staticize_emoji_for_email');
		}

		if (! Option::isOn('scripts_version')) {
			$callback = static fn ($src) => is_string($src) ? remove_query_arg('ver', $src) : $src;

			$hook->addFilter('script_loader_src', $callback);
			$hook->addFilter('style_loader_src', $callback);
		}

		$hook->addAction('wp_default_scripts', static function ($scripts): void {
			if (! $scripts instanceof WP_Scripts) {
				return;
			}

			if (! Option::isOn('jquery_migrate')) {
				$jquery = $scripts->query('jquery', 'registered');

				if (! $jquery instanceof _WP_Dependency) {
					return;
				}

				$jquery->deps = array_diff($jquery->deps, ['jquery-migrate']);
			}
		});

		$hook->addAction('init', static function () use ($hook): void {
			if (is_admin()) {
				return;
			}

			if (! Option::isOn('rsd_link')) {
				$hook->removeAction('wp_head', 'rsd_link');
			}

			if (! Option::isOn('generator_tag')) {
				$hook->addFilter('the_generator', '__return_empty_string');
				$hook->removeAction('wp_head', 'wp_generator');
			}

			if (! Option::isOn('shortlink')) {
				$hook->removeAction('wp_head', 'wp_shortlink_wp_head');
				$hook->removeAction('wp_head', 'wp_shortlink_header');
			}
		});
	}

	/** @inheritDoc */
	public function getInstances(ContainerInterface $container): iterable
	{
		yield 'public_search' => ! Option::isOn('public_search') ? new PublicSearch() : null;

		// The sitemap feature is always active; see Sitemap::hook() for details.
		yield 'sitemap' => new Sitemap();

		// The lazy loading feature is always active; see LazyLoading::hook() for details.
		yield 'lazy_loading' => new LazyLoading();
	}
}
