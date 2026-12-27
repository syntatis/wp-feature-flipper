<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use SFFV\Symfony\Component\Uid\Uuid;
use Throwable;

use function is_string;

final class AttachmentSlug implements Hookable
{
	public function hook(Hook $hook): void
	{
		$hook->addFilter('wp_unique_post_slug', [self::class, 'generateUuid'], 99, 4);
	}

	/**
	 * Replace the attachment slug with a deterministic UUID.
	 *
	 * The filter arguments come from WordPress and may be altered
	 * by other plugins, so the values are validated before use.
	 * The original slug is returned unchanged when the arguments
	 * cannot be handled.
	 *
	 * @param mixed $slug
	 * @param mixed $id
	 * @param mixed $status
	 * @param mixed $type
	 *
	 * @return mixed
	 */
	public static function generateUuid($slug, $id, $status, $type)
	{
		if (! is_string($slug) || ! is_string($type)) {
			return $slug;
		}

		if ($type !== 'attachment' || Uuid::isValid($slug)) {
			return $slug;
		}

		try {
			return (string) Uuid::v5(Uuid::fromString(Uuid::NAMESPACE_URL), $slug);
		} catch (Throwable $th) {
			return $slug;
		}
	}
}
