<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper;

use ArrayAccess;
use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Facades\App;
use SFFV\Codex\Foundation\Hooks\Hook;
use SFFV\Codex\Settings\Settings;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Helpers\NativeConstant;
use Syntatis\FeatureFlipper\Helpers\Option;

use function array_key_exists;
use function array_keys;
use function constant;
use function defined;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function preg_match;

use const PHP_INT_MAX;

/**
 * Applies configuration from constants to the plugin options.
 *
 * Values defined through `SYNTATIS_FEATURE_FLIPPER` or a supported
 * WordPress constant take precedence over the stored option values. The
 * override is applied when the option is read, while writes to a locked
 * option are discarded, so the stored value remains intact.
 *
 * Precedence, from highest to lowest:
 * 1. WordPress configuration constant, e.g. `AUTOSAVE_INTERVAL`.
 * 2. `SYNTATIS_FEATURE_FLIPPER` configuration.
 * 3. Stored option value.
 * 4. Registered option default.
 */
final class FeatureConfiguration implements Hookable, InlineDataProvider
{
	/** The name of the central configuration constant. */
	private const CONSTANT = 'SYNTATIS_FEATURE_FLIPPER';

	/** @var array<non-empty-string,string> Option name => registered setting type. */
	private static array $optionTypes = [];

	/** @var array<string,mixed>|null */
	private static ?array $featureMap = null;

	/**
	 * @internal The option types are captured at boot, before the modules
	 *           read the options, so the overrides also apply to the
	 *           decisions made while the plugin is being loaded.
	 */
	public function __construct(Settings $settings)
	{
		NativeConstant::capture();

		self::$optionTypes = self::buildOptionTypes($settings);
	}

	public function hook(Hook $hook): void
	{
		foreach (array_keys(self::$optionTypes) as $option) {
			$hook->addFilter(
				Option::hook($option),
				static fn ($value) => self::resolvedValue($option, $value),
				PHP_INT_MAX,
			);
			$hook->addFilter(
				Option::hook('default:' . $option),
				static fn ($value) => self::resolvedValue($option, $value),
				PHP_INT_MAX,
			);
			$hook->addFilter(
				Option::hook('pre_update:' . $option),
				static fn ($value, $oldValue) => self::isLocked($option) ? $oldValue : $value,
				PHP_INT_MAX,
				2,
			);
		}
	}

	/**
	 * Resolve the externally configured value for an option.
	 *
	 * @return array{value:mixed,source:string}|null
	 */
	public static function resolve(string $option): ?array
	{
		$type = self::$optionTypes[$option] ?? null;

		if ($type === null) {
			return null;
		}

		$native = NativeConstant::values();

		if (array_key_exists($option, $native)) {
			$value = self::normalize($native[$option]['value'], $type);

			if ($value !== null) {
				return ['value' => $value, 'source' => $native[$option]['source']];
			}
		}

		$features = self::featureValues();

		if (array_key_exists($option, $features)) {
			$value = self::normalize($features[$option], $type);

			if ($value !== null) {
				return ['value' => $value, 'source' => self::CONSTANT];
			}
		}

		return null;
	}

	/**
	 * Retrieve the locked options and the source that defines them.
	 *
	 * @return array<string,string>
	 */
	public static function lockedBy(): array
	{
		$locked = [];

		foreach (array_keys(self::$optionTypes) as $option) {
			$resolved = self::resolve($option);

			if ($resolved !== null) {
				$locked[$option] = $resolved['source'];
			}
		}

		return $locked;
	}

	/**
	 * Provide the lock sources to the plugin's global inline data.
	 *
	 * @phpstan-param ArrayAccess<string,mixed> $data
	 *
	 * @phpstan-return ArrayAccess<string,mixed>
	 */
	public function inlineData(ArrayAccess $data): ArrayAccess
	{
		$data['lockedBy'] = self::lockedBy();

		return $data;
	}

	private static function isLocked(string $option): bool
	{
		return self::resolve($option) !== null;
	}

	/**
	 * @param mixed $fallback
	 *
	 * @return mixed
	 */
	private static function resolvedValue(string $option, $fallback)
	{
		$resolved = self::resolve($option);

		return $resolved === null ? $fallback : $resolved['value'];
	}

	/**
	 * Resolve the option values defined through the configuration constant.
	 *
	 * @return array<string,mixed>
	 */
	private static function featureValues(): array
	{
		if (! defined(self::CONSTANT)) {
			return [];
		}

		$config = constant(self::CONSTANT);

		if (! is_array($config)) {
			return [];
		}

		$features = self::featureMap();

		if ($features === []) {
			return [];
		}

		$values = [];

		foreach ($features as $feature => $mapping) {
			if (! array_key_exists($feature, $config)) {
				continue;
			}

			$value = $config[$feature];

			if (is_string($mapping)) {
				$values[$mapping] = $value;

				continue;
			}

			if (! is_array($mapping) || ! is_array($value)) {
				continue;
			}

			foreach ($mapping as $key => $entry) {
				if (! is_string($entry) || ! is_string($key) || ! array_key_exists($key, $value)) {
					continue;
				}

				$values[$entry] = $value[$key];
			}
		}

		return $values;
	}

	/**
	 * Load the feature to option mapping from the configuration file.
	 *
	 * @return array<string,mixed>
	 */
	private static function featureMap(): array
	{
		if (self::$featureMap !== null) {
			return self::$featureMap;
		}

		$features = require App::dir('inc/config/features.php');
		$map = [];

		if (is_array($features)) {
			foreach ($features as $feature => $mapping) {
				if (is_string($feature)) {
					$map[$feature] = $mapping;
				}
			}
		}

		self::$featureMap = $map;

		return self::$featureMap;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	private static function normalize($value, string $type)
	{
		switch ($type) {
			case 'boolean':
				if (is_bool($value)) {
					return $value;
				}

				if ($value === 0 || $value === '0') {
					return false;
				}

				if ($value === 1 || $value === '1') {
					return true;
				}

				return null;

			case 'integer':
				if (is_int($value)) {
					return $value;
				}

				if (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
					return (int) $value;
				}

				return null;

			case 'number':
				if (is_int($value) || is_float($value)) {
					return $value;
				}

				if (is_string($value) && is_numeric($value)) {
					return (float) $value;
				}

				return null;

			case 'array':
				return is_array($value) ? $value : null;

			case 'string':
				return is_string($value) ? $value : null;

			default:
				return null;
		}
	}

	/**
	 * Build a map of option names to their registered setting type.
	 *
	 * @return array<non-empty-string,string>
	 */
	private static function buildOptionTypes(Settings $settings): array
	{
		$types = [];

		foreach ($settings->getAll() as $items) {
			foreach ($items as $recorded) {
				$name = $recorded->getOriginItem()->getName();

				if ($name === '') {
					continue;
				}

				$types[$name] = $recorded->getType();
			}
		}

		return $types;
	}
}
