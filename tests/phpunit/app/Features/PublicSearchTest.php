<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use Syntatis\FeatureFlipper\Features\PublicSearch;
use Syntatis\Tests\WPTestCase;

/**
 * @group feature-public-search
 * @group module-site
 */
class PublicSearchTest extends WPTestCase
{
	/** @testdox should ignore values with unexpected types */
	public function testDisableEndpointUnexpectedTypes(): void
	{
		$this->assertSame(
			'result',
			PublicSearch::disableEndpoint('result', 'invalid', 'invalid'),
		);
	}
}
