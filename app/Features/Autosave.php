<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use ArrayAccess;
use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Helpers\Option;

use function array_merge;
use function constant;
use function ctype_digit;
use function define;
use function defined;
use function get_post_types_by_support;
use function is_array;
use function is_int;
use function is_string;
use function remove_filter;
use function remove_post_type_support;
use function trim;

use const PHP_INT_MAX;

/**
 * Manage the WordPress autosave feature.
 *
 * @see https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#modify-autosave-interval
 */
final class Autosave implements Hookable, InlineDataProvider
{
	/** The number of seconds WordPress waits between autosaves by default. */
	private const DEFAULT_INTERVAL = 60;

	/** The minimum autosave interval, in seconds, that can be configured. */
	private const MIN_INTERVAL = 5;

	/** The maximum autosave interval, in seconds, that can be configured. */
	private const MAX_INTERVAL = 3600;

	/** Whether `AUTOSAVE_INTERVAL` was already defined before this plugin. */
	private static bool $wasPredefined = false;

	public function hook(Hook $hook): void
	{
		$hook->addAction('init', [$this, 'deregisterScripts'], PHP_INT_MAX);
		$hook->addAction('init', [$this, 'removePostTypeSupport'], PHP_INT_MAX);
		$hook->addAction('admin_init', [$this, 'removeHeartbeatAutosave'], PHP_INT_MAX);
		$hook->addFilter('block_editor_settings_all', [$this, 'filterBlockEditorSettings'], PHP_INT_MAX);
		$hook->addFilter(Option::hook('sanitize:autosave_interval'), [$this, 'sanitize'], 10, 1);

		/**
		 * Respect an existing `AUTOSAVE_INTERVAL` definition (e.g. from
		 * `wp-config.php`) instead of overriding it.
		 */
		if (defined('AUTOSAVE_INTERVAL')) {
			self::$wasPredefined = true;

			return;
		}

		if (Option::isOn('autosave')) {
			define('AUTOSAVE_INTERVAL', self::effectiveInterval());
		}
	}

	/**
	 * Deregister the script used by the classic editor to autosave posts.
	 */
	public function deregisterScripts(): void
	{
		if (Option::isOn('autosave')) {
			return;
		}

		wp_deregister_script('autosave');
	}

	/**
	 * Remove the `autosave` post type support when the feature is off.
	 *
	 * WordPress uses this flag to register the REST autosave routes, and
	 * reports it to the block editor as `supports.autosave`, which is
	 * used to determine whether the autosave should be enabled for
	 * the post.
	 *
	 * If the feature is off, this support is removed from all post types
	 * that have it.
	 */
	public function removePostTypeSupport(): void
	{
		if (Option::isOn('autosave')) {
			return;
		}

		foreach (get_post_types_by_support('autosave') as $postType) {
			remove_post_type_support($postType, 'autosave');
		}
	}

	/**
	 * Remove the Heartbeat autosave handler when the feature is off.
	 *
	 * The classic editor autosave script is deregistered, but any client
	 * sending a request with a `wp_autosave` payload to the Heartbeat
	 * endpoint will still create an autosave revision.
	 */
	public function removeHeartbeatAutosave(): void
	{
		if (Option::isOn('autosave')) {
			return;
		}

		remove_filter('heartbeat_received', 'heartbeat_autosave', 500);
	}

	/**
	 * Disable the block editor autosave when the feature is switched off.
	 *
	 * Both the server-side autosave and the browser (sessionStorage) autosave
	 * are disabled. The browser backup is what triggers the "backup of this
	 * post in your browser" notice, so it must be turned off as well.
	 *
	 * Existing backups are left untouched. The editor stores them by post,
	 * so clearing them on editor load would also discard recoverable work
	 * for posts the user is not editing.
	 *
	 * @param array<string,mixed> $settings The block editor settings.
	 *
	 * @return array<string,mixed>
	 */
	public function filterBlockEditorSettings(array $settings): array
	{
		if (Option::isOn('autosave')) {
			return $settings;
		}

		$settings['autosaveInterval'] = 0;
		$settings['localAutosaveInterval'] = 0;

		return $settings;
	}

	/**
	 * Whether `AUTOSAVE_INTERVAL` is managed outside the plugin (e.g. `wp-config.php`).
	 */
	public static function hasExplicitConfig(): bool
	{
		return self::$wasPredefined;
	}

	/**
	 * Retrieve the effective autosave interval, in seconds.
	 */
	public static function effectiveInterval(): int
	{
		if (self::$wasPredefined && defined('AUTOSAVE_INTERVAL')) {
			$interval = constant('AUTOSAVE_INTERVAL');

			return is_int($interval) ? $interval : self::DEFAULT_INTERVAL;
		}

		return self::normalize(Option::get('autosave_interval')) ?? self::DEFAULT_INTERVAL;
	}

	/**
	 * Provide the Autosave values to the plugin's global inline data.
	 *
	 * @phpstan-param ArrayAccess<string,mixed> $data
	 *
	 * @phpstan-return ArrayAccess<string,mixed>
	 */
	public function inlineData(ArrayAccess $data): ArrayAccess
	{
		$tab = $_GET['tab'] ?? null;

		if ($tab !== null && $tab !== 'general') {
			return $data;
		}

		$features = $data['features'] ?? [];
		$data['features'] = array_merge(
			is_array($features) ? $features : [],
			[
				'autosave' => [
					'isLocked' => self::hasExplicitConfig(),
					'interval' => self::effectiveInterval(),
					'defaultInterval' => self::DEFAULT_INTERVAL,
					'minInterval' => self::MIN_INTERVAL,
					'maxInterval' => self::MAX_INTERVAL,
				],
			],
		);

		return $data;
	}

	/**
	 * Sanitize the Autosave Interval option value.
	 *
	 * @param mixed $value The value to sanitize.
	 *
	 * @return int The normalized autosave interval, in seconds.
	 */
	public function sanitize($value): int
	{
		return self::normalize($value) ?? self::DEFAULT_INTERVAL;
	}

	/**
	 * Normalize a value into a valid autosave interval, in seconds.
	 *
	 * @param mixed $value The value to normalize.
	 *
	 * @return int|null The normalized interval, or null when the value is invalid.
	 */
	private static function normalize($value): ?int
	{
		if (is_string($value)) {
			$value = trim($value);
		}

		if (is_int($value)) {
			return self::isValid($value) ? $value : null;
		}

		if (is_string($value) && $value !== '' && ctype_digit($value)) {
			$interval = (int) $value;

			return self::isValid($interval) ? $interval : null;
		}

		return null;
	}

	private static function isValid(int $interval): bool
	{
		return $interval >= self::MIN_INTERVAL && $interval <= self::MAX_INTERVAL;
	}
}
