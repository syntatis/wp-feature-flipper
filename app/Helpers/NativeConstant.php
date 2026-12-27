<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Helpers;

use Syntatis\FeatureFlipper\Concerns\DontInstantiate;

use function array_keys;
use function constant;
use function define;
use function defined;
use function in_array;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;
use function preg_split;
use function trim;

/**
 * Defines and inspects WordPress configuration constants.
 *
 * The plugin defines constants such as `AUTOSAVE_INTERVAL` from the option
 * values. Those constants must not look like an external configuration,
 * or the dashboard controls would be locked against the plugin's own
 * values.
 *
 * The same class maps WordPress constants to the plugin options they control
 * so externally defined constants take precedence over both, the database
 * values and the `SYNTATIS_FEATURE_FLIPPER` configuration.
 */
final class NativeConstant
{
	use DontInstantiate;

	/**
	 * Constants that WordPress defines with a default value after the plugins
	 * are loaded, unless they are already defined in `wp-config.php`.
	 */
	private const WP_DEFAULTED = [
		'AUTOSAVE_INTERVAL',
		'EMPTY_TRASH_DAYS',
		'WP_POST_REVISIONS',
	];

	/** @var array<string,bool> Constants defined by the plugin. */
	private static array $pluginDefined = [];

	/** @var array<string,bool> Constants defined before the plugin booted. */
	private static array $definedAtBoot = [];

	private static bool $captured = false;

	/**
	 * Capture the constants that were already defined when the plugin loaded.
	 *
	 * Must run before the plugin defines any of its own constants. This
	 * separates the values configured in `wp-config.php` from the defaults
	 * that WordPress defines later during the request.
	 */
	public static function capture(): void
	{
		if (self::$captured) {
			return;
		}

		self::$captured = true;

		foreach (array_keys(self::options()) as $constant) {
			if (defined($constant)) {
				self::$definedAtBoot[$constant] = true;
			}
		}
	}

	/**
	 * Define a constant when it is not defined yet.
	 *
	 * The constant is recorded as plugin-defined, so it is not treated as
	 * an external configuration. Existing definitions are left untouched.
	 *
	 * @param mixed $value
	 */
	public static function set(string $name, $value): void
	{
		if (defined($name)) {
			return;
		}

		define($name, $value);
		self::$pluginDefined[$name] = true;
	}

	/**
	 * Whether the constant was defined outside the plugin.
	 */
	public static function isExternallyDefined(string $name): bool
	{
		if (! defined($name) || isset(self::$pluginDefined[$name])) {
			return false;
		}

		if (in_array($name, self::WP_DEFAULTED, true)) {
			return isset(self::$definedAtBoot[$name]);
		}

		return true;
	}

	/**
	 * Retrieve the value of a defined constant.
	 *
	 * @return mixed
	 */
	public static function get(string $name)
	{
		return defined($name) ? constant($name) : null;
	}

	/**
	 * Options controlled by each supported WordPress constant.
	 *
	 * @return array<string,non-empty-list<string>>
	 */
	public static function options(): array
	{
		$options = [];

		foreach (self::map() as $constant => $entry) {
			$options[$constant] = $entry['options'];
		}

		return $options;
	}

	/**
	 * Resolve option values from externally defined WordPress constants.
	 *
	 * @return array<string,array{value:mixed,source:string}>
	 */
	public static function values(): array
	{
		$values = [];

		foreach (array_keys(self::options()) as $constant) {
			if (! self::isExternallyDefined($constant)) {
				continue;
			}

			$resolved = self::resolve($constant, self::get($constant));

			foreach ($resolved as $option => $value) {
				$values[$option] = ['value' => $value, 'source' => $constant];
			}
		}

		return $values;
	}

	/**
	 * Resolve the option values from a constant value.
	 *
	 * @param mixed $value
	 *
	 * @return array<string,mixed>
	 */
	public static function resolve(string $constant, $value): array
	{
		$map = self::map();

		if (! isset($map[$constant])) {
			return [];
		}

		return $map[$constant]['resolve']($value);
	}

	/**
	 * Map each supported constant to the plugin options it controls.
	 *
	 * Constants that disable a feature when set to `true` are inverted, so
	 * the plugin options keep their "enabled" meaning.
	 *
	 * @return array<string,array{options:non-empty-list<string>,resolve:callable(mixed):array<string,mixed>}>
	 */
	private static function map(): array
	{
		return [
			'AUTOSAVE_INTERVAL' => [
				'options' => ['autosave_interval'],
				'resolve' => static fn ($value): array => is_int($value)
					? ['autosave_interval' => $value]
					: [],
			],
			'EMPTY_TRASH_DAYS' => [
				'options' => ['trash_retention'],
				'resolve' => static fn ($value): array => is_int($value)
					? ['trash_retention' => $value]
					: [],
			],
			'DISALLOW_FILE_EDIT' => [
				'options' => ['file_edit'],
				'resolve' => static fn ($value): array => is_bool($value)
					? ['file_edit' => ! $value]
					: [],
			],
			'DISABLE_WP_CRON' => [
				'options' => ['cron'],
				'resolve' => static fn ($value): array => is_bool($value)
					? ['cron' => ! $value]
					: [],
			],
			'WP_HTTP_BLOCK_EXTERNAL' => [
				'options' => ['http_external_requests'],
				'resolve' => static fn ($value): array => is_bool($value)
					? ['http_external_requests' => ! $value]
					: [],
			],
			'AUTOMATIC_UPDATER_DISABLED' => [
				'options' => ['auto_updates'],
				'resolve' => static fn ($value): array => is_bool($value)
					? ['auto_updates' => ! $value]
					: [],
			],
			'WP_AUTO_UPDATE_CORE' => [
				'options' => ['auto_update_core'],
				'resolve' => static fn ($value): array => [
					'auto_update_core' => (bool) $value,
				],
			],
			'WP_ACCESSIBLE_HOSTS' => [
				'options' => ['http_accessible_hosts'],
				'resolve' => static fn ($value): array => is_string($value)
					? ['http_accessible_hosts' => self::splitList($value)]
					: [],
			],
			'WP_POST_REVISIONS' => [
				'options' => ['revisions', 'revisions_max'],
				'resolve' => static fn ($value): array => self::revisions($value),
			],
		];
	}

	/**
	 * Convert a comma-separated constant value into a list of strings.
	 *
	 * @return list<string>
	 */
	private static function splitList(string $value): array
	{
		$parts = preg_split('/[\s,]+/', trim($value));

		if (! is_array($parts)) {
			return [];
		}

		$items = [];

		foreach ($parts as $part) {
			if ($part !== '') {
				$items[] = $part;
			}
		}

		return $items;
	}

	/**
	 * Map the `WP_POST_REVISIONS` constant to the revision options.
	 *
	 * The constant accepts `false` to disable revisions, `true` for the
	 * default unlimited behavior, or an integer for the maximum count.
	 *
	 * @param mixed $value
	 *
	 * @return array<string,mixed>
	 */
	private static function revisions($value): array
	{
		if (is_bool($value)) {
			return ['revisions' => $value, 'revisions_max' => $value ? -1 : 0];
		}

		if (! is_int($value)) {
			return [];
		}

		if ($value === 0) {
			return ['revisions' => false, 'revisions_max' => 0];
		}

		return ['revisions' => true, 'revisions_max' => $value];
	}
}
