<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Features\AttachmentSlug;
use Syntatis\Tests\WPTestCase;

use function apply_filters;

/**
 * @group feature-attachment
 * @group module-media
 */
class AttachmentSlugTest extends WPTestCase
{
	private Hook $hook;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->hook = new Hook();
		$instance = new AttachmentSlug();
		$instance->hook($this->hook);
	}

	/** @testdox should have callback attached to hooks */
	public function testHook(): void
	{
		$this->assertSame(
			99,
			$this->hook->hasFilter('wp_unique_post_slug', [AttachmentSlug::class, 'generateUuid']),
		);
	}

	/** @testdox should replace the attachment slug with a UUID */
	public function testGenerateUuid(): void
	{
		$slug = apply_filters('wp_unique_post_slug', 'my-attachment', 12, 'inherit', 'attachment');

		$this->assertNotSame('my-attachment', $slug);
		$this->assertMatchesRegularExpression(
			'/^[0-9a-f]{8}-[0-9a-f]{4}-5[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
			$slug,
		);
	}

	/** @testdox should leave slugs for other post types unchanged */
	public function testNonAttachmentPostType(): void
	{
		$this->assertSame(
			'my-post',
			apply_filters('wp_unique_post_slug', 'my-post', 12, 'publish', 'post'),
		);
	}

	/** @testdox should leave an existing UUID unchanged */
	public function testExistingUuid(): void
	{
		$uuid = '3f2b4f3c-8f2a-5d4b-9c1a-8f2a5d4b9c1a';

		$this->assertSame(
			$uuid,
			apply_filters('wp_unique_post_slug', $uuid, 12, 'inherit', 'attachment'),
		);
	}

	/** @testdox should leave values with unexpected types unchanged */
	public function testUnexpectedTypes(): void
	{
		$this->assertSame(
			['invalid'],
			apply_filters('wp_unique_post_slug', ['invalid'], 12, 'inherit', 'attachment'),
		);
		$this->assertSame(
			'my-attachment',
			apply_filters('wp_unique_post_slug', 'my-attachment', 12, 'inherit', ['attachment']),
		);
	}
}
