<?php
/**
 * MCP tools for plugin and theme updates; rolling back reuses the Rollback module (WordPress.org releases).
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;
use PXLBSAdminify\Inc\Admin\Modules\ModuleLoader;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * List, update and roll back plugins and themes.
 */
class UpdateTools
{
	/** @return array<int,array<string,mixed>> */
	public static function tools(): array
	{
		$target = [
			'kind' => ['type' => 'string', 'enum' => ['plugin', 'theme']],
			'slug' => ['type' => 'string', 'description' => 'Plugin file ("akismet/akismet.php") or theme folder ("twentytwentyfive"), as wp_list_updates gives it.'],
		];

		return [
			[
				'name'        => 'wp_list_updates',
				'description' => 'List installed plugins and themes with their version, and the update available for each. refresh=true asks WordPress.org first.',
				'cap'         => 'update_plugins',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['refresh' => ['type' => 'boolean']],
				],
				'callback'    => [self::class, 'list_updates'],
			],
			[
				'name'        => 'wp_update_extension',
				'description' => 'Update one plugin or theme to the version wp_list_updates offers. Returns an undo token that rolls it back to the version it had (WordPress.org plugins and themes only).',
				'cap'         => 'update_plugins',
				'destructive' => true,
				// Replaces files on disk: held like a deletion when Ask before is on.
				'deletes'     => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => $target,
					'required'   => ['kind', 'slug'],
				],
				'callback'    => [self::class, 'update'],
			],
			[
				'name'        => 'wp_rollback_extension',
				'description' => 'Put a WordPress.org plugin or theme back to an earlier release. Without version, lists the releases it can go back to.',
				'cap'         => 'update_plugins',
				'destructive' => true,
				'deletes'     => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => $target + ['version' => ['type' => 'string']],
					'required'   => ['kind', 'slug'],
				],
				'callback'    => [self::class, 'rollback'],
			],
		];
	}

	public static function list_updates(array $args)
	{
		self::load_admin();
		if (!empty($args['refresh'])) {
			wp_update_plugins();
			wp_update_themes();
		}
		$plugin_updates = (array) (get_site_transient('update_plugins')->response ?? []);
		$theme_updates  = (array) (get_site_transient('update_themes')->response ?? []);

		$plugins = [];
		foreach (get_plugins() as $file => $data) {
			$plugins[] = [
				'slug'    => $file,
				'name'    => $data['Name'],
				'version' => $data['Version'],
				'active'  => is_plugin_active($file),
				'update'  => isset($plugin_updates[$file]) ? (string) $plugin_updates[$file]->new_version : null,
			];
		}
		$themes = [];
		foreach (wp_get_themes() as $slug => $theme) {
			$themes[] = [
				'slug'    => $slug,
				'name'    => $theme->get('Name'),
				'version' => $theme->get('Version'),
				'active'  => get_stylesheet() === $slug,
				'update'  => isset($theme_updates[$slug]['new_version']) ? (string) $theme_updates[$slug]['new_version'] : null,
			];
		}

		$count = count(array_filter(array_column($plugins, 'update'))) + count(array_filter(array_column($themes, 'update')));
		return Envelope::success($count . ' updates available.', ['plugins' => $plugins, 'themes' => $themes]);
	}

	public static function update(array $args)
	{
		[$kind, $slug] = self::target($args);
		if (!current_user_can('plugin' === $kind ? 'update_plugins' : 'update_themes')) {
			return Envelope::error('forbidden', 'You cannot update ' . $kind . 's.');
		}
		self::load_admin();
		$before = self::version($kind, $slug);
		if ('' === $before) {
			return Envelope::error('not_found', 'No such ' . $kind . ' installed: ' . $slug . '.');
		}

		$skin     = new \Automatic_Upgrader_Skin();
		$upgrader = 'plugin' === $kind ? new \Plugin_Upgrader($skin) : new \Theme_Upgrader($skin);
		$result   = $upgrader->upgrade($slug);
		if (is_wp_error($result)) {
			return Envelope::error($result->get_error_code(), $result->get_error_message());
		}
		$after = self::version($kind, $slug);
		if (true !== $result || $after === $before) {
			// upgrade() answers false when nothing was offered.
			return Envelope::error('not_updated', ucfirst($kind) . ' ' . $slug . ' was not updated: it has no update, or the update failed.');
		}

		$undo = UndoStore::store([
			'op'           => 'wp_update_extension',
			'summary'      => 'Roll ' . $slug . ' back to ' . $before . '.',
			'target'       => ['kind' => $kind, 'slug' => $slug],
			'pre_op_state' => ['version' => $before],
		]);
		return Envelope::success('Updated ' . $slug . ' from ' . $before . ' to ' . $after . '.', ['slug' => $slug, 'from' => $before, 'to' => $after], $undo);
	}

	public static function rollback(array $args)
	{
		[$kind, $slug] = self::target($args);
		$module        = ModuleLoader::instance()->resolve('utilities/rollback');
		if (!$module || !current_user_can('plugin' === $kind ? 'update_plugins' : 'update_themes')) {
			return Envelope::error('forbidden', 'You cannot roll back ' . $kind . 's.');
		}

		$version = isset($args['version']) ? sanitize_text_field((string) $args['version']) : '';
		if ('' === $version) {
			$versions = $module->versions($kind, 'plugin' === $kind ? dirname($slug) : $slug);
			return Envelope::success($versions ? 'Releases ' . $slug . ' can go back to.' : 'No earlier WordPress.org release found for ' . $slug . '.', ['versions' => $versions]);
		}

		$result = self::roll_back($kind, $slug, $version);
		return true === $result
			? Envelope::success('Rolled ' . $slug . ' back to ' . $version . '. Update it again with wp_update_extension.', ['slug' => $slug, 'version' => $version])
			: Envelope::error($result->get_error_code(), $result->get_error_message());
	}

	/**
	 * The undo of wp_update_extension.
	 *
	 * @return true|\WP_Error
	 */
	public static function roll_back(string $kind, string $slug, string $version)
	{
		$module = ModuleLoader::instance()->resolve('utilities/rollback');
		if (!$module) {
			return new \WP_Error('rollback_missing', 'The Rollback module is not available.');
		}
		self::load_admin();
		return $module->roll_back($kind, $slug, $version);
	}

	/** @return array{0:string,1:string} */
	private static function target(array $args): array
	{
		$kind = 'theme' === ($args['kind'] ?? '') ? 'theme' : 'plugin';
		$slug = isset($args['slug']) ? (string) $args['slug'] : '';
		// A path that leaves the plugins or themes folder is no slug.
		return [$kind, 0 === validate_file($slug) ? $slug : ''];
	}

	private static function version(string $kind, string $slug): string
	{
		if ('theme' === $kind) {
			$theme = wp_get_theme($slug);
			return '' !== $slug && $theme->exists() ? (string) $theme->get('Version') : '';
		}
		wp_clean_plugins_cache(false);
		$all = get_plugins();
		return isset($all[$slug]) ? (string) $all[$slug]['Version'] : '';
	}

	private static function load_admin(): void
	{
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';
	}
}
