<?php
/**
 * MCP tools for the Admin UI Builder: themes that restyle wp-admin for the roles they are assigned to.
 * Each goes through the builder's /adminify/v2/ui-builder routes (AdminRest), so its checks and Pro gating apply.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Admin UI Builder theme tools.
 */
class UiBuilderTools
{
	/** The theme fields a client may set, with what each takes; others in `data` are kept as the theme has them. */
	const DATA_HINT = 'Theme fields to change, e.g. {"layout":"island","color_preset":"preset3","audience":{"roles":["editor"]}}. '
		. 'Top-level fields replace the theme\'s own; adminify_list_ui_themes lists the layouts, presets and roles to choose from.';

	/** @return array<int,array<string,mixed>> */
	public static function tools(): array
	{
		$id = ['type' => 'integer', 'description' => 'Theme id, from adminify_list_ui_themes.'];

		return [
			[
				'name'        => 'adminify_list_ui_themes',
				'description' => 'List Admin UI Builder themes (wp-admin designs per role): id, name, Live or draft, layout, colours, roles. Also the layouts, colour presets and roles to choose from. Needs the admin/admin-ui-builder module on.',
				'callback'    => [self::class, 'list_themes'],
			],
			[
				'name'        => 'adminify_get_ui_theme',
				'description' => 'Read one Admin UI Builder theme\'s draft: every field a theme has.',
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => $id],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'get_theme'],
			],
			[
				'name'        => 'adminify_create_ui_theme',
				'description' => 'Create an Admin UI Builder theme, as a draft. Free sites have one theme; more is Pro. Returns an undo token.',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'name' => ['type' => 'string'],
						'data' => ['type' => 'object', 'description' => self::DATA_HINT],
					],
					'required'   => ['name'],
				],
				'callback'    => [self::class, 'create_theme'],
			],
			[
				'name'        => 'adminify_update_ui_theme',
				'description' => 'Change an Admin UI Builder theme\'s draft. A Live theme shows the change only once adminify_set_ui_theme_live publishes it. Returns an undo token.',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => [
						'id'   => $id,
						'name' => ['type' => 'string'],
						'data' => ['type' => 'object', 'description' => self::DATA_HINT],
					],
					'required'   => ['id'],
				],
				'callback'    => [self::class, 'update_theme'],
			],
			[
				'name'        => 'adminify_set_ui_theme_live',
				'description' => 'Publish an Admin UI Builder theme (live=true: its draft goes Live for its roles) or take it offline (live=false). Returns an undo token when it went from offline to Live or back.',
				'destructive' => true,
				'inputSchema' => [
					'type'       => 'object',
					'properties' => ['id' => $id, 'live' => ['type' => 'boolean']],
					'required'   => ['id', 'live'],
				],
				'callback'    => [self::class, 'set_live'],
			],
		];
	}

	public static function list_themes(array $args)
	{
		$response = AdminRest::request('GET', '/ui-builder/themes');
		if ($response->is_error()) {
			return AdminRest::error($response);
		}
		$data = (array) $response->get_data();

		$themes = [];
		foreach ((array) ($data['themes'] ?? []) as $theme) {
			$themes[] = array_intersect_key($theme, array_flip(['id', 'name', 'status', 'fallback', 'unpublished', 'mode', 'layout', 'color_preset', 'audience', 'users']));
		}

		return Envelope::success(count($themes) . ' themes.', [
			'themes'  => $themes,
			'choices' => [
				// 'default' and 'horizontal' keep WordPress's own menu; the rest draw Adminify's shell.
				'layout'        => array_merge(['default', 'horizontal'], AdminUiBuilder::LAYOUTS),
				'free_layouts'  => array_merge(['default', 'horizontal'], AdminUiBuilder::FREE_LAYOUTS),
				'color_preset'  => array_merge([AdminUiBuilder::PRESET_WORDPRESS], AdminUiBuilder::PRESETS),
				'menu_mode'     => AdminUiBuilder::MENU_MODES,
				'submenu_style' => AdminUiBuilder::SUBMENU_STYLES,
				'roles'         => array_column((array) ($data['roles'] ?? []), 'slug'),
			],
		]);
	}

	public static function get_theme(array $args)
	{
		$response = AdminRest::request('GET', '/ui-builder/themes/' . absint($args['id'] ?? 0));
		if ($response->is_error()) {
			return AdminRest::error($response);
		}
		$theme = (array) $response->get_data();

		return Envelope::success('Theme ' . $theme['id'] . '.', array_intersect_key($theme, array_flip(['id', 'name', 'status', 'fallback', 'draft'])));
	}

	public static function create_theme(array $args)
	{
		$created = AdminRest::request('POST', '/ui-builder/themes', ['name' => (string) ($args['name'] ?? '')]);
		if ($created->is_error()) {
			return AdminRest::error($created);
		}
		$theme = (array) $created->get_data();
		$id    = (int) $theme['id'];

		if (!empty($args['data']) && is_array($args['data'])) {
			$saved = AdminRest::request('PUT', '/ui-builder/themes/' . $id, ['data' => array_merge(self::stored_draft($theme), $args['data'])]);
			if ($saved->is_error()) {
				return AdminRest::error($saved);
			}
		}

		$undo = AdminRest::undo('adminify_create_ui_theme', 'Delete the theme "' . $theme['name'] . '".', [
			['DELETE', '/ui-builder/themes/' . $id],
		]);

		return Envelope::success('Created the theme "' . $theme['name'] . '" (id ' . $id . '), as a draft.', ['id' => $id], $undo);
	}

	public static function update_theme(array $args)
	{
		$id    = absint($args['id'] ?? 0);
		$route = '/ui-builder/themes/' . $id;

		$before = AdminRest::request('GET', $route);
		if ($before->is_error()) {
			return AdminRest::error($before);
		}
		$theme = (array) $before->get_data();

		$patch = [];
		if (isset($args['name'])) {
			$patch['name'] = (string) $args['name'];
		}
		if (!empty($args['data']) && is_array($args['data'])) {
			$patch['data'] = array_merge(self::stored_draft($theme), $args['data']);
		}
		if (!$patch) {
			return Envelope::error('nothing_to_change', 'Pass a name or data to change.');
		}

		$saved = AdminRest::request('PUT', $route, $patch);
		if ($saved->is_error()) {
			return AdminRest::error($saved);
		}
		$theme_after = (array) $saved->get_data();

		$undo = AdminRest::undo('adminify_update_ui_theme', 'Restore the draft of the theme "' . $theme['name'] . '".', [
			['PUT', $route, ['name' => $theme['name'], 'data' => self::stored_draft($theme)]],
		]);

		return Envelope::success(
			'Saved the draft of "' . $theme_after['name'] . '".' . ('publish' === $theme_after['status'] ? ' It is Live: publish it to show the change.' : ''),
			['id' => $id, 'status' => $theme_after['status']],
			$undo
		);
	}

	public static function set_live(array $args)
	{
		$id    = absint($args['id'] ?? 0);
		$route = '/ui-builder/themes/' . $id;
		$live  = !empty($args['live']);

		$before = AdminRest::request('GET', $route);
		if ($before->is_error()) {
			return AdminRest::error($before);
		}
		$was_live = 'publish' === $before->get_data()['status'];

		$response = $live
			? AdminRest::request('POST', $route . '/publish')
			: AdminRest::request('PUT', $route, ['status' => 'draft']);
		if ($response->is_error()) {
			return AdminRest::error($response);
		}

		// Only a change of state undoes cleanly: a republish replaces what was Live for good.
		$undo = $live === $was_live ? null : AdminRest::undo(
			'adminify_set_ui_theme_live',
			$live ? 'Take the theme offline again.' : 'Make the theme Live again.',
			[$live ? ['PUT', $route, ['status' => 'draft']] : ['POST', $route . '/publish']]
		);

		return Envelope::success($live ? 'The theme is Live.' : 'The theme is offline.', ['id' => $id, 'live' => $live], $undo);
	}

	/** A theme's draft as stored: a read seeds an empty Dashboard with the site's widgets, in the answer only. */
	private static function stored_draft(array $theme): array
	{
		$draft = (array) $theme['draft'];
		if (!empty($theme['seeded_dashboard'])) {
			$draft['frames']['dashboard']['children'] = [];
		}
		return $draft;
	}
}
