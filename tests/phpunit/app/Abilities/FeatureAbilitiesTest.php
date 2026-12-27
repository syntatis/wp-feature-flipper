<?php

declare(strict_types=1);

namespace Syntatis\Tests\Abilities;

use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\Tests\WPTestCase;
use WP_Error;

use function array_column;
use function function_exists;
use function wp_get_ability;
use function wp_has_ability;
use function wp_has_ability_category;
use function wp_set_current_user;

/** @group abilities */
class FeatureAbilitiesTest extends WPTestCase
{
	private int $adminId;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->adminId = self::factory()->user->create(['role' => 'administrator']);
	}

	/** @testdox should register the abilities and their category */
	public function testRegistersAbilities(): void
	{
		$this->skipWithoutAbilitiesApi();

		$ability = wp_get_ability('syntatis-feature-flipper/list-features');

		$this->assertNotNull($ability);
		$this->assertSame('syntatis-feature-flipper', $ability->get_category());
		$this->assertTrue($ability->get_meta_item('public'));
		$this->assertTrue(wp_has_ability('syntatis-feature-flipper/get-feature'));
		$this->assertTrue(wp_has_ability('syntatis-feature-flipper/update-feature'));
		$this->assertTrue(wp_has_ability_category('syntatis-feature-flipper'));
	}

	/** @testdox should require the manage_options capability */
	public function testRequiresManageOptions(): void
	{
		$this->skipWithoutAbilitiesApi();

		wp_set_current_user(0);

		$ability = wp_get_ability('syntatis-feature-flipper/list-features');

		$this->assertNotNull($ability);

		$result = $ability->execute();

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('ability_invalid_permissions', $result->get_error_code());
	}

	/** @testdox should list the features through the ability */
	public function testExecuteListFeatures(): void
	{
		$this->skipWithoutAbilitiesApi();
		wp_set_current_user($this->adminId);

		$ability = wp_get_ability('syntatis-feature-flipper/list-features');

		$this->assertNotNull($ability);

		$result = $ability->execute();

		$this->assertIsArray($result);
		$this->assertArrayHasKey('features', $result);
		$this->assertNotEmpty($result['features']);
	}

	/** @testdox should get a feature through the ability */
	public function testExecuteGetFeature(): void
	{
		$this->skipWithoutAbilitiesApi();
		wp_set_current_user($this->adminId);

		$ability = wp_get_ability('syntatis-feature-flipper/get-feature');

		$this->assertNotNull($ability);

		$result = $ability->execute(['feature' => 'autosave']);

		$this->assertIsArray($result);
		$this->assertSame('autosave', $result['id']);
	}

	/** @testdox should update a feature through the ability */
	public function testExecuteUpdateFeature(): void
	{
		$this->skipWithoutAbilitiesApi();
		wp_set_current_user($this->adminId);

		$ability = wp_get_ability('syntatis-feature-flipper/update-feature');

		$this->assertNotNull($ability);

		$result = $ability->execute([
			'feature' => 'autosave',
			'options' => [
				'autosave' => false,
				'autosave_interval' => 120,
			],
		]);

		$this->assertIsArray($result);
		$this->assertFalse($result['enabled']);
		$this->assertSame(120, Option::get('autosave_interval'));

		$options = array_column($result['options'], null, 'name');

		$this->assertFalse($options['autosave']['value']);
	}

	/** @testdox should return an error for an invalid option value */
	public function testExecuteUpdateFeatureRejectsInvalidValue(): void
	{
		$this->skipWithoutAbilitiesApi();
		wp_set_current_user($this->adminId);

		$ability = wp_get_ability('syntatis-feature-flipper/update-feature');

		$this->assertNotNull($ability);

		$result = $ability->execute([
			'feature' => 'autosave',
			'options' => ['autosave_interval' => 1],
		]);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_option_invalid', $result->get_error_code());
		$this->assertSame(60, Option::get('autosave_interval'));
	}

	/** @testdox should return an error for an unknown feature */
	public function testExecuteGetUnknownFeature(): void
	{
		$this->skipWithoutAbilitiesApi();
		wp_set_current_user($this->adminId);

		$ability = wp_get_ability('syntatis-feature-flipper/get-feature');

		$this->assertNotNull($ability);

		$result = $ability->execute(['feature' => 'unknown_feature']);

		$this->assertInstanceOf(WP_Error::class, $result);
		$this->assertSame('feature_not_found', $result->get_error_code());
	}

	private function skipWithoutAbilitiesApi(): void
	{
		if (! function_exists('wp_get_ability')) {
			$this->markTestSkipped('This test requires the WordPress Abilities API.');
		}
	}
}
