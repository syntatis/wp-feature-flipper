<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features;

use ArrayAccess;
use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Helpers\Option;

use function array_merge;
use function array_unique;
use function array_values;
use function constant;
use function define;
use function defined;
use function implode;
use function is_array;
use function is_string;
use function preg_match;
use function preg_split;
use function str_contains;
use function strtolower;
use function trim;
use function wp_parse_url;

use const PHP_URL_HOST;

/**
 * Controls outbound HTTP requests through the constants WordPress
 * provides for blocking external URLs.
 *
 * When external requests are disabled, the plugin defines the
 * `WP_HTTP_BLOCK_EXTERNAL` constant as true. Requests to the site
 * itself remain allowed, and hosts listed in `WP_ACCESSIBLE_HOSTS`
 * remain reachable. When enabled, the constant is left undefined so
 * WordPress's built-in behavior applies.
 *
 * Any constant defined outside the plugin is respected and left
 * untouched. In that case, the related control is locked so the
 * plugin does not appear to change behavior it cannot override.
 *
 * @see https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#block-external-url-requests
 */
final class HttpExternalRequests implements Hookable, InlineDataProvider
{
	/** Whether this plugin defined `WP_HTTP_BLOCK_EXTERNAL`. */
	private static bool $constantDefinedByPlugin = false;

	/** Whether this plugin defined `WP_ACCESSIBLE_HOSTS`. */
	private static bool $hostsDefinedByPlugin = false;

	public function hook(Hook $hook): void
	{
		$hook->addFilter(
			Option::hook('sanitize:http_accessible_hosts'),
			[$this, 'sanitizeHosts'],
			10,
			1,
		);

		$isAllowed = self::allowsExternalRequests();

		if (! defined('WP_HTTP_BLOCK_EXTERNAL') && ! $isAllowed) {
			define('WP_HTTP_BLOCK_EXTERNAL', true);
			self::$constantDefinedByPlugin = true;
		}

		if ($isAllowed || defined('WP_ACCESSIBLE_HOSTS')) {
			return;
		}

		$hosts = self::effectiveHosts();

		if ($hosts !== []) {
			define('WP_ACCESSIBLE_HOSTS', implode(',', $hosts));
			self::$hostsDefinedByPlugin = true;
		}
	}

	/**
	 * Whether `WP_HTTP_BLOCK_EXTERNAL` is managed outside the plugin.
	 */
	public static function hasExplicitBlockConfig(): bool
	{
		return defined('WP_HTTP_BLOCK_EXTERNAL') && ! self::$constantDefinedByPlugin;
	}

	/**
	 * Whether `WP_ACCESSIBLE_HOSTS` is managed outside the plugin.
	 */
	public static function hasExplicitHostsConfig(): bool
	{
		return defined('WP_ACCESSIBLE_HOSTS') && ! self::$hostsDefinedByPlugin;
	}

	/**
	 * Whether external HTTP requests are currently allowed.
	 */
	public static function allowsExternalRequests(): bool
	{
		if (defined('WP_HTTP_BLOCK_EXTERNAL')) {
			return ! (bool) constant('WP_HTTP_BLOCK_EXTERNAL');
		}

		return Option::isOn('http_external_requests');
	}

	/**
	 * Retrieve the effective list of accessible hosts.
	 *
	 * @return list<string>
	 */
	public static function effectiveHosts(): array
	{
		if (defined('WP_ACCESSIBLE_HOSTS')) {
			return self::normalizeHosts(constant('WP_ACCESSIBLE_HOSTS'));
		}

		return self::normalizeHosts(Option::get('http_accessible_hosts'));
	}

	/**
	 * Provide the external HTTP request values to the plugin's inline data.
	 *
	 * @phpstan-param ArrayAccess<string,mixed> $data
	 *
	 * @phpstan-return ArrayAccess<string,mixed>
	 */
	public function inlineData(ArrayAccess $data): ArrayAccess
	{
		$tab = $_GET['tab'] ?? null;

		if ($tab !== null && $tab !== 'security') {
			return $data;
		}

		$features = $data['features'] ?? [];
		$data['features'] = array_merge(
			is_array($features) ? $features : [],
			[
				'externalHttpRequests' => [
					'isLocked' => self::hasExplicitBlockConfig(),
					'isHostsLocked' => self::hasExplicitHostsConfig(),
					'isAllowed' => self::allowsExternalRequests(),
					'hosts' => self::effectiveHosts(),
				],
			],
		);

		return $data;
	}

	/**
	 * Sanitize the accessible hosts option value.
	 *
	 * @param mixed $value The value to sanitize.
	 *
	 * @return list<string>
	 */
	public function sanitizeHosts($value): array
	{
		return self::normalizeHosts($value);
	}

	/**
	 * Normalize a hosts value into a list of unique hostnames.
	 *
	 * Accepts an array of hosts or a string with hosts separated by
	 * commas or whitespace. Invalid entries are discarded.
	 *
	 * @param mixed $value The value to normalize.
	 *
	 * @return list<string>
	 */
	private static function normalizeHosts($value): array
	{
		$items = [];

		if (is_string($value)) {
			$split = preg_split('/[\s,]+/', $value);

			if (is_array($split)) {
				$items = $split;
			}
		} elseif (is_array($value)) {
			$items = $value;
		}

		$hosts = [];

		foreach ($items as $host) {
			if (! is_string($host)) {
				continue;
			}

			$normalized = self::normalizeHost($host);

			if ($normalized === null) {
				continue;
			}

			$hosts[] = $normalized;
		}

		return array_values(array_unique($hosts));
	}

	/**
	 * Normalize a single host entry.
	 *
	 * Full URLs are reduced to their host, and wildcard patterns such
	 * as `*.wordpress.org` are preserved.
	 */
	private static function normalizeHost(string $host): ?string
	{
		$host = trim($host);

		if ($host === '') {
			return null;
		}

		if (str_contains($host, '://')) {
			$parsed = wp_parse_url($host, PHP_URL_HOST);

			if (! is_string($parsed)) {
				return null;
			}

			$host = $parsed;
		}

		$host = strtolower(trim($host, " \t\n\r\0\x0B/"));
		$host = trim($host, '.');

		if ($host === '' || preg_match('/^[a-z0-9*._-]+$/', $host) !== 1) {
			return null;
		}

		return $host;
	}
}
