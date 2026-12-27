<?php

declare(strict_types=1);

namespace Syntatis\Tests;

use ArrayAccess;
use SFFV\Pimple\Container;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\InlineData;
use Syntatis\FeatureFlipper\InlineDataCollection;
use Syntatis\FeatureFlipper\Providers\InlineDataServiceProvider;

class InlineDataTest extends WPTestCase
{
	private InlineData $instance;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->instance = new InlineData();
	}

	/** @testdox should return the site url */
	public function testGetOffsetSiteURL(): void
	{
		$this->assertEquals(get_site_url(), $this->instance['$wp']['siteUrl']);
	}

	/** @testdox should run the registered providers when serialized */
	public function testSerializeRunsProviders(): void
	{
		$provider = new class implements InlineDataProvider {
			public function inlineData(ArrayAccess $data): ArrayAccess
			{
				$data['custom'] = 'value';

				return $data;
			}
		};

		$data = (new InlineData([$provider]))->jsonSerialize();

		$this->assertSame('value', $data['custom']);
	}

	/** @testdox should ignore inline data added through an external hook */
	public function testIgnoresExternalInlineDataHook(): void
	{
		$called = false;

		add_filter(
			'syntatis/feature_flipper/inline_data',
			static function (ArrayAccess $data) use (&$called): ArrayAccess {
				$called = true;
				$data['external'] = 'value';

				return $data;
			},
		);

		$data = (new InlineData())->jsonSerialize();

		$this->assertFalse($called);
		$this->assertArrayNotHasKey('external', $data);
	}

	/** @testdox should wire the inline data collection into the container service */
	public function testServiceProviderWiresInlineData(): void
	{
		$pimple = new Container();

		(new InlineDataServiceProvider($pimple))->register();

		$provider = new class implements InlineDataProvider {
			public function inlineData(ArrayAccess $data): ArrayAccess
			{
				$data['custom'] = 'value';

				return $data;
			}
		};

		$pimple[InlineDataCollection::class]->add($provider);

		$data = $pimple[InlineData::class]->jsonSerialize();

		$this->assertSame('value', $data['custom']);
	}
}
