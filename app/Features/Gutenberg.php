<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Helpers\Option;
use WP_Post;

use function array_filter;
use function array_values;
use function in_array;
use function is_array;
use function is_bool;
use function is_int;
use function is_string;

use const PHP_INT_MAX;

final class Gutenberg implements Hookable
{
	public function hook(Hook $hook): void
	{
		$hook->addAction('syntatis/feature_flipper/updated_options', [$this, 'stashOptions']);
		$hook->addFilter('use_block_editor_for_post', [$this, 'filterUseBlockEditorForPost'], PHP_INT_MAX, 2);
		$hook->addFilter(
			Option::hook('default:gutenberg_post_types'),
			static fn () => self::getPostTypes(),
			PHP_INT_MAX,
		);
		$hook->addFilter(
			Option::hook('gutenberg_post_types'),
			static fn ($value) => Option::patch(
				'gutenberg_post_types',
				is_array($value) ? array_filter($value, static fn ($v): bool => is_string($v)) : [],
				self::getPostTypes(),
			),
			PHP_INT_MAX,
		);
	}

	/**
	 * Stash the Gutenberg post types when the option changes.
	 *
	 * @param mixed $options List of option names that have been updated.
	 */
	public function stashOptions($options): void
	{
		if (! is_array($options) || ! in_array(Option::name('gutenberg_post_types'), $options, true)) {
			return;
		}

		Option::stash('gutenberg_post_types', self::getPostTypes());
	}

	/**
	 * Filter the value to determine whether to use the block editor for a post.
	 *
	 * @see https://developer.wordpress.org/reference/hooks/use_block_editor_for_post/
	 *
	 * @param mixed $value Whether to use the block editor for the post.
	 * @param mixed $post  Post ID or post object.
	 *
	 * @return mixed
	 */
	public function filterUseBlockEditorForPost($value, $post)
	{
		// If the Gutenberg feature is disabled, force the classic editor.
		if (! Option::isOn('gutenberg')) {
			return false;
		}

		if (! is_bool($value)) {
			return $value;
		}

		$wpPost = is_int($post) ? get_post($post) : $post;

		if (! $wpPost instanceof WP_Post) {
			return $value;
		}

		$postTypes = Option::get('gutenberg_post_types');
		$postTypes = is_array($postTypes) ? $postTypes : [];

		// phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps -- WordPress convention.
		return in_array($wpPost->post_type, $postTypes, true);
	}

	/** @phpstan-return list<string> */
	private static function getPostTypes(): array
	{
		return array_values(array_filter(
			get_post_types(['public' => true]),
			static fn ($key): bool => use_block_editor_for_post_type($key),
		));
	}
}
