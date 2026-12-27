<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use SFFV\Codex\Facades\App;
use SFFV\Codex\Facades\Config;
use SFFV\Codex\Settings\Contracts\SettingItem;
use SFFV\Codex\Settings\Registry;
use SFFV\Codex\Settings\Settings;
use Syntatis\FeatureFlipper\FeatureConfiguration;
use Syntatis\FeatureFlipper\Helpers\NativeConstant;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\FeatureFlipper\InlineData;

use function array_diff;
use function array_values;
use function define;
use function get_option;
use function is_array;
use function is_string;
use function update_option;

/** @group feature-configuration */
class FeatureConfigurationTest extends WPTestCase
{
	/** @testdox should map every registered option and constant target */
	public function testMappingCoversAllOptions(): void
	{
		$options = [];

		foreach (self::settings() as $setting) {
			$options[] = $setting->getName();
		}

		$features = Config::get('features');

		$this->assertIsArray($features);

		if (! is_array($features)) {
			return;
		}

		$mapped = [];

		foreach ($features as $mapping) {
			if (is_string($mapping)) {
				$mapped[] = $mapping;

				continue;
			}

			$this->assertIsArray($mapping);

			foreach ($mapping as $entry) {
				$this->assertIsString($entry);

				$mapped[] = $entry;
			}
		}

		$this->assertSame([], array_values(array_diff($options, $mapped)));

		foreach (NativeConstant::options() as $optionsForConstant) {
			foreach ($optionsForConstant as $option) {
				$this->assertContains($option, $options);
			}
		}
	}

	/** @testdox should mark constants defined by the plugin as internal */
	public function testNativeConstantTracksDefinitions(): void
	{
		NativeConstant::set('SFF_TEST_CONSTANT', 'value');

		$this->assertSame('value', NativeConstant::get('SFF_TEST_CONSTANT'));
		$this->assertFalse(NativeConstant::isExternallyDefined('SFF_TEST_CONSTANT'));
		$this->assertFalse(NativeConstant::isExternallyDefined('SFF_UNDEFINED_CONSTANT'));
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should apply values defined through SYNTATIS_FEATURE_FLIPPER
	 */
	public function testConstantAppliesValues(): void
	{
		update_option(Option::name('autosave'), false);
		update_option(Option::name('autosave_interval'), 30);
		update_option(Option::name('trash_retention'), 5);

		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'autosave' => ['enabled' => true, 'interval' => 10],
				'trash_retention' => 14,
				'comments' => [
					'min_length_enabled' => true,
					'min_length' => 25,
				],
			],
		);

		$this->assertTrue(Option::isOn('autosave'));
		$this->assertSame(10, Option::get('autosave_interval'));
		$this->assertSame(10, get_option(Option::name('autosave_interval')));
		$this->assertSame(14, Option::get('trash_retention'));
		$this->assertTrue(Option::isOn('comment_min_length_enabled'));
		$this->assertSame(25, Option::get('comment_min_length'));

		// An option that is not configured keeps its default value.
		$this->assertTrue(Option::isOn('feeds'));

		$this->assertSame(
			['value' => 10, 'source' => 'SYNTATIS_FEATURE_FLIPPER'],
			FeatureConfiguration::resolve('autosave_interval'),
		);
		$this->assertSame(
			['value' => 14, 'source' => 'SYNTATIS_FEATURE_FLIPPER'],
			FeatureConfiguration::resolve('trash_retention'),
		);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should ignore invalid configuration values
	 */
	public function testInvalidValuesAreIgnored(): void
	{
		update_option(Option::name('autosave'), false);
		update_option(Option::name('autosave_interval'), 30);

		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'autosave' => [
					'enabled' => 'yes',
					'interval' => 'not-a-number',
				],
				'unknown_feature' => ['enabled' => true],
			],
		);

		$this->assertFalse(Option::isOn('autosave'));
		$this->assertSame(30, Option::get('autosave_interval'));
		$this->assertNull(FeatureConfiguration::resolve('autosave'));
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should not overwrite the stored option when it is locked
	 */
	public function testLockedOptionWritesAreDiscarded(): void
	{
		update_option(Option::name('autosave_interval'), 30);

		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'autosave' => ['interval' => 10],
			],
		);

		$this->assertFalse(update_option(Option::name('autosave_interval'), 20));

		$wpdb = $GLOBALS['wpdb'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$stored = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT option_value FROM ' . $wpdb->options . ' WHERE option_name = %s',
				Option::name('autosave_interval'),
			),
		);

		$this->assertSame('30', $stored);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should prefer a WordPress constant over SYNTATIS_FEATURE_FLIPPER
	 */
	public function testNativeConstantTakesPrecedence(): void
	{
		define('DISALLOW_FILE_EDIT', true);
		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'file_edit' => ['enabled' => true],
			],
		);

		$this->assertFalse(Option::isOn('file_edit'));
		$this->assertSame(
			['value' => false, 'source' => 'DISALLOW_FILE_EDIT'],
			FeatureConfiguration::resolve('file_edit'),
		);
	}

	/** @testdox should map WP_POST_REVISIONS to the revision options */
	public function testRevisionsConstantMapping(): void
	{
		$this->assertSame(
			['revisions' => true, 'revisions_max' => 5],
			NativeConstant::resolve('WP_POST_REVISIONS', 5),
		);
		$this->assertSame(
			['revisions' => false, 'revisions_max' => 0],
			NativeConstant::resolve('WP_POST_REVISIONS', false),
		);
		$this->assertSame(
			['revisions' => true, 'revisions_max' => -1],
			NativeConstant::resolve('WP_POST_REVISIONS', true),
		);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should map WP_ACCESSIBLE_HOSTS to a list of hosts
	 */
	public function testAccessibleHostsConstant(): void
	{
		define('WP_ACCESSIBLE_HOSTS', 'api.wordpress.org, downloads.wordpress.org');

		$this->assertSame(
			['api.wordpress.org', 'downloads.wordpress.org'],
			Option::get('http_accessible_hosts'),
		);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should provide the locked options to the inline data
	 */
	public function testInlineDataContainsLockedOptions(): void
	{
		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'autosave' => ['interval' => 15],
			],
		);

		$registry = new Registry('all', 'syntatis_feature_flipper_');
		$registry->addSettings(...self::settings());

		$configuration = new FeatureConfiguration(new Settings(['all' => $registry]));
		$data = (new InlineData([$configuration]))->jsonSerialize();

		$this->assertSame(
			'SYNTATIS_FEATURE_FLIPPER',
			$data['lockedBy']['autosave_interval'] ?? null,
		);
		$this->assertArrayNotHasKey('autosave', $data['lockedBy']);
	}

	/**
	 * Load the registered plugin settings.
	 *
	 * @return list<SettingItem>
	 */
	private static function settings(): array
	{
		$settings = require App::dir('inc/settings/all.php');

		return is_array($settings) ? array_values($settings) : [];
	}
}
