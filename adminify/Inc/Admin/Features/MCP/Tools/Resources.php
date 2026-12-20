<?php
/**
 * MCP resources: what a client reads before it acts, the site, its modules, and its own connection.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Read-only JSON documents, each built when read.
 */
class Resources
{
	/** uri => [name, description]. */
	const ALL = [
		'adminify://site'       => ['Site', 'The site: name, address, language, timezone, versions, theme, and its post types and roles.'],
		'adminify://modules'    => ['Adminify modules', 'Every Adminify module, whether it is on, and whether it is Pro.'],
		'adminify://connection' => ['This connection', 'What this connection may do: its access level, what waits for approval, and its tools.'],
	];

	/** @return array<int,array<string,string>> */
	public static function list(): array
	{
		$out = [];
		foreach (self::ALL as $uri => [$name, $description]) {
			$out[] = ['uri' => $uri, 'name' => $name, 'description' => $description, 'mimeType' => 'application/json'];
		}
		return $out;
	}

	/**
	 * A resource's contents, for resources/read; null for an unknown uri.
	 *
	 * @param string $level The connection's access level.
	 * @return array<int,array<string,string>>|null
	 */
	public static function read(string $uri, string $level): ?array
	{
		switch ($uri) {
			case 'adminify://site':
				$data = (array) SiteTools::get_site_info([])['structuredContent']
					+ (array) SiteTools::get_site_status([])['structuredContent']
					+ [
						'post_types' => array_values(get_post_types(['public' => true])),
						'roles'      => array_keys(wp_roles()->roles),
					];
				break;

			case 'adminify://modules':
				$data = ModuleTools::list_modules([])['structuredContent'];
				break;

			case 'adminify://connection':
				$data = [
					'access_level'  => $level,
					'ask_before'    => Settings::approval_mode(),
					'tools'         => array_column(Registry::list_tools($level), 'name'),
				];
				break;

			default:
				return null;
		}

		return [['uri' => $uri, 'mimeType' => 'application/json', 'text' => (string) wp_json_encode($data)]];
	}
}
