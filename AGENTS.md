# AGENTS.md

This repository is the **Feature Flipper** WordPress plugin. Users can toggle core WordPress features on or off from a settings screen: Comments, Gutenberg, Emojis, XML-RPC, Feeds, Updates, Cron, Heartbeat, and more.

## Project Shape

- [syntatis-feature-flipper.php](syntatis-feature-flipper.php): the WordPress plugin bootstrap file (plugin header, constants, and bootstrapping).
- [app](app): application classes under `Syntatis\FeatureFlipper\`.
  - [app/Modules](app/Modules): feature groups — `Admin`, `Advanced`, `General`, `Media`, `Security`, `Site`.
  - [app/Features](app/Features): individual feature implementations.
  - [app/Abilities](app/Abilities): WordPress Abilities API integration for MCP clients.
  - [app/Helpers](app/Helpers): static helper classes.
  - [app/Concerns](app/Concerns): traits; [app/Contracts](app/Contracts): interfaces.
- [inc](inc): bootstrap wiring, configuration, settings, and views.
  - [inc/bootstrap](inc/bootstrap): `app.php`, `dev.php`, and `providers.php`.
  - [inc/settings/all.php](inc/settings/all.php): declarative setting definitions.
  - [inc/config/app.php](inc/config/app.php): plugin configuration.
  - [inc/functions](inc/functions): polyfills and other function helpers.
  - [inc/views](inc/views): server-rendered templates.
  - [inc/languages](inc/languages): translation files and the POT file.
- [src](src): front-end source (React/JSX and SCSS) compiled by `@wordpress/scripts` into `dist/assets`.
- [tests/phpunit](tests/phpunit): PHPUnit tests under `Syntatis\Tests\`; paths mirror the `app` structure.
- [vendor](vendor): Composer dependencies. [dist](dist): build output (scoped autoloader and compiled assets).

## General Coding Guidelines

### Language, style, and compatibility

- Follow [PSR-12](https://www.php-fig.org/psr/psr-12/) for general coding style, and refer to `phpcs.xml.dist` for the additional rules.
- Follow [PSR-4](https://www.php-fig.org/psr/psr-4/) for class autoloading and namespaces.
  - `Syntatis\FeatureFlipper\` for product code.
  - `Syntatis\Tests\` for tests.
  - `SFFV\` for scoped third-party classes (PHP-Scoper output).
- Follow **SOLID** principles with some common design patterns like "Decorator", "Facade", "Adapter", etc. when applicable to ensure maintainable and testable code.
- Use **PHP 7.4+** compatible syntax and features, including typed properties, arrow functions, and null coalescing assignment.
- Use `declare(strict_types=1);` in first-party PHP files, except for files that are excluded in `phpcs.xml.dist`.
- Ultimately, always KISS (Keep It Simple, Stupid) and avoid over-engineering.

### Architecture and testability

- Prefer small, direct changes in the owning module or feature class.
- Only add an abstraction when it removes real duplication or matches an existing local pattern.
- Only add an interface when there is a real boundary with more than one implementation.
- Prefer injecting a concrete service owned by this project; resolve dependencies from the PSR-11 container (`SFFV\Psr\Container\ContainerInterface`).
- Classes that use I/O (filesystem, HTTP, WP-CLI) should accept those collaborators instead of creating them internally.

### Codex framework conventions

The plugin is built on the [Codex framework](https://github.com/syntatis/codex) (`syntatis/codex`). Third-party classes, including Codex itself, are scoped into the runtime under the `SFFV` prefix.

- **Hooks**: implement `SFFV\Codex\Contracts\Hookable` and register callbacks in `hook(Hook $hook)` with `$hook->addAction()` / `$hook->addFilter()`.
- **Composition**: implement `SFFV\Codex\Contracts\Extendable` and return child instances from `getInstances(ContainerInterface $container)` using `yield`.
- **Modules** (`app/Modules/*`) are `Hookable` and `Extendable`: they register their own hooks and yield their feature instances.
- **Settings**: define options declaratively in `inc/settings/all.php` using `SFFV\Codex\Settings\Setting`.
- **Options**: read and write options through `Syntatis\FeatureFlipper\Helpers\Option` (`get`, `isOn`, `update`, `add`, `delete`).
- Static-only helper classes use the `Syntatis\FeatureFlipper\Concerns\DontInstantiate` trait.
- Use the `SFFV\Codex\Facades\App` / `Config` facades for paths, URLs, and config instead of hard-coding them.

### WordPress security and context

- In plugin code, preserve WordPress security practices:
  - Validate and sanitize input.
  - Escape output.
  - Check capabilities and nonces where applicable.
  - Prefer WordPress APIs for URLs, redirects, options, hooks, and plugin metadata.
- Validate data at the boundary and escape only when emitting output.
- Treat values received by WordPress hook callbacks as untrusted. WordPress
  hooks are not strict type boundaries, and other plugins can change filtered
  values or pass unexpected action arguments. Accept mixed values where needed,
  validate them at runtime before use, and return the original filtered value
  unchanged when it cannot be handled safely.

### Error handling

- Fail gracefully and fall back to a safe default (e.g., return the original value from a filter callback).
- Use `try/catch` around code that can throw; catch `Throwable` where a broad guard is appropriate.
- If a function or method can throw an exception, document it in the docblock with `@throws`.

## Tooling

The project uses Composer and npm scripts.

PHP (requires PHP 7.4+ locally):

- `composer install` — install PHP dependencies.
- `composer lint` — check coding standards with PHPCS.
- `composer format` — auto-fix coding-standard violations with PHPCBF.
- `composer analyze` — run PHPStan static analysis (level 10).
- `composer make-pot` — regenerate `inc/languages/syntatis-feature-flipper.pot`.
- `composer scope` — regenerate the scoped dependencies (PHP-Scoper).
- `composer build` — build the production plugin (scope + POT).

JavaScript/React (see `.nvmrc` for the Node.js version):

- `npm install` — install front-end dependencies.
- `npm run build` — production build into `dist/assets`.
- `npm start` — watch/dev build into `dist/assets`.
- `npm run lint:js`, `npm run lint:css` — lint JavaScript and SCSS.
- `npm run format` — format JavaScript/SCSS.

Local WordPress environment (`@wordpress/env`):

- `npm run wp-env:start` — start the site [http://localhost:8801](http://localhost:8801).
- `npm run wp-env:start-tests` — start the tests environment on port 8901.
- `npm run wp-env:tests` — run PHPUnit inside the tests environment.
- `npm run wp-env:destroy` — tear down the development environment.
- `npm run wp-env:destroy-tests` — tear down the tests environment.

## Testing and validation

- PHPUnit configuration lives in `phpunit.xml.dist` (testsuite `app` under `tests/phpunit/app/`, bootstrap `tests/phpunit/bootstrap.php`).
- Test classes extend `Syntatis\Tests\WPTestCase` (a `WP_UnitTestCase` wrapper) and live under `tests/phpunit/app/`, mirroring `app/` — e.g. `app/Features/Comments.php` is covered by `tests/phpunit/app/Features/CommentsTest.php`.
- Run tests inside the WordPress test environment: `npm run wp-env:tests`.
- After changing production PHP, run the narrowest useful test first, then broader validation:
  - Coding standards: `composer lint` (or `composer format` to auto-fix).
  - Static analysis: `composer analyze`.
  - Scoping or release packaging: `composer scope` or `composer build`.

## Code Comments and Docblocks

Write code comments and docblocks in a concise, clear, and practical style.

- Explain **why the code exists, what it is intended to do, or an important constraint**, rather than simply restating what the code does.
- Start with the main purpose or behavior so the reader can understand the context quickly.
- Use short paragraphs when additional context is needed. Prefer clear sentences over dense or overly technical wording.
- When documenting a group of fields, options, or behaviors, briefly explain:
  - what they represent,
  - why they are included or allowed, and
  - what is intentionally excluded or handled differently, when relevant.
- Explicitly call out important safeguards, exclusions, or invariants when they could prevent future changes from introducing bugs.
- Keep comments focused on information that is useful to someone maintaining the code later.
- Do not document obvious implementation details that can already be understood directly from the code.
- Avoid unnecessary verbosity, marketing language, or speculative explanations.
- Preserve technical identifiers such as function names, field names, constants, and configuration keys using backticks where appropriate.
- Use consistent terminology throughout the codebase.
- Prefer active, straightforward language and avoid unnecessarily complex sentence structures.

### Example

Prefer:

First line of the comment is no more than 71-72 characters, with each line shoterter by 3 characters than the previous line.
The comment explains the purpose of the class and its intended use, without narrating the implementation details.

```php
/**
 * Defines the options to manage features grouped in the Admin section.
 *
 * Features in the Admin section are those that are specific to the
 * WordPress admin area. Users won't see the changes unless they
 * have access to the admin area.
 */
```

The preferred style is **concise, explanatory, and maintenance-oriented**: give future developers the context they need without narrating the implementation line by line.
