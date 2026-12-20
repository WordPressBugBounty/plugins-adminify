<?php
/**
 * MCP tools for Adminify's own modules: list them, switch them, read and change their settings.
 * Each goes through the panel's /adminify/v2/modules routes (AdminRest), so their checks and Pro gating apply.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Modules\ModuleState;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Adminify module tools.
 */
class ModuleTools
{
	/** @return array<int,array<string,mixed>> */
	public static function tools(): array
	{
		$id = ['type' => 'string', 'description' => 'Module id, "<category>/<slug>", as adminify_list_modules gives it.'];

		return [
			[
				'name'        => 'adminify_list_modules',
				'description' => 'List Adminify modules (admin customisation features): id, name, description, category, whether on, whether Pro.',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['category' => ['type' => 'string', 'description' => 'Only this category slug.']],
				],
				'callback'    => [self::class, 'list_modules'],
			],
			[
				'name'        => 'adminify_get_module_settings',
				'description' => 'Read a switched-on module\'s settings, and the choices its fields take.',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => $id],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'get_settings'],
			],
			[
				'name'        => 'adminify_toggle_module',
				'description' => 'Switch an Adminify module on or off. Returns an undo token.',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => $id, 'enabled' => ['type' => 'boolean']],
					'required'   => ['id', 'enabled'],
				],
				'callback'    => [self::class, 'toggle'],
			],
			[
				'name'        => 'adminify_update_module_settings',
				'description' => 'Change some of a switched-on module\'s settings; keys it does not declare are ignored. Read them first. Returns an undo token.',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => $id, 'settings' => ['type' => 'object', 'description' => 'Setting key => new value.']],
					'required'   => ['id', 'settings'],
				],
				'callback'    => [self::class, 'update_settings'],
			],
		];
	}

	public static function list_modules(array $args)
	{
		$response = AdminRest::request('GET', '/modules');
		if ($response->is_error()) {
			return AdminRest::error($response);
		}

		$only = isset($args['category']) ? sanitize_key($args['category']) : '';
		$out  = [];
		foreach ((array) $response->get_data() as $category => $modules) {
			if ('' !== $only && $only !== $category) {
				continue;
			}
			foreach ((array) $modules as $module) {
				$out[] = array_intersect_key($module, array_flip(['id', 'name', 'description', 'category', 'enabled', 'pro']));
			}
		}

		return Envelope::success(count($out) . ' modules.', ['modules' => $out]);
	}

	public static function get_settings(array $args)
	{
		$response = AdminRest::request('GET', '/modules/' . self::id($args) . '/settings');
		return $response->is_error() ? AdminRest::error($response) : Envelope::success('Settings of ' . self::id($args) . '.', (array) $response->get_data());
	}

	public static function toggle(array $args)
	{
		$id      = self::id($args);
		$prior   = ModuleState::instance()->is_enabled($id);
		$enabled = !empty($args['enabled']);

		$response = AdminRest::request('POST', '/modules/' . $id, ['enabled' => $enabled]);
		if ($response->is_error()) {
			return AdminRest::error($response);
		}

		$undo = AdminRest::undo('adminify_toggle_module', 'Switch ' . $id . ' back ' . ($prior ? 'on' : 'off') . '.', [
			['POST', '/modules/' . $id, ['enabled' => $prior]],
		]);

		return Envelope::success('Switched ' . $id . ' ' . ($enabled ? 'on' : 'off') . '.', ['id' => $id, 'enabled' => $enabled], $undo);
	}

	public static function update_settings(array $args)
	{
		$id    = self::id($args);
		$route = '/modules/' . $id . '/settings';

		$before = AdminRest::request('GET', $route);
		if ($before->is_error()) {
			return AdminRest::error($before);
		}

		$response = AdminRest::request('POST', $route, (array) ($args['settings'] ?? []));
		if ($response->is_error()) {
			return AdminRest::error($response);
		}

		$undo = AdminRest::undo('adminify_update_module_settings', 'Restore the settings of ' . $id . '.', [
			['POST', $route, (array) ($before->get_data()['settings'] ?? [])],
		]);

		return Envelope::success('Saved the settings of ' . $id . '.', ['id' => $id, 'settings' => (array) $response->get_data()], $undo);
	}

	private static function id(array $args): string
	{
		return isset($args['id']) ? (string) $args['id'] : '';
	}
}
