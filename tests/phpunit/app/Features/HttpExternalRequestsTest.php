<?php

declare(strict_types=1);

namespace Syntatis\Tests\Features;

use ReflectionProperty;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Features\HttpExternalRequests;
use Syntatis\FeatureFlipper\Helpers\Option;
use Syntatis\FeatureFlipper\InlineData;
use Syntatis\Tests\WPTestCase;

use function define;
use function defined;

use const PHP_VERSION_ID;

/**
 * @group feature-external-http-requests
 * @group module-security
 */
class HttpExternalRequestsTest extends WPTestCase
{
	private Hook $hook;
	private HttpExternalRequests $instance;

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function set_up(): void
	{
		parent::set_up();

		$this->hook = new Hook();
		$this->instance = new HttpExternalRequests();
		$this->instance->hook($this->hook);

		self::resetStaticState();
	}

	// phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps -- WordPress convention.
	public function tear_down(): void
	{
		unset($_GET['tab']);

		parent::tear_down();
	}

	private static function resetStaticState(): void
	{
		foreach (['constantDefinedByPlugin', 'hostsDefinedByPlugin'] as $property) {
			$reflection = new ReflectionProperty(HttpExternalRequests::class, $property);

			if (PHP_VERSION_ID < 80100) {
				$reflection->setAccessible(true);
			}

			$reflection->setValue(null, false);
		}
	}

	/** @testdox should have the callbacks attached to hooks */
	public function testHook(): void
	{
		$this->assertSame(
			10,
			$this->hook->hasFilter(
				Option::hook('sanitize:http_accessible_hosts'),
				[$this->instance, 'sanitizeHosts'],
			),
		);
		$this->assertInstanceOf(InlineDataProvider::class, $this->instance);
	}

	/** @testdox should allow external requests by default */
	public function testDefaults(): void
	{
		$this->assertTrue(Option::isOn('http_external_requests'));
		$this->assertSame([], Option::get('http_accessible_hosts'));
		$this->assertTrue(HttpExternalRequests::allowsExternalRequests());
		$this->assertSame([], HttpExternalRequests::effectiveHosts());
		$this->assertFalse(HttpExternalRequests::hasExplicitBlockConfig());
		$this->assertFalse(HttpExternalRequests::hasExplicitHostsConfig());
	}

	/** @testdox should use the updated request and hosts options */
	public function testOptionsUpdated(): void
	{
		Option::update('http_external_requests', false);
		Option::update('http_accessible_hosts', ['api.wordpress.org', '*.example.com']);

		$this->assertFalse(HttpExternalRequests::allowsExternalRequests());
		$this->assertSame(
			['api.wordpress.org', '*.example.com'],
			HttpExternalRequests::effectiveHosts(),
		);

		Option::update('http_external_requests', true);

		$this->assertTrue(HttpExternalRequests::allowsExternalRequests());
	}

	/** @testdox should sanitize hosts values when they are saved */
	public function testOptionsAreSanitizedOnSave(): void
	{
		Option::update('http_external_requests', false);
		Option::update('http_accessible_hosts', "API.WordPress.org\nexample.com");

		$this->assertFalse(Option::isOn('http_external_requests'));
		$this->assertSame(
			['api.wordpress.org', 'example.com'],
			Option::get('http_accessible_hosts'),
		);
	}

	/** @testdox should add the values to the inline data on the security tab */
	public function testInlineData(): void
	{
		$_GET['tab'] = 'general';

		$data = $this->instance->inlineData(new InlineData());

		$this->assertFalse(isset($data['features']['externalHttpRequests']));

		$_GET['tab'] = 'security';
		Option::update('http_external_requests', false);
		Option::update('http_accessible_hosts', ['api.wordpress.org']);

		$data = $this->instance->inlineData(new InlineData());

		$this->assertSame(
			[
				'isLocked' => false,
				'isHostsLocked' => false,
				'isAllowed' => false,
				'hosts' => ['api.wordpress.org'],
			],
			$data['features']['externalHttpRequests'],
		);
	}

