<?php

declare(strict_types=1);

namespace Syntatis\Tests\Abilities;

use SFFV\Codex\Facades\App;
use SFFV\Codex\Settings\Contracts\SettingItem;
use SFFV\Codex\Settings\Registry;
use SFFV\Codex\Settings\Settings;
use Syntatis\FeatureFlipper\Abilities\FeatureCatalog;
use Syntatis\FeatureFlipper\Abilities\FeatureMetadata;
use Syntatis\FeatureFlipper\FeatureConfiguration;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\Tests\WPTestCase;
use WP_Error;

use function array_column;
use function array_diff;
use function array_keys;
use function array_values;
use function define;
use function is_array;

/** @group abilities */
class FeatureCatalogTest extends WPTestCase
{
	/** @testdox should list features with their summary */
	public function testList(): void
	{
		$features = self::createCatalog()->list();
		$indexed = array_column($features, null, 'id');

		$this->assertArrayHasKey('autosave', $indexed);
		$this->assertSame('Autosave', $indexed['autosave']['label']);
		$this->assertNotSame('', $indexed['autosave']['description']);
		$this->assertSame('general', $indexed['autosave']['group']);
		$this->assertTrue($indexed['autosave']['enabled']);
		$this->assertTrue($indexed['autosave']['modifiable']);
		$this->assertSame(['autosave', 'autosave_interval'], $indexed['autosave']['options']);
	}

	/** @testdox should provide metadata for every feature in the feature map */
	public function testMetadataCoversAllFeatures(): void
	{
		$mapping = require App::dir('inc/config/features.php');

		$this->assertIsArray($mapping);

		$metadata = FeatureMetadata::all();

		$this->assertSame(
			[],
			array_values(array_diff(array_keys($mapping), array_keys($metadata))),
		);

		foreach ($metadata as $entry) {
			$this->assertNotSame('', $entry['label']);
			$this->assertNotSame('', $entry['description']);
			$this->assertNotSame('', $entry['group']);
		}
	}

	/** @testdox should retrieve the feature configuration */
	public function testGet(): void
	{
		$feature = self::createCatalog()->get('autosave');

		$this->assertIsArray($feature);

		$options = array_column($feature['options'], null, 'name');

		$this->assertTrue($feature['enabled']);
		$this->assertSame('boolean', $options['autosave']['type']);
		$this->assertTrue($options['autosave']['value']);
		$this->assertFalse($options['autosave']['locked']);
		$this->assertNull($options['autosave']['lockedBy']);
		$this->assertSame('option', $options['autosave']['source']);
		$this->assertSame(60, $options['autosave_interval']['value']);
		$this->assertSame(5, $options['autosave_interval']['schema']['minimum']);
		$this->assertSame(3600, $options['autosave_interval']['schema']['maximum']);
	}

	/** @testdox should return null for an unknown feature */
	public function testGetUnknownFeature(): void
	{
		$this->assertNull(self::createCatalog()->get('unknown_feature'));
	}

	/** @testdox should update the provided feature options */
	public function testUpdate(): void
	{
		$result = self::createCatalog()->update('autosave', [
			'autosave' => false,
			'autosave_interval' => 120,
		]);

		$this->assertIsArray($result);
		$this->assertFalse($result['enabled']);

		$options = array_column($result['options'], null, 'name');

		$this->assertFalse($options['autosave']['value']);
		$this->assertSame(120, $options['autosave_interval']['value']);
		$this->assertSame(120, Option::get('autosave_interval'));
	}

	/** @testdox should reject an invalid option value */
	public function testUpdateRejectsInvalidValue(): void
	{
		$result = self::createCatalog()->update('autosave', ['autosave_interval' => 1]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_option_invalid', $result->get_error_code());
		$this->assertSame(60, Option::get('autosave_interval'));
	}

	/** @testdox should reject an option that is not part of the feature */
	public function testUpdateRejectsUnknownOption(): void
	{
		$result = self::createCatalog()->update('autosave', ['unknown_option' => true]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_option_not_found', $result->get_error_code());
	}

	/** @testdox should not save any option when another option is invalid */
	public function testUpdateRejectsInvalidValueWithoutPartialSave(): void
	{
		$result = self::createCatalog()->update('autosave', [
			'autosave' => false,
			'autosave_interval' => 1,
		]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertTrue(Option::isOn('autosave'));
	}

	/** @testdox should expose the state of a scalar feature */
	public function testScalarFeatureState(): void
	{
		$catalog = self::createCatalog();
		$feature = $catalog->get('trash_retention');

		$this->assertIsArray($feature);
		$this->assertTrue($feature['enabled']);
		$this->assertSame(30, $feature['options'][0]['value']);

		$result = $catalog->update('trash_retention', ['trash_retention' => 0]);

		$this->assertIsArray($result);
		$this->assertFalse($result['enabled']);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should reject updating options locked by SYNTATIS_FEATURE_FLIPPER
	 */
	public function testLockedByConfigConstant(): void
	{
		define(
			'SYNTATIS_FEATURE_FLIPPER',
			[
				'autosave' => ['interval' => 15],
			],
		);

		$catalog = self::createCatalog();
		$feature = $catalog->get('autosave');

		$this->assertIsArray($feature);

		$options = array_column($feature['options'], null, 'name');

		$this->assertTrue($options['autosave_interval']['locked']);
		$this->assertSame('SYNTATIS_FEATURE_FLIPPER', $options['autosave_interval']['lockedBy']);
		$this->assertSame('config', $options['autosave_interval']['source']);
		$this->assertSame(15, $options['autosave_interval']['value']);

		$result = $catalog->update('autosave', ['autosave_interval' => 120]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_option_locked', $result->get_error_code());
		$this->assertStringContainsString('SYNTATIS_FEATURE_FLIPPER', $result->get_error_message());
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should reject updating options locked by a WordPress constant
	 */
	public function testLockedByNativeConstant(): void
	{
		define('DISALLOW_FILE_EDIT', true);

		$catalog = self::createCatalog();
		$feature = $catalog->get('file_edit');

		$this->assertIsArray($feature);
		$this->assertFalse($feature['enabled']);
		$this->assertFalse($feature['modifiable']);

		$options = array_column($feature['options'], null, 'name');

		$this->assertTrue($options['file_edit']['locked']);
		$this->assertSame('DISALLOW_FILE_EDIT', $options['file_edit']['lockedBy']);
		$this->assertSame('constant', $options['file_edit']['source']);
		$this->assertFalse($options['file_edit']['value']);

		$result = $catalog->update('file_edit', ['file_edit' => true]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_option_locked', $result->get_error_code());
		$this->assertStringContainsString('DISALLOW_FILE_EDIT', $result->get_error_message());
	}

	private static function createCatalog(): FeatureCatalog
	{
		$registry = new Registry('all', 'syntatis_feature_flipper_');
		$registry->addSettings(...self::settings());
		$settings = new Settings(['all' => $registry]);

		new FeatureConfiguration($settings);

		return new FeatureCatalog($settings);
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
