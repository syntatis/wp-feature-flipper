<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use SFFV\Codex\Facades\App;
use SFFV\Codex\Settings\Settings;
use SFFV\Pimple\Container;
use SFFV\Pimple\Psr11\Container as Psr11Container;
use Syntatis\FeatureFlipper\SettingPage;
use WP_Screen;

use function get_current_screen;
use function set_current_screen;

/** @group setting-page */
class SettingPageTest extends WPTestCase
{
	/** @testdox should add the MCP help tab */
	public function testAddsHelpTabs(): void
	{
		set_current_screen('settings_page_' . App::name());

		$page = new SettingPage($this->container());
		$page->addHelpTab();

		$screen = get_current_screen();

		$this->assertInstanceOf(WP_Screen::class, $screen);

		$tabs = $screen->get_help_tabs();
		$aboutTab = $tabs[App::name() . '-about'] ?? null;
		$mcpTab = $tabs[App::name() . '-mcp'] ?? null;

		$this->assertIsArray($aboutTab);
		$this->assertSame('About', $aboutTab['title']);
		$this->assertStringContainsString('Feature Flipper', $aboutTab['content']);
		$this->assertIsArray($mcpTab);
		$this->assertSame('MCP', $mcpTab['title']);
		$this->assertArrayNotHasKey(App::name() . '-constants', $tabs);
		$this->assertStringContainsString(App::name() . '/list', $mcpTab['content']);
		$this->assertStringContainsString(App::name() . '/get', $mcpTab['content']);
		$this->assertStringContainsString(App::name() . '/update', $mcpTab['content']);
	}

	private function container(): Psr11Container
	{
		$pimple = new Container();
		$pimple[Settings::class] = static fn (): Settings => new Settings([]);

		return new Psr11Container($pimple);
	}
}
