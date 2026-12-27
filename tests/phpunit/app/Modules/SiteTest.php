<?php

declare(strict_types=1);

namespace Syntatis\Tests\Modules;

use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\FeatureFlipper\Modules\Site;
use Syntatis\Tests\WPTestCase;

use function apply_filters;

/** @group module-site */
class SiteTest extends WPTestCase
{
	private Hook $hook;
	private Site $instance;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		Option::update('scripts_version', false);

		$this->hook = new Hook();
		$this->instance = new Site();
		$this->instance->hook($this->hook);
	}

	/** @testdox should leave script and style URLs with unexpected types unchanged */
	public function testFilterUnexpectedTypes(): void
	{
		$this->assertSame(['invalid'], apply_filters('script_loader_src', ['invalid'], 'handle'));
		$this->assertSame(['invalid'], apply_filters('style_loader_src', ['invalid'], 'handle'));
	}
}
