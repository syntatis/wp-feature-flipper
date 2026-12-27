<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Abilities;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Facades\App;
use SFFV\Codex\Foundation\Hooks\Hook;
use WP_Error;

use function current_user_can;
use function function_exists;
use function is_array;
use function is_string;
use function sprintf;
use function strtolower;
use function wp_register_ability;
use function wp_register_ability_category;

/**
 * Registers the plugin abilities with the WordPress Abilities API.
 *
 * The abilities are registered when the Abilities API is available. MCP
 * clients can consume them through the official WordPress MCP Adapter
 * without a hard dependency on the adapter itself.
 */
final class FeatureAbilities implements Hookable
{
	private FeatureCatalog $catalog;

	public function __construct(FeatureCatalog $catalog)
	{
		$this->catalog = $catalog;
	}

	public function hook(Hook $hook): void
	{
		if (! function_exists('wp_register_ability_category') || ! function_exists('wp_register_ability')) {
			return;
		}

		$hook->addAction('wp_abilities_api_categories_init', [$this, 'registerCategory']);
		$hook->addAction('wp_abilities_api_init', [$this, 'registerAbilities']);
	}

	public function registerCategory(): void
	{
		if (! function_exists('wp_register_ability_category')) {
			return;
		}

		wp_register_ability_category(self::slug(), [
			'label' => __('Feature Flipper', 'syntatis-feature-flipper'),
			'description' => __('Inspect and manage Feature Flipper settings.', 'syntatis-feature-flipper'),
		]);
	}

	public function registerAbilities(): void
	{
		if (! function_exists('wp_register_ability')) {
			return;
		}

		$namespace = self::slug();

		wp_register_ability($namespace . '/list', [
			'label' => __('List features', 'syntatis-feature-flipper'),
			'description' => __(
				'Lists the Feature Flipper features with their state, supported options, and whether they can be modified.',
				'syntatis-feature-flipper',
			),
			'category' => $namespace,
			'execute_callback' => [$this, 'listFeatures'],
			'permission_callback' => [$this, 'canManage'],
			'output_schema' => self::listOutputSchema(),
			'meta' => self::readMeta(),
		]);

		wp_register_ability($namespace . '/get', [
			'label' => __('Get feature', 'syntatis-feature-flipper'),
			'description' => __(
				'Retrieves the current configuration of a Feature Flipper feature, including its options, defaults, and locked state.',
				'syntatis-feature-flipper',
			),
			'category' => $namespace,
			'execute_callback' => [$this, 'getFeature'],
			'permission_callback' => [$this, 'canManage'],
			'input_schema' => self::featureInputSchema(),
			'output_schema' => self::featureOutputSchema(),
			'meta' => self::readMeta(),
		]);

		wp_register_ability($namespace . '/update', [
			'label' => __('Update feature', 'syntatis-feature-flipper'),
			'description' => __(
				'Updates one or more options of a Feature Flipper feature, including enabling or disabling the feature.',
				'syntatis-feature-flipper',
			),
			'category' => $namespace,
			'execute_callback' => [$this, 'updateFeature'],
			'permission_callback' => [$this, 'canManage'],
			'input_schema' => self::updateInputSchema(),
			'output_schema' => self::featureOutputSchema(),
			'meta' => self::updateMeta(),
		]);
	}

	public function canManage(): bool
	{
		return current_user_can('manage_options');
	}

	/** @return array<string,mixed> */
	public function listFeatures(): array
	{
		return [
			'features' => $this->catalog->list(),
		];
	}

