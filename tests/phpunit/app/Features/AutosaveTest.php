<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Features\Autosave;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\FeatureFlipper\InlineData;
use Syntatis\Tests\WPTestCase;

use function add_post_type_support;
use function function_exists;
use function get_post_types_by_support;
use function implode;
use function post_type_supports;

use const PHP_INT_MAX;

/**
 * @group feature-autosave
 * @group module-general
 */
class AutosaveTest extends WPTestCase
{
	private Hook $hook;
	private Autosave $instance;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->hook = new Hook();
		$this->instance = new Autosave();
		$this->instance->hook($this->hook);
	}

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function tear_down(): void
	{
		unset($_GET['tab']);

		parent::tear_down();
	}

	/** @testdox should have the callbacks attached to hooks */
	public function testHook(): void
	{
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('init', [$this->instance, 'deregisterScripts']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('init', [$this->instance, 'removePostTypeSupport']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasAction('admin_init', [$this->instance, 'removeHeartbeatAutosave']));
		$this->assertSame(PHP_INT_MAX, $this->hook->hasFilter('block_editor_settings_all', [$this->instance, 'filterBlockEditorSettings']));
		$this->assertSame(10, $this->hook->hasFilter(Option::hook('sanitize:autosave_interval'), [$this->instance, 'sanitize']));
		$this->assertInstanceOf(InlineDataProvider::class, $this->instance);
	}

	/** @testdox should not clear browser autosave backups when the feature is off */
	public function testNoLocalAutosaveStorageClearing(): void
	{
		Option::update('autosave', false);

		do_action('enqueue_block_editor_assets');

		$data = implode('', (array) wp_scripts()->get_data('wp-edit-post', 'after'));

		$this->assertStringNotContainsString('wp-autosave-', $data);
	}

	/** @testdox should default to the WordPress interval of 60 seconds */
	public function testDefaultInterval(): void
	{
		$this->assertSame(60, Autosave::effectiveInterval());
		$this->assertFalse(Autosave::hasExplicitConfig());
	}

	/** @testdox should apply a custom interval */
	public function testCustomInterval(): void
	{
		Option::update('autosave_interval', 30);

		$this->assertSame(30, Autosave::effectiveInterval());
	}

	/** @testdox should keep the "autosave" script registered when the feature is on */
	public function testScriptRegisteredWhenEnabled(): void
	{
		$this->instance->deregisterScripts();

		$this->assertTrue(wp_script_is('autosave', 'registered'));
	}

	/** @testdox should deregister the "autosave" script when the feature is off */
	public function testDeregisterScriptsWhenDisabled(): void
	{
		Option::update('autosave', false);

		$this->instance->deregisterScripts();

		$this->assertFalse(wp_script_is('autosave', 'registered'));
	}

	/** @testdox should remove the "autosave" post type support when the feature is off */
	public function testRemovePostTypeSupportWhenDisabled(): void
	{
		$postTypes = get_post_types_by_support('autosave');

		$this->assertContains('post', $postTypes);
		$this->assertTrue(post_type_supports('post', 'autosave'));

		Option::update('autosave', false);

		try {
			$this->instance->removePostTypeSupport();

			foreach ($postTypes as $postType) {
				$this->assertFalse(post_type_supports($postType, 'autosave'));
			}
		} finally {
			foreach ($postTypes as $postType) {
				add_post_type_support($postType, 'autosave');
			}
		}
	}

	/** @testdox should keep the "autosave" post type support when the feature is on */
	public function testKeepPostTypeSupportWhenEnabled(): void
	{
		$this->instance->removePostTypeSupport();

		$this->assertTrue(post_type_supports('post', 'autosave'));
	}

	/** @testdox should remove the Heartbeat autosave handler when the feature is off */
	public function testRemoveHeartbeatAutosaveWhenDisabled(): void
	{
		$this->addHeartbeatAutosave();

		Option::update('autosave', false);

		try {
			$this->instance->removeHeartbeatAutosave();

			$this->assertFalse(has_filter('heartbeat_received', 'heartbeat_autosave'));
		} finally {
			remove_filter('heartbeat_received', 'heartbeat_autosave', 500);
		}
	}

	/** @testdox should keep the Heartbeat autosave handler when the feature is on */
	public function testKeepHeartbeatAutosaveWhenEnabled(): void
	{
		$this->addHeartbeatAutosave();

		try {
			$this->instance->removeHeartbeatAutosave();

			$this->assertSame(500, has_filter('heartbeat_received', 'heartbeat_autosave'));
		} finally {
			remove_filter('heartbeat_received', 'heartbeat_autosave', 500);
		}
	}

	/** @testdox should keep the block editor settings unchanged when the feature is on */
	public function testBlockEditorSettingsWhenEnabled(): void
	{
		$this->assertSame(
			['someSetting' => 'value'],
			$this->instance->filterBlockEditorSettings(['someSetting' => 'value']),
		);
	}

	/** @testdox should disable the block editor autosave when the feature is off */
	public function testBlockEditorSettingsWhenDisabled(): void
	{
		Option::update('autosave', false);

		$this->assertSame(
			[
				'someSetting' => 'value',
				'autosaveInterval' => 0,
				'localAutosaveInterval' => 0,
			],
			$this->instance->filterBlockEditorSettings(['someSetting' => 'value']),
		);
	}

	/** @testdox should leave block editor settings unchanged when the value is not an array */
	public function testBlockEditorSettingsWithInvalidValue(): void
	{
		$this->assertSame('invalid', $this->instance->filterBlockEditorSettings('invalid'));
	}

	/** @testdox should add the Autosave values to the inline data */
	public function testInlineData(): void
	{
		$_GET['tab'] = 'admin';

		$data = $this->instance->inlineData(new InlineData());

		$this->assertFalse(isset($data['features']['autosave']));

		$_GET['tab'] = 'general';

		$data = $this->instance->inlineData(new InlineData());

		$this->assertSame(
			[
				'isLocked' => false,
				'interval' => 60,
				'defaultInterval' => 60,
				'minInterval' => 5,
				'maxInterval' => 3600,
			],
			$data['features']['autosave'],
		);
	}

	/** @testdox should respect a pre-defined AUTOSAVE_INTERVAL constant */
	public function testHookRespectsPredefinedConstant(): void
	{
		Option::update('autosave_interval', 30);
		self::markNativeConstantDefinedByPlugin('AUTOSAVE_INTERVAL', false);

		try {
			$hook = new Hook();
			$this->instance->hook($hook);

			$this->assertSame(60, AUTOSAVE_INTERVAL);
			$this->assertTrue(Autosave::hasExplicitConfig());
			$this->assertSame(60, Autosave::effectiveInterval());
		} finally {
			self::markNativeConstantDefinedByPlugin('AUTOSAVE_INTERVAL', true);
		}
	}

	/**
	 * @dataProvider dataInvalidValues
	 * @testdox should normalize invalid values to the default
	 *
	 * @param mixed $value The invalid value.
	 */
	public function testSanitizeInvalidValues($value): void
	{
		$this->assertSame(60, $this->instance->sanitize($value));
	}

	/**
	 * @dataProvider dataValidValues
	 * @testdox should normalize valid values
	 *
	 * @param mixed $value The valid value.
	 */
	public function testSanitizeValidValues($value, int $expected): void
	{
		$this->assertSame($expected, $this->instance->sanitize($value));
	}

	public function dataInvalidValues(): iterable
	{
		yield 'empty string' => [''];
		yield 'non-numeric' => ['abc'];
		yield 'negative number' => [-5];
		yield 'zero' => [0];
		yield 'decimal' => ['7.5'];
		yield 'below minimum' => [4];
		yield 'too large' => [999999];
		yield 'null' => [null];
	}

	public function dataValidValues(): iterable
	{
		yield 'integer' => [30, 30];
		yield 'numeric string' => ['120', 120];
		yield 'minimum' => [5, 5];
		yield 'maximum' => [3600, 3600];
	}

	private function addHeartbeatAutosave(): void
	{
		if (! function_exists('heartbeat_autosave')) {
			require_once ABSPATH . 'wp-admin/includes/misc.php';
		}

		add_filter('heartbeat_received', 'heartbeat_autosave', 500, 2);
	}
}
