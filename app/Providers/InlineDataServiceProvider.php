<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Providers;

use SFFV\Codex\Abstracts\ServiceProvider;
use Syntatis\FeatureFlipper\InlineData;
use Syntatis\FeatureFlipper\InlineDataCollection;

/**
 * Registers the plugin's inline data as a container service.
 */
final class InlineDataServiceProvider extends ServiceProvider
{
	public function register(): void
	{
		$collection = new InlineDataCollection();

		$this->container[InlineDataCollection::class] = static fn (): InlineDataCollection => $collection;
		$this->container[InlineData::class] = static fn (): InlineData => new InlineData($collection->all());
	}
}
