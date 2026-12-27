<?php

declare(strict_types=1);

namespace Syntatis\FeatureFlipper\Features\AdminBar;

use ArrayAccess;
use SFFV\Codex\Contracts\Hookable;
use SFFV\Codex\Facades\App;
use SFFV\Codex\Foundation\Hooks\Hook;
use Syntatis\FeatureFlipper\Contracts\InlineDataProvider;
use Syntatis\FeatureFlipper\Helpers\Assets;
use Syntatis\FeatureFlipper\Helpers\Option;
use WP_Admin_Bar;

use function array_filter;
use function array_keys;
use function array_merge;
use function in_array;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function sort;
use function sprintf;

use const PHP_INT_MAX;

final class AdminBar implements Hookable, InlineDataProvider
{
	private string $appName;

	public function __construct()
	{
		$this->appName = App::name();
	}

	public function hook(Hook $hook): void
	{
		$hook->addAction('syntatis/feature_flipper/updated_options', [$this, 'stashOptions']);
		$hook->addFilter(
			Option::hook('default:admin_bar_menu'),
			static fn () => self::getRegisteredMenu(),
			PHP_INT_MAX,
		);
		$hook->addFilter(
			Option::hook('admin_bar_menu'),
			static fn ($value) => Option::patch(
				'admin_bar_menu',
				is_array($value) ? array_filter($value, static fn ($v): bool => is_string($v)) : [],
				self::getRegisteredMenu(),
			),
			PHP_INT_MAX,
		);
		$hook->addAction('admin_bar_menu', [$this, 'removeNodes'], PHP_INT_MAX);
		$hook->addAction('admin_enqueue_scripts', [$this, 'enqueueScripts']);
		$hook->addAction('wp_enqueue_scripts', [$this, 'enqueueScripts']);
		$hook->addFilter('show_admin_bar', [$this, 'showAdminBar'], PHP_INT_MAX);

		if (! Option::isOn('admin_bar_howdy')) {
			$hook->addAction('admin_bar_menu', [$this, 'addMyAccountNode'], PHP_INT_MAX);
		}

		if (! Option::isOn('admin_bar_env_type')) {
			return;
		}

		$hook->addAction('admin_bar_menu', [$this, 'addEnvironmentTypeNode']);
	}

	/**
	 * Stash the admin bar menu when the option changes.
	 *
	 * @param mixed $options List of option names that have been updated.
	 */
	public function stashOptions($options): void
	{
		if (! is_array($options) || ! in_array(Option::name('admin_bar_menu'), $options, true)) {
			return;
		}

		Option::stash('admin_bar_menu', self::getRegisteredMenu());
	}

	/**
	 * Provide additional data to include in the plugin's global inline data.
	 *
	 * @phpstan-param ArrayAccess<string,mixed> $data
	 *
	 * @phpstan-return ArrayAccess<string,mixed>
	 */
	public function inlineData(ArrayAccess $data): ArrayAccess
	{
		$tab = $_GET['tab'] ?? null;

		if ($tab !== 'admin') {
			return $data;
		}

		$menu = self::getRegisteredMenu();
		$curr = $data['$wp'] ?? [];
		$data['$wp'] = array_merge(
			is_array($curr) ? $curr : [],
			['adminBarMenu' => $menu],
		);

		return $data;
	}

	public function enqueueScripts(): void
	{
		if (! is_user_logged_in()) {
			return;
		}

		if (! (bool) Option::get('admin_bar_env_type')) {
			return;
		}

		$manifest = Assets::manifest('dist/assets/admin-bar/index.asset.php');

		wp_enqueue_style(
			$this->appName . '-admin-bar',
			App::url('dist/assets/admin-bar/index.css'),
			[$this->appName . '-common'],
			$manifest['version'],
		);

		wp_enqueue_script(
			$this->appName . '-admin-bar',
			App::url('dist/assets/admin-bar/index.js'),
			$manifest['dependencies'],
			$manifest['version'],
			false,
		);
	}

	/** @param mixed $wpAdminBar The admin bar instance. */
	public function removeNodes($wpAdminBar): void
	{
		if (! $wpAdminBar instanceof WP_Admin_Bar) {
			return;
		}

		$adminBarMenu = Option::get('admin_bar_menu');

		if (! is_array($adminBarMenu)) {
			return;
		}

		foreach (self::getRegisteredMenu() as $menuId) {
			if (in_array($menuId, $adminBarMenu, true)) {
				continue;
			}

			$wpAdminBar->remove_node($menuId);
		}
	}

	/** @param mixed $wpAdminBar The admin bar instance. */
	public function addMyAccountNode($wpAdminBar): void
	{
		if (! $wpAdminBar instanceof WP_Admin_Bar) {
			return;
		}

		$currentUser = wp_get_current_user();
		$userId = get_current_user_id();
		$avatar = get_avatar($userId, 26);

		$wpAdminBar->remove_node('my-account');
		$wpAdminBar->add_menu([
			'id' => 'my-account',
			'parent' => 'top-secondary',
			// phpcs:ignore Squiz.NamingConventions.ValidVariableName.MemberNotCamelCaps -- WordPress convention.
			'title' => $currentUser->display_name . $avatar,
			'href' => get_edit_profile_url($userId),
			'meta' => ['class' => is_string($avatar) && $avatar !== '' ? 'with-avatar' : 'no-avatar'],
		]);
	}

	/** @param mixed $wpAdminBar The admin bar instance. */
	public function addEnvironmentTypeNode($wpAdminBar): void
	{
		if (! $wpAdminBar instanceof WP_Admin_Bar) {
			return;
		}

		$id = $this->appName . '-environment-type';
		$inlineData = wp_json_encode(['environmentType' => wp_get_environment_type()]);
		$wpAdminBar->add_node(
			[
				'id' => $id,
				'title' => sprintf(
					<<<HTML
					<div id="%s" data-inline='$inlineData'></div>
					HTML,
					$id,
				),
				'parent' => 'top-secondary',
			],
		);

		$myAccNode = json_encode($wpAdminBar->get_node('my-account'));

		if (! is_string($myAccNode)) {
			return;
		}

		$wpAdminBar->remove_node('my-account');

		/** @var array{id?:string,title?:string,parent?:string,meta?:array<string,mixed>}|false $myAccNodeDecoded */
		$myAccNodeDecoded = json_decode($myAccNode, true);

		if (! is_array($myAccNodeDecoded)) {
			return;
		}

		$wpAdminBar->add_node($myAccNodeDecoded);
	}

	/**
	 * Filter whether the admin bar should be shown.
	 *
	 * @param mixed $value The value from previous filters.
	 *
	 * @return mixed
	 */
	public function showAdminBar($value)
	{
		if (! is_user_logged_in()) {
			return $value;
		}

		return Option::isOn('admin_bar');
	}

	/** @phpstan-return list<string> */
	private static function getRegisteredMenu(): array
	{
		$menu = array_keys(RegisteredMenu::all('top'));

		sort($menu);

		return $menu;
	}
}
