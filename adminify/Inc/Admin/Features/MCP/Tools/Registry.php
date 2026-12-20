<?php
/**
 * Tool registry: the one source of truth for MCP tools (definition plus handler).
 * Providers add tools via a static tools() method, so new tools never touch the transport.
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
 * Tool registry.
 */
class Registry
{
	/**
	 * Destructive tool-name prefixes — used to snapshot before running.
	 *
	 * @var string[]
	 */
	const DESTRUCTIVE_PREFIXES = [
		'wp_delete_', 'wp_trash_', 'wp_spam_', 'wp_create_', 'wp_update_',
		'wp_add_', 'wp_upload_', 'wp_approve_', 'wp_replace_in_', 'wp_restore_',
	];

	/**
	 * All tool definitions keyed by name.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array
	{
		static $tools = null;
		if (null === $tools) {
			$providers = [
				PostTools::class,
				ContentTools::class,
				SiteTools::class,
				ModuleTools::class,
				UiBuilderTools::class,
				AbilityTools::class,
				UpdateTools::class,
			];

			$tools = [];
			foreach ($providers as $provider) {
				foreach ($provider::tools() as $def) {
					$tools[$def['name']] = $def;
				}
			}
		}

		/**
		 * Filter the full MCP tool definition set.
		 *
		 * @param array $tools name => definition.
		 */
		return apply_filters('pxlbsadminify_mcp_tool_definitions', $tools);
	}

	/**
	 * The tools/list payload: {name, description, inputSchema} for each tool,
	 * optionally trimmed by a ?tools=<profile> prefix filter.
	 *
	 * @param string $level The connection's access level: only the tools it may run are listed.
	 * @return array<int,array<string,mixed>>
	 */
	public static function list_tools(string $level = 'full'): array
	{
		$out = [];
		foreach (self::all() as $def) {
			if (!self::allows($level, $def['name'])) {
				continue;
			}
			$schema = isset($def['inputSchema']) ? $def['inputSchema'] : ['type' => 'object', 'properties' => new \stdClass()];
			$out[]  = [
				'name'        => $def['name'],
				'description' => $def['description'],
				'inputSchema' => $schema,
			];
		}

		return self::apply_profile($out);
	}

	/**
	 * Run a tool: capability gate, optional pre-op snapshot, then the handler.
	 *
	 * @param string $name
	 * @param array  $args
	 * @param string $level The connection's access level.
	 * @return mixed Envelope array or raw value.
	 */
	public static function execute(string $name, array $args, string $level = 'full')
	{
		$refusal = self::refusal($name, $args, $level);
		if ($refusal) {
			return $refusal;
		}

		$def = self::all()[$name];
		$cap = isset($def['cap']) ? (string) $def['cap'] : 'manage_options';
		if (!current_user_can($cap)) {
			return Envelope::error('forbidden', 'You do not have permission to run this tool.');
		}

		return call_user_func($def['callback'], $args);
	}

	/** Whether a tool mutates state (used to decide on snapshotting). */
	public static function is_destructive(string $name): bool
	{
		$tools = self::all();
		if (!empty($tools[$name]['destructive'])) {
			return true;
		}
		foreach (self::DESTRUCTIVE_PREFIXES as $prefix) {
			if (0 === strpos($name, $prefix)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Why a connection at $level may not make this call, as an error envelope; null when it may.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function refusal(string $name, array $args, string $level): ?array
	{
		if (!isset(self::all()[$name])) {
			return Envelope::error('unknown_tool', 'No such tool: ' . $name);
		}
		if (!self::allows($level, $name)) {
			return Envelope::error('access_level', 'This connection is ' . $level . '-only: ' . $name . ' is not allowed.');
		}
		$drafts_error = 'drafts' === $level ? self::drafts_error($args) : '';
		return '' !== $drafts_error ? Envelope::error('access_level', $drafts_error) : null;
	}

	/** Whether the "Ask before" setting holds this tool for an admin's approval. */
	public static function needs_approval(string $name): bool
	{
		switch (Settings::approval_mode()) {
			case 'writes':
				return self::is_destructive($name);
			case 'deletes':
				return !empty(self::all()[$name]['deletes']);
			default:
				return false;
		}
	}

	/** The lowest access level that may run a tool: its 'access' key, else by whether it writes. */
	public static function required_level(string $name): string
	{
		$def = self::all()[$name] ?? [];
		if (isset($def['access']) && in_array($def['access'], Settings::ACCESS_LEVELS, true)) {
			return $def['access'];
		}
		return self::is_destructive($name) ? 'full' : 'read';
	}

	private static function allows(string $level, string $name): bool
	{
		$rank = array_flip(Settings::ACCESS_LEVELS);
		return ($rank[$level] ?? 0) >= $rank[self::required_level($name)];
	}

	/** Drafts-only: no status but draft or pending, and no change to a post already out. */
	private static function drafts_error(array $args): string
	{
		if (isset($args['status']) && !in_array($args['status'], ['draft', 'pending'], true)) {
			return 'This connection is drafts-only: status must be draft or pending.';
		}
		$post_id = (int) ($args['id'] ?? $args['post_id'] ?? 0);
		if ($post_id && !in_array(get_post_status($post_id), ['draft', 'pending', 'auto-draft'], true)) {
			return 'This connection is drafts-only: post ' . $post_id . ' is already published or scheduled.';
		}
		return '';
	}

	// Tool profiles (?tools=core)

	/**
	 * @param array<int,array<string,mixed>> $tools
	 * @return array<int,array<string,mixed>>
	 */
	private static function apply_profile(array $tools): array
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only endpoint selector.
		$profile = isset($_GET['tools']) ? sanitize_key(wp_unslash($_GET['tools'])) : '';
		if ('' === $profile) {
			return $tools;
		}

		$profiles = apply_filters('pxlbsadminify_mcp_tool_profiles', [
			'core' => ['wp_', 'mcp_'],
		]);
		if (!is_array($profiles) || empty($profiles[$profile]) || !is_array($profiles[$profile])) {
			return $tools; // fail open, a typo never blanks the client.
		}

		$prefixes = $profiles[$profile];
		return array_values(array_filter($tools, static function ($tool) use ($prefixes) {
			foreach ($prefixes as $prefix) {
				if (0 === strpos($tool['name'], $prefix)) {
					return true;
				}
			}
			return false;
		}));
	}
}