	/**
	 * @dataProvider dataSanitizeHosts
	 * @testdox should sanitize the accessible hosts value
	 *
	 * @param mixed        $value    The value to sanitize.
	 * @param list<string> $expected The expected sanitized list.
	 */
	public function testSanitizeHosts($value, array $expected): void
	{
		$this->assertSame($expected, $this->instance->sanitizeHosts($value));
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should define the blocking constants when requests are disabled
	 */
	public function testHookDefinesBlockConstants(): void
	{
		Option::update('http_external_requests', false);
		Option::update('http_accessible_hosts', ['api.wordpress.org', '*.example.com']);

		$this->instance->hook($this->hook);

		$this->assertTrue(defined('WP_HTTP_BLOCK_EXTERNAL'));
		$this->assertTrue(WP_HTTP_BLOCK_EXTERNAL);
		$this->assertTrue(defined('WP_ACCESSIBLE_HOSTS'));
		$this->assertSame('api.wordpress.org,*.example.com', WP_ACCESSIBLE_HOSTS);
		$this->assertFalse(HttpExternalRequests::allowsExternalRequests());
		$this->assertSame(
			['api.wordpress.org', '*.example.com'],
			HttpExternalRequests::effectiveHosts(),
		);
		$this->assertFalse(HttpExternalRequests::hasExplicitBlockConfig());
		$this->assertFalse(HttpExternalRequests::hasExplicitHostsConfig());
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should not define any constant when external requests are allowed
	 */
	public function testHookWithAllowedRequestsDefinesNoConstants(): void
	{
		Option::update('http_accessible_hosts', ['api.wordpress.org']);

		$this->instance->hook($this->hook);

		$this->assertFalse(defined('WP_HTTP_BLOCK_EXTERNAL'));
		$this->assertFalse(defined('WP_ACCESSIBLE_HOSTS'));
		$this->assertTrue(HttpExternalRequests::allowsExternalRequests());
		$this->assertFalse(HttpExternalRequests::hasExplicitBlockConfig());
		$this->assertFalse(HttpExternalRequests::hasExplicitHostsConfig());
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should respect constants defined outside the plugin
	 */
	public function testHookRespectsPredefinedConstants(): void
	{
		define('WP_HTTP_BLOCK_EXTERNAL', true);
		define('WP_ACCESSIBLE_HOSTS', 'api.wordpress.org');

		Option::update('http_external_requests', true);
		Option::update('http_accessible_hosts', ['example.com']);

		self::resetStaticState();
		$this->instance->hook($this->hook);

		$this->assertTrue(WP_HTTP_BLOCK_EXTERNAL);
		$this->assertSame('api.wordpress.org', WP_ACCESSIBLE_HOSTS);
		$this->assertFalse(HttpExternalRequests::allowsExternalRequests());
		$this->assertSame(['api.wordpress.org'], HttpExternalRequests::effectiveHosts());
		$this->assertTrue(HttpExternalRequests::hasExplicitBlockConfig());
		$this->assertTrue(HttpExternalRequests::hasExplicitHostsConfig());

		$_GET['tab'] = 'security';

		$data = $this->instance->inlineData(new InlineData());

		$this->assertSame(
			[
				'isLocked' => true,
				'isHostsLocked' => true,
				'isAllowed' => false,
				'hosts' => ['api.wordpress.org'],
			],
			$data['features']['externalHttpRequests'],
		);
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should respect a pre-defined false constant
	 */
	public function testHookRespectsPredefinedFalseConstant(): void
	{
		define('WP_HTTP_BLOCK_EXTERNAL', false);

		Option::update('http_external_requests', false);

		self::resetStaticState();
		$this->instance->hook($this->hook);

		$this->assertFalse(WP_HTTP_BLOCK_EXTERNAL);
		$this->assertTrue(HttpExternalRequests::allowsExternalRequests());
		$this->assertTrue(HttpExternalRequests::hasExplicitBlockConfig());
	}

	/**
	 * @preserveGlobalState disabled
	 * @runInSeparateProcess
	 * @testdox should lock the control when the constant is defined after the plugin hook
	 */
	public function testHookDetectsConstantDefinedLater(): void
	{
		$this->instance->hook($this->hook);

		$this->assertFalse(HttpExternalRequests::hasExplicitBlockConfig());

		define('WP_HTTP_BLOCK_EXTERNAL', true);

		$this->assertTrue(HttpExternalRequests::hasExplicitBlockConfig());
		$this->assertFalse(HttpExternalRequests::allowsExternalRequests());

		$_GET['tab'] = 'security';

		$data = $this->instance->inlineData(new InlineData());

		$this->assertTrue($data['features']['externalHttpRequests']['isLocked']);
		$this->assertFalse($data['features']['externalHttpRequests']['isAllowed']);
	}

	public function dataSanitizeHosts(): iterable
	{
		yield 'array' => [
			['api.wordpress.org', 'downloads.wordpress.org'],
			['api.wordpress.org', 'downloads.wordpress.org'],
		];

		yield 'lowercased and trimmed' => [
			[' API.WordPress.org ', '*.Example.com'],
			['api.wordpress.org', '*.example.com'],
		];

		yield 'duplicates removed' => [
			['example.com', 'EXAMPLE.COM'],
			['example.com'],
		];

		yield 'comma separated string' => [
			'api.wordpress.org, downloads.wordpress.org',
			['api.wordpress.org', 'downloads.wordpress.org'],
		];

		yield 'newline separated string' => [
			"api.wordpress.org\ndownloads.wordpress.org",
			['api.wordpress.org', 'downloads.wordpress.org'],
		];

		yield 'full URLs' => [
			['https://api.wordpress.org/v1', 'http://example.com'],
			['api.wordpress.org', 'example.com'],
		];

		yield 'invalid entries discarded' => [
			['not a host', 'example.com/path', '', 'example.com.'],
			['example.com'],
		];

		yield 'non-string entries discarded' => [
			[123, null, 'example.com'],
			['example.com'],
		];

		yield 'empty string' => ['', []];
		yield 'null' => [null, []];
		yield 'boolean' => [true, []];
	}
}
