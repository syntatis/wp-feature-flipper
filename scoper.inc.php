<?php

declare(strict_types=1);

use Syntatis\Codex\Companion\Clients\PHPScoperInc;

require __DIR__ . '/vendor/autoload.php';

/**
 * Generate the PHP-Scoper configuration.
 *
 * The patcher guards the UUID polyfill constants exposed on PHP 8.5+.
 * PHP-Scoper rewrites the `const` declarations into unguarded `define()`
 * calls, which raise a warning when the polyfill is loaded twice, such as
 * alongside the un-prefixed vendor autoloader during tests.
 */
return (new PHPScoperInc(__DIR__))
	->withPatcher(
		static function (string $filePath, string $prefix, string $content): string {
			if (basename($filePath) !== 'bootstrap85.php' || strpos($filePath, 'polyfill-uuid') === false) {
				return $content;
			}

			return (string) preg_replace_callback(
				'/^\\\\define\(\'([A-Z0-9_]+)\',\s*(.+?)\);$/m',
				static function (array $matches): string {
					return sprintf(
						'if (!\\defined(\'%1$s\')) { \\define(\'%1$s\', %2$s); }',
						$matches[1],
						$matches[2],
					);
				},
				$content,
			);
		},
	)
	->get();
