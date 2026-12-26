<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use SFFV\Codex\Settings\Settings;
use SFFV\Pimple\Container;
use SFFV\Pimple\Psr11\Container as Psr11Container;
use Syntatis\FeatureFlipper\Plugin;
use Syntatis\FeatureFlipper\SettingPage;

class PluginTest extends WPTestCase
{
	/** @testdox should construct the setting page with the container */
	public function testSettingPageReceivesContainer(): void
	{
		$pimple = new Container();
		$pimple[Settings::class] = static fn (): Settings => new Settings([]);

		$instances = (new Plugin())->getInstances(new Psr11Container($pimple));

		$instances->rewind();
		$instances->next();

		$this->assertInstanceOf(SettingPage::class, $instances->current());
	}
}
