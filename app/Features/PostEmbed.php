<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Facades\App;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Helpers\Option;
use WP;
use WP_Scripts;

use function array_diff;
use function array_filter;
use function defined;
use function is_array;
use function is_readable;
use function is_string;
use function strpos;

use const PHP_INT_MAX;

final class PostEmbed implements Hookable
{
	public function hook(Hook $hook): void
	{
		$hook->addAction('init', fn () => $this->disables($hook), PHP_INT_MAX);
	}

	private function disables(Hook $hook): void
	{
		// phpcs:disable
		/** @var WP $wp */
		$wp = $GLOBALS['wp'];
		$wp->public_query_vars = array_diff($wp->public_query_vars, ['embed']);
		// phpcs:enable

		$hook->addAction(Option::hook('update:cron'), [$this, 'flushPermalinks']);
		$hook->addAction('enqueue_block_editor_assets', [$this, 'disableOnBlockEditor']);
		$hook->addAction('wp_default_scripts', [$this, 'disableScriptDependencies']);
		$hook->addFilter('embed_oembed_discover', '__return_false');
		$hook->addFilter('oembed_response_data', [$this, 'disableResponseData']);
		$hook->addFilter('rest_endpoints', [$this, 'disableEndpoint']);
		$hook->addFilter('rewrite_rules_array', [$this, 'disableRewrite']);
		$hook->addFilter('tiny_mce_plugins', [$this, 'disableOnTinyEditor']);

		$hook->removeAction('wp_head', 'wp_oembed_add_discovery_links');
		$hook->removeAction('wp_head', 'wp_oembed_add_host_js');
		$hook->removeFilter('oembed_dataparse', 'wp_filter_oembed_result', 10);
		$hook->removeFilter('pre_oembed_result', 'wp_filter_pre_oembed_result', 10);
	}

	public function flushPermalinks(): void
	{
		flush_rewrite_rules(false);
	}

	/**
	 * @param mixed $data
	 *
	 * @return mixed
	 */
	public function disableResponseData($data)
	{
		if (! is_array($data)) {
			return $data;
		}

		if (defined('REST_REQUEST') && (bool) REST_REQUEST) {
			return false;
		}

		return $data;
	}

	/**
	 * @param mixed $endpoints
	 *
	 * @return mixed
	 */
	public function disableEndpoint($endpoints)
	{
		if (! is_array($endpoints)) {
			return $endpoints;
		}

		if (isset($endpoints['/oembed/1.0/embed'])) {
			unset($endpoints['/oembed/1.0/embed']);
		}

		return $endpoints;
	}

	/**
	 * @param mixed $rules
	 *
	 * @return mixed
	 */
	public function disableRewrite($rules)
	{
		if (! is_array($rules)) {
			return $rules;
		}

		foreach ($rules as $rule => $rewrite) {
			if (is_string($rewrite) && strpos($rewrite, 'embed=true') === false) {
				continue;
			}

			unset($rules[$rule]);
		}

		return $rules;
	}

	/**
	 * @param mixed $plugins
	 *
	 * @return mixed
	 */
	public function disableOnTinyEditor($plugins)
	{
		if (! is_array($plugins)) {
			return $plugins;
		}

		return array_filter($plugins, static fn ($plugin) => $plugin !== 'wpembed');
	}

	public function disableOnBlockEditor(): void
	{
		$assetFile = App::dir('dist/assets/post-embed/index.asset.php');

		/** @phpstan-var array{dependencies?:list<non-empty-string>,version?:string} $asset */
		$asset = is_readable($assetFile) ? require $assetFile : [];
		$asset['dependencies'] ??= [];
		$asset['version'] ??= null;

		wp_enqueue_script(
			App::name() . '-post-embed',
			App::url('dist/assets/post-embed/index.js'),
			$asset['dependencies'],
			$asset['version'],
			true,
		);
	}

	/** @param mixed $scripts The WordPress scripts instance. */
	public function disableScriptDependencies($scripts): void
	{
		if (! $scripts instanceof WP_Scripts || ! isset($scripts->registered['wp-edit-post'])) {
			return;
		}

		$scripts->registered['wp-edit-post']->deps = array_diff(
			$scripts->registered['wp-edit-post']->deps,
			['wp-embed'],
		);
	}
}