	/**
	 * @param mixed $input
	 *
	 * @return array<string,mixed>|WP_Error
	 */
	public function getFeature($input)
	{
		if (! is_array($input)) {
			return new WP_Error(
				'feature_input_invalid',
				__('The feature identifier is required.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		$feature = $input['feature'] ?? null;

		if (! is_string($feature) || $feature === '') {
			return new WP_Error(
				'feature_input_invalid',
				__('The feature identifier is required.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		$data = $this->catalog->get($feature);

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

		return $data;
	}

	/**
	 * @param mixed $input
	 *
	 * @return array<string,mixed>|WP_Error
	 */
	public function updateFeature($input)
	{
		if (! is_array($input)) {
			return new WP_Error(
				'feature_input_invalid',
				__('The feature identifier and options are required.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		$feature = $input['feature'] ?? null;

		if (! is_string($feature) || $feature === '') {
			return new WP_Error(
				'feature_input_invalid',
				__('The feature identifier is required.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		$options = $input['options'] ?? null;

		if (! is_array($options)) {
			return new WP_Error(
				'feature_input_invalid',
				__('The feature options must be an object.', 'syntatis-feature-flipper'),
				['status' => 400],
			);
		}

		return $this->catalog->update($feature, $options);
	}

	/** @return lowercase-string&non-empty-string */
	private static function slug(): string
	{
		return strtolower(App::name());
	}

	/** @return array<string,mixed> */
	private static function readMeta(): array
	{
		return [
			'public' => true,
			'show_in_rest' => true,
			'annotations' => [
				'readonly' => true,
				'destructive' => false,
				'idempotent' => true,
			],
			'mcp' => [
				'public' => true,
				'type' => 'tool',
			],
		];
	}

	/** @return array<string,mixed> */
	private static function updateMeta(): array
	{
		return [
			'public' => true,
			'show_in_rest' => true,
			'annotations' => [
				'readonly' => false,
				'destructive' => false,
				'idempotent' => true,
			],
			'mcp' => [
				'public' => true,
				'type' => 'tool',
			],
		];
	}

	/** @return array<string,mixed> */
	private static function featureInputSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'feature' => [
					'type' => 'string',
					'description' => __(
						'The feature identifier, for example "autosave".',
						'syntatis-feature-flipper',
					),
				],
			],
			'required' => ['feature'],
		];
	}

	/** @return array<string,mixed> */
	private static function updateInputSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'feature' => [
					'type' => 'string',
					'description' => __(
						'The feature identifier, for example "autosave".',
						'syntatis-feature-flipper',
					),
				],
				'options' => [
					'type' => 'object',
					'description' => __(
						'The option values to update, keyed by option name.',
						'syntatis-feature-flipper',
					),
				],
			],
			'required' => ['feature', 'options'],
		];
	}

	/** @return array<string,mixed> */
	private static function listOutputSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'features' => [
					'type' => 'array',
					'items' => [
						'type' => 'object',
						'properties' => [
							'id' => ['type' => 'string'],
							'label' => ['type' => 'string'],
							'description' => ['type' => 'string'],
							'group' => ['type' => 'string'],
							'enabled' => ['type' => 'boolean'],
							'modifiable' => ['type' => 'boolean'],
							'options' => [
								'type' => 'array',
								'items' => ['type' => 'string'],
							],
						],
						'required' => [
							'id',
							'label',
							'description',
							'group',
							'enabled',
							'modifiable',
							'options',
						],
					],
				],
			],
			'required' => ['features'],
		];
	}

	/** @return array<string,mixed> */
	private static function featureOutputSchema(): array
	{
		return [
			'type' => 'object',
			'properties' => [
				'id' => ['type' => 'string'],
				'label' => ['type' => 'string'],
				'description' => ['type' => 'string'],
				'group' => ['type' => 'string'],
				'enabled' => ['type' => 'boolean'],
				'modifiable' => ['type' => 'boolean'],
				'options' => [
					'type' => 'array',
					'items' => [
						'type' => 'object',
						'properties' => [
							'name' => ['type' => 'string'],
							'type' => ['type' => 'string'],
							'value' => [
								'type' => [
									'array',
									'boolean',
									'integer',
									'number',
									'string',
									'null',
								],
							],
							'default' => [
								'type' => [
									'array',
									'boolean',
									'integer',
									'number',
									'string',
									'null',
								],
							],
							'locked' => ['type' => 'boolean'],
							'lockedBy' => ['type' => ['string', 'null']],
							'source' => ['type' => 'string'],
							'schema' => ['type' => 'object'],
						],
						'required' => [
							'name',
							'type',
							'value',
							'default',
							'locked',
							'lockedBy',
							'source',
							'schema',
						],
					],
				],
			],
			'required' => [
				'id',
				'label',
				'description',
				'group',
				'enabled',
				'modifiable',
				'options',
			],
		];
	}
}
