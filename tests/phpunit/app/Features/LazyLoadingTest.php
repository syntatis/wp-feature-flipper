<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Features\LazyLoading;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\Tests\WPTestCase;

use function add_filter;
use function apply_filters;
use function remove_all_filters;
use function wp_get_loading_optimization_attributes;
use function wp_img_tag_add_loading_optimization_attrs;
use function wp_omit_loading_attr_threshold;

use const PHP_INT_MAX;

/**
 * @group feature-lazy-loading
 * @group module-site
 */
class LazyLoadingTest extends WPTestCase
{
	private Hook $hook;
	private LazyLoading $instance;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->hook = new Hook();
		$this->instance = new LazyLoading();
		$this->instance->hook($this->hook);
	}

	/** @testdox should have callbacks attached to hooks */
	public function testHook(): void
	{
		$this->assertSame(
			PHP_INT_MAX,
			$this->hook->hasFilter(
				'wp_lazy_loading_enabled',
				[$this->instance, 'filterLazyLoadingEnabled'],
			),
		);
		$this->assertSame(
			PHP_INT_MAX,
			$this->hook->hasFilter(
				'wp_omit_loading_attr_threshold',
				[$this->instance, 'filterOmitLoadingAttrThreshold'],
			),
		);
		$this->assertSame(
			10,
			$this->hook->hasFilter(
				Option::hook('sanitize:lazy_loading_threshold'),
				[$this->instance, 'sanitizeThreshold'],
			),
		);
	}

	/** @testdox should enable lazy loading for images and iframes by default */
	public function testDefault(): void
	{
		$this->assertTrue(Option::isOn('lazy_loading'));
		$this->assertTrue(Option::isOn('lazy_loading_images'));
		$this->assertTrue(Option::isOn('lazy_loading_iframes'));
		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'iframe', 'the_content'));
	}

	/** @testdox should leave tags other than images and iframes untouched */
	public function testOtherTags(): void
	{
		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'video', 'the_content'));
		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', false, 'video', 'the_content'));
	}

	/** @testdox should disable lazy loading for images and iframes when switched off */
	public function testDisabled(): void
	{
		Option::update('lazy_loading', false);

		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'iframe', 'the_content'));
	}

	/** @testdox should disable lazy loading for images only */
	public function testImagesDisabled(): void
	{
		Option::update('lazy_loading_images', false);

		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'iframe', 'the_content'));
	}

	/** @testdox should disable lazy loading for iframes only */
	public function testIframesDisabled(): void
	{
		Option::update('lazy_loading_iframes', false);

		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'iframe', 'the_content'));
	}

	/** @testdox should respect a decision made by another filter */
	public function testRespectsOtherFilters(): void
	{
		add_filter('wp_lazy_loading_enabled', '__return_false', 1);

		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
	}

	/** @testdox should honor the disabled setting over another filter enabling it */
	public function testDisabledOverridesOtherFilters(): void
	{
		add_filter('wp_lazy_loading_enabled', '__return_true', 10);

		Option::update('lazy_loading', false);

		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
	}

	/** @testdox should respect a stored option value filtered by another plugin */
	public function testInheritedOptionValue(): void
	{
		Option::update('lazy_loading', false);

		$this->assertFalse(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));

		add_filter('option_' . Option::name('lazy_loading'), '__return_true');

		$this->assertTrue(Option::isOn('lazy_loading'));
		$this->assertTrue(apply_filters('wp_lazy_loading_enabled', true, 'img', 'the_content'));
	}

	/** @testdox should respect an option default provided by another filter */
	public function testInheritedDefaultOptionValue(): void
	{
		add_filter(
			'default_option_' . Option::name('lazy_loading_threshold_enabled'),
			'__return_true',
			20,
		);

		Option::update('lazy_loading_threshold', 1);

		$this->assertTrue(Option::isOn('lazy_loading_threshold_enabled'));
		$this->assertSame(1, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should let another filter decide the loading attribute value */
	public function testAllowsOtherFilterToDecideAttributeValue(): void
	{
		add_filter('wp_img_tag_add_loading_attr', static fn (): string => 'eager');

		$image = wp_img_tag_add_loading_optimization_attrs(
			'<img src="https://example.com/image.jpg" width="800" height="600">',
			'the_content',
		);

		$this->assertStringContainsString(' loading="eager"', $image);
	}

	/** @testdox should not strip a loading attribute already in the markup */
	public function testKeepsExistingLoadingAttribute(): void
	{
		Option::update('lazy_loading', false);

		$image = wp_img_tag_add_loading_optimization_attrs(
			'<img src="https://example.com/image.jpg" width="800" height="600" loading="eager">',
			'the_content',
		);

		$this->assertStringContainsString(' loading="eager"', $image);
	}

	/** @testdox should not add a loading attribute when disabled, even if another filter requests one */
	public function testDisabledSkipsOtherFilterAttribute(): void
	{
		Option::update('lazy_loading', false);

		add_filter('wp_img_tag_add_loading_attr', static fn (): string => 'lazy');

		$image = wp_img_tag_add_loading_optimization_attrs(
			'<img src="https://example.com/image.jpg" width="800" height="600">',
			'the_content',
		);

		$this->assertStringNotContainsString(' loading=', $image);
	}

	/** @testdox should omit the loading attribute when disabled */
	public function testLoadingOptimizationAttributesDisabled(): void
	{
		$attr = ['width' => 800, 'height' => 600];

		$enabled = wp_get_loading_optimization_attributes('img', $attr, 'test');
		$this->assertSame('lazy', $enabled['loading'] ?? null);

		Option::update('lazy_loading', false);

		$disabled = wp_get_loading_optimization_attributes('img', $attr, 'test');
		$this->assertArrayNotHasKey('loading', $disabled);
	}

	/** @testdox should use the WordPress default threshold by default */
	public function testDefaultThreshold(): void
	{
		$this->assertFalse(Option::isOn('lazy_loading_threshold_enabled'));
		$this->assertSame(3, Option::get('lazy_loading_threshold'));
		$this->assertSame(3, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should ignore values with unexpected types */
	public function testFilterUnexpectedTypes(): void
	{
		$this->assertSame('yes', $this->instance->filterLazyLoadingEnabled('yes', 'img'));
		$this->assertTrue($this->instance->filterLazyLoadingEnabled(true, ['img']));
		$this->assertSame('3', $this->instance->filterOmitLoadingAttrThreshold('3'));
	}

	/** @testdox should pass a custom threshold to WordPress */
	public function testCustomThreshold(): void
	{
		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 1);

		$this->assertSame(1, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should respect the threshold set by another filter when using the automatic threshold */
	public function testThresholdRespectsOtherFilters(): void
	{
		add_filter('wp_omit_loading_attr_threshold', static fn (): int => 5);

		$this->assertSame(5, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should override the threshold set by another filter with a custom threshold */
	public function testCustomThresholdOverridesOtherFilters(): void
	{
		add_filter('wp_omit_loading_attr_threshold', static fn (): int => 5);

		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 1);

		$this->assertSame(1, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should allow zero to load every content media element lazily */
	public function testZeroThreshold(): void
	{
		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 0);

		$this->assertSame(0, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should not apply the custom threshold when lazy loading is switched off */
	public function testThresholdWhenDisabled(): void
	{
		Option::update('lazy_loading', false);
		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 1);

		$this->assertSame(3, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should fall back to the WordPress default when the stored threshold is invalid */
	public function testInvalidThreshold(): void
	{
		remove_all_filters(Option::hook('sanitize:lazy_loading_threshold'));

		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 500);

		$this->assertSame(3, wp_omit_loading_attr_threshold(true));
	}

	/** @testdox should apply the threshold repeatedly without side effects */
	public function testThresholdIdempotent(): void
	{
		Option::update('lazy_loading_threshold_enabled', true);
		Option::update('lazy_loading_threshold', 2);

		for ($i = 0; $i < 3; $i++) {
			$this->assertSame(2, wp_omit_loading_attr_threshold(true));
		}

		$this->assertSame(2, Option::get('lazy_loading_threshold'));
	}

	/**
	 * @dataProvider dataSanitizeThreshold
	 * @testdox should sanitize the threshold value
	 *
	 * @param mixed $value    The value to sanitize.
	 * @param int   $expected The expected sanitized value.
	 */
	public function testSanitizeThreshold($value, int $expected): void
	{
		$this->assertSame($expected, $this->instance->sanitizeThreshold($value));
	}

	public static function dataSanitizeThreshold(): iterable
	{
		yield 'default' => [3, 3];
		yield 'zero' => [0, 0];
		yield 'boundary maximum' => [100, 100];
		yield 'decimal truncated' => [3.7, 3];
		yield 'numeric string' => ['5', 5];
		yield 'negative' => [-1, 3];
		yield 'above maximum' => [101, 3];
		yield 'non numeric' => ['abc', 3];
		yield 'null' => [null, 3];
	}
}
