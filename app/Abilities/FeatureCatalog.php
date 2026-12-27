<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Abilities;

use SFFV\Codex\Facades\App;
use SFFV\Codex\Settings\Settings;
use Syntatis\FeatureFlipper\FeatureConfiguration;
use Syntatis\FeatureFlipper\Helpers\Option;
use WP_Error;

use function array_map;
use function array_merge;
use function is_array;
use function is_string;
use function is_wp_error;
use function rest_sanitize_value_from_schema;
use function rest_validate_value_from_schema;
use function sprintf;
use function str_replace;
use function ucwords;

/**
 * Builds feature configuration data for the plugin abilities.
 *
 * Each feature is derived from the feature map in `inc/config/features.php`
 * and the registered plugin settings, so the abilities report the same
 * effective values, defaults, and locked state as the settings page.
 *
 * @phpstan-type OptionSchema array<string,mixed>
 * @phpstan-type OptionSetting array{type:string,default:mixed,schema:OptionSchema}
 * @phpstan-type FeatureOption array{
 *   name:non-empty-string,
 *   type:string,
 *   value:mixed,
 *   default:mixed,
 *   locked:bool,
 *   lockedBy:string|null,
 *   source:string,
 *   schema:OptionSchema
 * }
 * @phpstan-type FeatureData array{
 *   id:string,
 *   label:string,
 *   description:string,
 *   group:string,
 *   enabled:bool,
 *   modifiable:bool,
 *   options:list<FeatureOption>
 * }
 */
final class FeatureCatalog
{
	private Settings $settings;

	/** @var array<non-empty-string,OptionSetting>|null */
	private ?array $options = null;

	public function __construct(Settings $settings)
	{
		$this->settings = $settings;
	}

	/**
	 * List the available features with their current state.
	 *
	 * @return list<array{
	 *   id:string,
	 *   label:string,
	 *   description:string,
	 *   group:string,
	 *   enabled:bool,
	 *   modifiable:bool,
	 *   options:list<string>
	 * }>
	 */
	public function list(): array
	{
		$features = [];

		foreach ($this->features() as $feature) {
			$features[] = [
				'id' => $feature['id'],
				'label' => $feature['label'],
				'description' => $feature['description'],
				'group' => $feature['group'],
				'enabled' => $feature['enabled'],
				'modifiable' => $feature['modifiable'],
				'options' => array_map(
					static fn (array $option): string => $option['name'],
					$feature['options'],
				),
			];
		}

		return $features;
	}

	/**
	 * Retrieve the configuration of a feature.
	 *
	 * @return FeatureData|null
	 */
	public function get(string $feature): ?array
	{
		return $this->features()[$feature] ?? null;
	}

