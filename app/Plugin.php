<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper;

use SFFV\Codex\Contracts\Extendable;
use SFFV\Codex\Settings\Settings;
use SFFV\Psr\Container\ContainerInterface;
use Syntatis\FeatureFlipper\Abilities\FeatureAbilities;
use Syntatis\FeatureFlipper\Abilities\FeatureCatalog;
use Syntatis\FeatureFlipper\Modules\Modules;

final class Plugin implements Extendable
{
	/** @inheritDoc */
	public function getInstances(ContainerInterface $container): iterable
	{
		$settings = $container->get(Settings::class);

		/**
		 * Capture the option types before the modules are loaded, so the
		 * constant overrides apply to the decisions made while modules
		 * register their hooks.
		 */
		$featureConfiguration = new FeatureConfiguration($settings);

		yield new Scripts();
		yield new SettingPage($container);
		yield new Upgrade();
		yield new FeatureAbilities(new FeatureCatalog($settings));

		/**
		 * Load and instantiate the plugin's modules.
		 *
		 * Instead of creating a loop, use `yield from` keyword to pass all items
		 * in the `Modules` to be iterated within this `Plugin` consumer.
		 *
		 * @see https://github.com/syntatis/codex/blob/main/app/Plugin.php
		 * @see https://www.php.net/manual/en/language.generators.syntax.php
		 */
		yield from new Modules($container);

		/**
		 * Yield the configuration last so its option filters run after the
		 * filters registered by the features, making the constant values
		 * authoritative over the stored option values.
		 */
		yield $featureConfiguration;

		/** @var InlineDataCollection $inlineData */
		$inlineData = $container->get(InlineDataCollection::class);
		$inlineData->add($featureConfiguration);

		/**
		 * Runs after all the plugin's modules have been loaded and instantiated.
		 *
		 * @param ContainerInterface $container The dependency injection container.
		 */
		do_action('syntatis/feature_flipper/init', $container);
	}
}
