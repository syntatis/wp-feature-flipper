<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use Syntatis\FeatureFlipper\Features\PostEmbed;
use Syntatis\Tests\WPTestCase;

/**
 * @group feature-post-embed
 * @group module-general
 */
class PostEmbedTest extends WPTestCase
{
	/** @testdox should ignore values with unexpected types */
	public function testUnexpectedTypes(): void
	{
		$instance = new PostEmbed();

		$this->assertSame('invalid', $instance->disableResponseData('invalid'));
		$this->assertSame('invalid', $instance->disableEndpoint('invalid'));
		$this->assertSame('invalid', $instance->disableRewrite('invalid'));
		$this->assertSame('invalid', $instance->disableOnTinyEditor('invalid'));

		$instance->disableScriptDependencies('invalid');
	}
}
