<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Features\Updates\Updates;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\Tests\WPTestCase;
use WP_Automatic_Updater;

use function define;

use const PHP_INT_MAX;

/**
 * @group feature-updates
 * @group module-advanced
 */
class UpdatesTest extends WPTestCase
{
	private Updates $instance;
	private Hook $hook;

	// phpcs:ignore
	public function set_up(): void
	{
		parent::set_up();

		require_once ABSPATH . 'wp-admin/includes/class-wp-automatic-updater.php';

		$this->hook = new Hook();

		// Isolate the feature from the test environment's updater filter.
		$this->hook->removeFilter('automatic_updater_disabled', '__return_true');

		$this->instance = new Updates();
		$this->instance->hook($this->hook);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should has the callback attached to hook
	 */
	public function testHook(): void
	{
		// Updates related hooks.
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_menu', [$this->instance, 'removeMenu']));
		$this->assertSame(10, $this->hook->hasAction('init', 'wp_schedule_update_checks'));

		// Auto-updates related hooks.
		$this->assertFalse($this->hook->hasFilter('auto_update_translation', '__return_false'));
		$this->assertFalse($this->hook->hasFilter('automatic_updater_disabled', '__return_true'));
		$this->assertSame(10, $this->hook->hasAction('wp_maybe_auto_update', 'wp_maybe_auto_update'));

		Option::update('updates', false);
		Option::update('auto_updates', false);

		// Reload.
		$this->instance->hook($this->hook);

		// Updates related hooks.
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_menu', [$this->instance, 'removeMenu']));
		$this->assertFalse($this->hook->hasAction('init', 'wp_schedule_update_checks'));

		// Auto-updates related hooks.
		$this->assertSame(10, $this->hook->hasFilter('auto_update_translation', '__return_false'));
		$this->assertSame(10, $this->hook->hasFilter('automatic_updater_disabled', '__return_true'));
		$this->assertFalse($this->hook->hasAction('wp_maybe_auto_update', 'wp_maybe_auto_update'));
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should disable the automatic updater when auto-updates are off
	 */
	public function testAutomaticUpdaterIsDisabled(): void
	{
		Option::update('auto_updates', false);
		$this->instance->hook($this->hook);

		$this->assertTrue(AUTOMATIC_UPDATER_DISABLED);
		$this->assertTrue((new WP_Automatic_Updater())->is_disabled());
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should preserve an explicit constant and let it override the option
	 */
	public function testAutomaticUpdaterWithExplicitConfig(): void
	{
		define('AUTOMATIC_UPDATER_DISABLED', false);
		Option::update('auto_updates', false);
		$this->instance->hook($this->hook);

		$this->assertFalse(AUTOMATIC_UPDATER_DISABLED);
		$this->assertTrue(Option::isOn('auto_updates'));
		$this->assertFalse((new WP_Automatic_Updater())->is_disabled());
	}

	/** @testdox should return default values */
	public function testOptionsDefault(): void
	{
		$this->assertTrue(Option::isOn('updates'));
		$this->assertTrue(Option::isOn('auto_updates'));
	}

	/** @testdox should return updated values */
	public function testOptionsUpdated(): void
	{
		Option::update('updates', false);
		Option::update('auto_updates', false);

		$this->assertFalse(Option::isOn('updates'));
		$this->assertFalse(Option::isOn('auto_updates'));
	}

	/** @testdox should return `false` for "auto_updates" when "updates" option is `false` */
	public function testAutoUpdateWhenMainOptionIsFalse(): void
	{
		Option::update('updates', false);

		$this->assertFalse(Option::isOn('updates'));
		$this->assertFalse(Option::isOn('auto_updates'));
	}
}
