<?php
/**
 * Exposes the AI Assistant's tools on the inbound MCP connector via the tool definitions filter.
 * Reads honour "Share site context"; writes are off by default, as inbound has no approval card.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Envelope;
use PXLBSAdminify\Inc\Admin\Features\MCP\Settings as McpSettings;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Adapts AiAssistant\Services\Tools into MCP registry definitions.
 */
class InboundToolBridge
{
	/**
	 * Register the filter. Safe to call on every request — the closure only
	 * runs when the MCP registry is actually built (a connector request).
	 */
	public static function register(): void
	{
		add_filter('pxlbsadminify_mcp_tool_definitions', [self::class, 'contribute']);
	}

	/**
	 * Merge the Assistant's tools into the MCP tool set.
	 *
	 * @param array<string,array<string,mixed>> $tools name => definition.
	 * @return array<string,array<string,mixed>>
	 */
	public static function contribute($tools): array
	{
		if (!is_array($tools)) {
			$tools = [];
		}

		// The MCP Envelope class lives in the MCP module; if that module is
		// disabled this filter never fires, but guard anyway.
		if (!class_exists(Envelope::class)) {
			return $tools;
		}

		// Default from the MCP settings toggle ("Allow AI Assistant write tools"),
		// off unless the admin turned it on in the MCP panel.
		$setting = class_exists(McpSettings::class)
			? (bool) McpSettings::get('ai_bridge_allow_writes', false)
			: false;

		/**
		 * Whether the inbound connector may run the Assistant's write tools unattended.
		 * Defaults to the MCP settings toggle.
		 *
		 * @param bool $allow
		 */
		$allow_writes = (bool) apply_filters('pxlbsadminify_ai_bridge_allow_writes', $setting);

		// own(), not definitions(), so "Share site context" is honoured; not available(), which reads this registry.
		foreach (Tools::own() as $name => $def) {
			// Never shadow a native MCP tool of the same name.
			if (isset($tools[$name])) {
				continue;
			}
			$is_write = isset($def['type']) && 'write' === $def['type'];
			if ($is_write && !$allow_writes) {
				continue;
			}
			$tools[$name] = self::adapt($name, $def, $is_write);
		}

		return $tools;
	}

	/**
	 * Convert one Assistant definition into an MCP registry definition.
	 *
	 * @param string               $name
	 * @param array<string,mixed>  $def  {description, type, params, required}
	 * @param bool                 $is_write Whether this is a write tool.
	 * @return array<string,mixed>
	 */
	private static function adapt(string $name, array $def, bool $is_write): array
	{
		$params = $def['params'] ?? [];
		// params is either an assoc array of {type, description} or (object) [].
		$properties = (is_array($params) && !empty($params)) ? $params : new \stdClass();

		$schema = ['type' => 'object', 'properties' => $properties];
		if (!empty($def['required']) && is_array($def['required'])) {
			$schema['required'] = array_values($def['required']);
		}

		return [
			'name'        => $name,
			'description' => (string) ($def['description'] ?? $name),
			'inputSchema' => $schema,
			'cap'         => 'manage_options',
			'destructive' => $is_write,
			'callback'    => static function (array $args) use ($name, $def) {
				return self::run($name, $def, $args);
			},
		];
	}

	/**
	 * Execute a bridged tool and wrap the result in an MCP envelope.
	 *
	 * @param string              $name
	 * @param array<string,mixed> $def
	 * @param array<string,mixed> $args
	 * @return array<string,mixed> Envelope.
	 */
	private static function run(string $name, array $def, array $args): array
	{
		// Default execution: capability + "Share site context" consent both
		// enforced inside Tools::execute(), same as every other path.
		// The MCP server logs this call itself.
		$result = Tools::execute($name, $args, false);

		if (is_wp_error($result)) {
			return Envelope::error($result->get_error_code() ?: 'ai_tool_error', $result->get_error_message());
		}

		$summary = Tools::describe($name, $args);
		if ($summary === $name) {
			$summary = sprintf('Ran %s.', $name);
		}

		// Every current executor returns an array; guard a future scalar so
		// Envelope::success (which types $struct as array) never fatals.
		if (!is_array($result)) {
			return Envelope::success($summary, is_scalar($result) ? ['result' => $result] : []);
		}

		// structuredContent must be an object; a list result is wrapped so the
		// envelope stays well-formed and Claude gets a count.
		if (self::is_list($result)) {
			$struct = ['items' => $result, 'count' => count($result)];
			$summary .= sprintf(' (%d result%s)', count($result), 1 === count($result) ? '' : 's');
		} else {
			$struct = $result;
		}

		return Envelope::success($summary, $struct);
	}

	/**
	 * @param mixed $value
	 */
	private static function is_list($value): bool
	{
		if (!is_array($value) || [] === $value) {
			return false;
		}
		return array_keys($value) === range(0, count($value) - 1);
	}
}
