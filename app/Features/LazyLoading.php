<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Helpers\Option;

use function intval;
use function is_bool;
use function is_numeric;
use function is_string;

use const PHP_INT_MAX;

/**
 * Configures WordPress's native lazy loading for images and iframes.
 *
 * WordPress adds the `loading="lazy"` attribute to the images and iframes
 * it renders, and loads the first few content media elements eagerly to
 * keep them in the initial viewport. This feature exposes those behaviors:
 * each element type can opt out of the attribute, and the number of
 * eagerly loaded media can be customized.
 *
 * The feature only configures the existing WordPress behavior. It does
 * not implement a custom lazy loading solution. Values set by other
 * plugins pass through while the settings are at their defaults, and an
 * explicit setting takes precedence over them.
 *
 * @see https://developer.wordpress.org/reference/hooks/wp_lazy_loading_enabled/
 * @see https://developer.wordpress.org/reference/functions/wp_omit_loading_attr_threshold/
 */
final class LazyLoading implements Hookable
{
	/** The number of content media elements WordPress loads eagerly by default. */
	public const DEFAULT_THRESHOLD = 3;

	/** The minimum number of content media elements that can be loaded eagerly. */
	public const MIN_THRESHOLD = 0;

	/** The maximum number of content media elements that can be loaded eagerly. */
	public const MAX_THRESHOLD = 100;

	public function hook(Hook $hook): void
	{
		$hook->addFilter(
			'wp_lazy_loading_enabled',
			[$this, 'filterLazyLoadingEnabled'],
			PHP_INT_MAX,
			2,
		);

		$hook->addFilter(
			'wp_omit_loading_attr_threshold',
			[$this, 'filterOmitLoadingAttrThreshold'],
			PHP_INT_MAX,
			1,
		);

		$hook->addFilter(
			Option::hook('sanitize:lazy_loading_threshold'),
			[$this, 'sanitizeThreshold'],
			10,
			1,
		);
	}

	/**
	 * Filter whether lazy loading is enabled for an element.
	 *
	 * Images and iframes can be controlled individually. The `$enabled`
	 * value from earlier filters is kept, so another plugin can still
	 * opt an element out. Other tag names are left untouched so the
	 * plugin only manages what it exposes in the settings.
	 *
	 * @param mixed $enabled Whether to add the `loading` attribute.
	 * @param mixed $tagName The tag name, e.g. `img` or `iframe`.
	 *
	 * @return mixed
	 */
	public function filterLazyLoadingEnabled($enabled, $tagName)
	{
		if (! is_string($tagName) || ($tagName !== 'img' && $tagName !== 'iframe')) {
			return $enabled;
		}

		if (! Option::isOn('lazy_loading')) {
			return false;
		}

		$option = $tagName === 'img' ? 'lazy_loading_images' : 'lazy_loading_iframes';

		if (! Option::isOn($option)) {
			return false;
		}

		if (! is_bool($enabled)) {
			return $enabled;
		}

		return $enabled;
	}

	/**
	 * Filter the number of first content media elements loaded eagerly.
	 *
	 * When the custom threshold is off, or lazy loading is disabled, the
	 * value from previous filters is passed through unchanged, keeping
	 * the WordPress default or what another plugin has set. A custom
	 * threshold takes precedence over the other filters.
	 *
	 * @param mixed $threshold The number of content media elements to not lazy-load. Default 3.
	 *
	 * @return mixed
	 */
	public function filterOmitLoadingAttrThreshold($threshold)
	{
		if (! Option::isOn('lazy_loading') || ! Option::isOn('lazy_loading_threshold_enabled')) {
			return $threshold;
		}

		$value = Option::get('lazy_loading_threshold');

		if (! is_numeric($value)) {
			return $threshold;
		}

		$value = intval($value);

		if ($value < self::MIN_THRESHOLD || $value > self::MAX_THRESHOLD) {
			return $threshold;
		}

		return $value;
	}

	/**
	 * Normalize the stored threshold value.
	 *
	 * Non-numeric and out-of-range values are normalized to the WordPress
	 * default threshold.
	 *
	 * @param mixed $value The value to sanitize.
	 */
	public function sanitizeThreshold($value): int
	{
		if (! is_numeric($value)) {
			return self::DEFAULT_THRESHOLD;
		}

		$value = intval($value);

		if ($value < self::MIN_THRESHOLD || $value > self::MAX_THRESHOLD) {
			return self::DEFAULT_THRESHOLD;
		}

		return $value;
	}
}
