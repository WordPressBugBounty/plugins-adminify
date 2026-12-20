<?php
/**
 * WordPress abilities (Abilities API, WP 6.9+) as MCP tools: each one an admin switched on.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * The bridge: an ability's annotations set its access level and approval, its own permission check decides who runs it.
 */
class AbilityTools
{
	/** Tool names: the ability's, with "/" (not allowed in a tool name) as "__". */
	const PREFIX = 'ability__';

	/**
	 * Every registered ability, for the panel's switches.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function catalog(): array
	{
		if (!function_exists('wp_get_abilities')) {
			return [];
		}
		$out = [];
		foreach (wp_get_abilities() as $ability) {
			$notes = (array) ($ability->get_meta()['annotations'] ?? []);
			$out[] = [
				'name'        => $ability->get_name(),
				'label'       => $ability->get_label(),
				'description' => $ability->get_description(),
				'readonly'    => !empty($notes['readonly']),
				'destructive' => !empty($notes['destructive']),
			];
		}
		return $out;
	}

	/** @return array<int,array<string,mixed>> */
	public static function tools(): array
	{
		$enabled = (array) Settings::get('abilities', []);
		if (!$enabled || !function_exists('wp_get_ability')) {
			return [];
		}

		$tools = [];
		foreach ($enabled as $name) {
			$ability = wp_get_ability((string) $name);
			if (!$ability) {
				continue; // Its plugin is gone.
			}
			$notes  = (array) ($ability->get_meta()['annotations'] ?? []);
			$schema = (array) $ability->get_input_schema();
			// A tool takes an object: any other input travels as {"input": ...}.
			$wrapped = $schema && 'object' !== ($schema['type'] ?? '');

			$tools[] = [
				'name'        => self::PREFIX . str_replace('/', '__', $ability->get_name()),
				'description' => trim($ability->get_label() . '. ' . $ability->get_description()),
				// The ability's own permission check decides; this only needs a signed-in user.
				'cap'         => 'read',
				'destructive' => empty($notes['readonly']),
				'deletes'     => !empty($notes['destructive']),
				'inputSchema' => $wrapped
					? ['type' => 'object', 'properties' => ['input' => $schema], 'required' => ['input']]
					: ($schema ?: ['type' => 'object', 'properties' => new \stdClass()]),
				'callback'    => static function (array $args) use ($name, $wrapped) {
					return self::run((string) $name, $wrapped ? ($args['input'] ?? null) : ($args ?: null));
				},
			];
		}
		return $tools;
	}

	/** @param mixed $input */
	private static function run(string $name, $input)
	{
		$ability = wp_get_ability($name);
		$result  = $ability ? $ability->execute($input) : new \WP_Error('ability_missing', 'This ability is no longer registered.');
		if (is_wp_error($result)) {
			return Envelope::error($result->get_error_code(), $result->get_error_message());
		}
		return Envelope::success('Ran ' . $name . '.', is_array($result) ? $result : ['result' => $result]);
	}
}
