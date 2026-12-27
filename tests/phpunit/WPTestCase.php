<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use ReflectionProperty;
use Syntatis\FeatureFlipper\Helpers\NativeConstant;
use WP_UnitTestCase;
use Yoast\WPTestUtils\Helpers\ExpectOutputHelper;

use const PHP_VERSION_ID;

abstract class WPTestCase extends WP_UnitTestCase
{
	use ExpectOutputHelper;

	/**
	 * Mark a native constant as plugin-defined or external in tests.
	 *
	 * @internal
	 */
	protected static function markNativeConstantDefinedByPlugin(string $name, bool $defined): void
	{
		self::setNativeConstantState('pluginDefined', $name, $defined);
		self::setNativeConstantState('definedAtBoot', $name, ! $defined);
	}

	/**
	 * Set a NativeConstant static state entry by reflection.
	 *
	 * @internal
	 */
	private static function setNativeConstantState(string $property, string $name, bool $value): void
	{
		$reflection = new ReflectionProperty(NativeConstant::class, $property);

		if (PHP_VERSION_ID < 80100) {
			$reflection->setAccessible(true);
		}

		/** @var array<string,bool> $state */
		$state = $reflection->getValue();

		if ($value) {
			$state[$name] = true;
		} else {
			unset($state[$name]);
		}

		$reflection->setValue(null, $state);
	}
}
