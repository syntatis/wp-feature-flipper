<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use Syntatis\FeatureFlipper\Features\PasswordReset;
use Syntatis\Tests\WPTestCase;

/**
 * @group feature-password-reset
 * @group module-security
 */
class PasswordResetTest extends WPTestCase
{
	/** @testdox should remove the lost password text */
	public function testRemoveLostPasswordText(): void
	{
		$this->assertSame('', PasswordReset::removeLostPasswordText('Lost your password?'));
		$this->assertSame('Other text', PasswordReset::removeLostPasswordText('Other text'));
	}

	/** @testdox should ignore values with unexpected types */
	public function testRemoveLostPasswordTextUnexpectedType(): void
	{
		$this->assertSame(['invalid'], PasswordReset::removeLostPasswordText(['invalid']));
	}
}