	/**
	 * Update the options of a feature.
	 *
	 * Values are validated against the registered setting schema and
	 * sanitized before saving. Locked options are rejected.
	 *
	 * @param array<array-key,mixed> $options Option values keyed by option name.
	 *
	 * @return FeatureData|WP_Error
	 */
	public function update(string $feature, array $options)
	{
		$data = $this->get($feature);

		if ($data === null) {
			return new WP_Error(
				'feature_not_found',
				sprintf(
					/* translators: %s: Feature identifier. */
					__('The feature "%s" does not exist.', 'syntatis-feature-flipper'),
					$feature,
				),
				['status' => 404],
			);
		}

		if ($options === []) {
			return new WP_Error(
				'feature_options_empty',
				__('At least one feature option must be provided.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		$available = [];

		foreach ($data['options'] as $option) {
			$available[$option['name']] = $option;
		}

		$values = [];

		foreach ($options as $name => $value) {
			if (! isset($available[$name])) {
				return new WP_Error(
					'feature_option_not_found',
					sprintf(
						/* translators: 1: Option name, 2: Feature identifier. */
						__('The option "%1$s" is not supported by the feature "%2$s".', 'syntatis-feature-flipper'),
						$name,
						$feature,
					),
					['status' => 400],
				);
			}

			$option = $available[$name];
			$optionName = $option['name'];

			if ($option['locked']) {
				return new WP_Error(
					'feature_option_locked',
					sprintf(
						/* translators: 1: Option name, 2: Source that locks the option. */
						__('The option "%1$s" is locked by %2$s and cannot be modified.', 'syntatis-feature-flipper'),
						$optionName,
						$option['lockedBy'] ?? 'an external configuration',
					),
					['status' => 403],
				);
			}

			$valid = rest_validate_value_from_schema($value, $option['schema'], $optionName);

			if (is_wp_error($valid)) {
				return new WP_Error(
					'feature_option_invalid',
					sprintf(
						/* translators: 1: Option name, 2: Validation error message. */
						__('Invalid value for option "%1$s": %2$s', 'syntatis-feature-flipper'),
						$optionName,
						$valid->get_error_message(),
					),
					['status' => 400],
				);
			}

			$sanitized = rest_sanitize_value_from_schema($value, $option['schema'], $optionName);

			if (is_wp_error($sanitized)) {
				return new WP_Error(
					'feature_option_invalid',
					sprintf(
						/* translators: 1: Option name, 2: Validation error message. */
						__('Invalid value for option "%1$s": %2$s', 'syntatis-feature-flipper'),
						$optionName,
						$sanitized->get_error_message(),
					),
					['status' => 400],
				);
			}

			$values[$optionName] = $sanitized;
		}

		foreach ($values as $name => $value) {
			Option::update($name, $value);
		}

		return $this->get($feature) ?? $data;
	}

	/**
	 * Build all available feature data.
	 *
	 * Features without a registered setting are skipped, keeping the
	 * list aligned with the settings available on the current site.
	 *
	 * @return array<string,FeatureData>
	 */
	private function features(): array
	{
		$options = $this->registeredOptions();
		$metadata = FeatureMetadata::all();
		$features = [];

		foreach ($this->featureMap() as $id => $targets) {
			$names = $this->optionNames($targets);

			if ($names === []) {
				continue;
			}

			$entries = [];

			foreach ($names as $name) {
				if (! isset($options[$name])) {
					continue;
				}

				$entries[] = $this->describeOption($name, $options[$name]);
			}

			if ($entries === []) {
				continue;
			}

			$meta = $metadata[$id] ?? [
				'label' => ucwords(str_replace('_', ' ', $id)),
				'description' => '',
				'group' => '',
			];

			$features[$id] = [
				'id' => $id,
				'label' => $meta['label'],
				'description' => $meta['description'],
				'group' => $meta['group'],
				'enabled' => self::isEnabled($targets),
				'modifiable' => self::isModifiable($entries),
				'options' => $entries,
			];
		}

		return $features;
	}

	/**
	 * @param non-empty-string $name
	 * @param OptionSetting    $setting
	 *
	 * @return FeatureOption
	 */
	private function describeOption(string $name, array $setting): array
	{
		$resolved = FeatureConfiguration::resolve($name);

		return [
			'name' => $name,
			'type' => $setting['type'],
			'value' => self::effectiveValue($name, $setting['schema']),
			'default' => $setting['default'],
			'locked' => $resolved !== null,
			'lockedBy' => $resolved === null ? null : $resolved['source'],
			'source' => self::source($resolved),
			'schema' => $setting['schema'],
		];
	}

	/**
	 * @param non-empty-string $name
	 * @param OptionSchema     $schema
	 *
	 * @return mixed
	 */
	private static function effectiveValue(string $name, array $schema)
	{
		$value = Option::get($name);

		if ($value === null) {
			return null;
		}

		$sanitized = rest_sanitize_value_from_schema($value, $schema, $name);

		return is_wp_error($sanitized) ? $value : $sanitized;
	}

	/** @param array{value:mixed,source:string}|null $resolved */
	private static function source(?array $resolved): string
	{
		if ($resolved === null) {
			return 'option';
		}

		return $resolved['source'] === 'SYNTATIS_FEATURE_FLIPPER' ? 'config' : 'constant';
	}

	/** @param mixed $targets */
	private static function isEnabled($targets): bool
	{
		if (is_string($targets)) {
			return $targets === '' ? false : (bool) Option::get($targets);
		}

		if (! is_array($targets)) {
			return false;
		}

		$enabled = $targets['enabled'] ?? null;

		if (is_string($enabled) && $enabled !== '') {
			return Option::isOn($enabled);
		}

		foreach ($targets as $target) {
			if (is_string($target) && $target !== '') {
				return (bool) Option::get($target);
			}
		}

		return false;
	}

	/** @param list<FeatureOption> $options */
	private static function isModifiable(array $options): bool
	{
		foreach ($options as $option) {
			if (! $option['locked']) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param mixed $targets
	 *
	 * @return list<non-empty-string>
	 */
	private function optionNames($targets): array
	{
		if (is_string($targets)) {
			return $targets === '' ? [] : [$targets];
		}

		if (! is_array($targets)) {
			return [];
		}

		$names = [];

		foreach ($targets as $target) {
			if (is_string($target) && $target !== '') {
				$names[] = $target;
			}
		}

		return $names;
	}

	/** @return array<non-empty-string,OptionSetting> */
	private function registeredOptions(): array
	{
		if ($this->options !== null) {
			return $this->options;
		}

		$options = [];

		foreach ($this->settings->getAll() as $items) {
			foreach ($items as $recorded) {
				$name = $recorded->getOriginItem()->getName();

				if ($name === '') {
					continue;
				}

				/** @var OptionSchema $schema */
				$schema = ['type' => $recorded->getType()];
				$rest = $recorded->getArgs()['show_in_rest'] ?? false;

				if (is_array($rest)) {
					$schema = array_merge($schema, $rest['schema']);
				}

				$options[$name] = [
					'type' => $recorded->getType(),
					'default' => $recorded->getDefault(),
					'schema' => $schema,
				];
			}
		}

		$this->options = $options;

		return $this->options;
	}

	/** @return array<string,mixed> */
	private function featureMap(): array
	{
		$features = require App::dir('inc/config/features.php');

		if (! is_array($features)) {
			return [];
		}

		$map = [];

		foreach ($features as $feature => $mapping) {
			if (is_string($feature)) {
				$map[$feature] = $mapping;
			}
		}

		return $map;
	}
}
