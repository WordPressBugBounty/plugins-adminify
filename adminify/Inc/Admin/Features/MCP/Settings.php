<?php
/**
 * MCP settings accessor: the single read/write point for the `pxlbsadminify_mcp_settings` option.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Settings store.
 */
class Settings
{
	/** The single option holding all MCP settings. */
	const OPTION = 'pxlbsadminify_mcp_settings';

	/** Access-token TTL choices offered in the UI (seconds): 1h, 8h, 24h, 7d. */
	const ACCESS_TOKEN_TTL_CHOICES = [3600, 28800, 86400, 604800];

	/** Default access-token TTL when the stored value is not a valid choice. */
	const ACCESS_TOKEN_TTL_DEFAULT = 86400;

	/** Access levels, least to most; see Tools\Registry::required_level(). */
	const ACCESS_LEVELS = ['read', 'drafts', 'full'];

	/** "Ask before" choices: nothing, tools flagged 'deletes', or every tool that writes. */
	const APPROVAL_MODES = ['never', 'deletes', 'writes'];

	/** The access_levels key of the API key; an OAuth client's is 'oauth:<client_id>'. */
	const API_KEY_CONNECTION = 'api_key';

	/**
	 * The whole settings array, with defaults filled in.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array
	{
		$stored = get_option(self::OPTION, []);
		if (!is_array($stored)) {
			$stored = [];
		}

		return array_merge([
			'enabled'                  => false,
			'api_key_hash'             => '',
			'api_key_user'             => 0,
			'api_key_hint'             => '',
			'oauth_client_id'          => '',
			'oauth_client_secret'      => '',
			'access_token_ttl_seconds' => self::ACCESS_TOKEN_TTL_DEFAULT,
			'allow_option_writes'      => false,
			'allow_theme_writes'       => false,
			'ai_bridge_allow_writes'   => false,
			'writable_options'         => [],
			'platforms'                => [],
			'access_levels'            => [],
			'approval_mode'            => 'deletes',
			// Abilities (Abilities API) offered as tools; none until an admin switches one on.
			'abilities'                => [],
		], $stored);
	}

	/**
	 * One setting by key.
	 *
	 * @param string $key
	 * @param mixed  $default
	 * @return mixed
	 */
	public static function get(string $key, $default = null)
	{
		$all = self::all();
		return array_key_exists($key, $all) ? $all[$key] : $default;
	}

	/**
	 * Persist the whole settings array.
	 *
	 * @param array<string,mixed> $settings
	 */
	public static function save(array $settings): void
	{
		// autoload = false: this holds the admin-equivalent static API key; keep
		// it out of the autoloaded-options blob loaded on every request.
		update_option(self::OPTION, $settings, false);
	}

	/**
	 * Patch specific keys, leaving the rest intact.
	 *
	 * @param array<string,mixed> $patch
	 */
	public static function update(array $patch): void
	{
		self::save(array_merge(self::all(), $patch));
	}

	/** Whether the MCP server is switched on. */
	public static function is_enabled(): bool
	{
		return (bool) self::get('enabled', false);
	}

	/**
	 * Make a new API key acting as $user_id. Only its hash is kept: the plain key is returned once.
	 */
	public static function generate_api_key(int $user_id): string
	{
		$key = bin2hex(random_bytes(16));
		self::update([
			'api_key_hash' => hash('sha256', $key),
			'api_key_user' => $user_id,
			'api_key_hint' => substr($key, -4),
		]);
		return $key;
	}

	/** The user an API key acts as, or 0 when it matches no key. */
	public static function api_key_user(string $candidate): int
	{
		$hash = (string) self::get('api_key_hash', '');
		if ('' === $hash || '' === $candidate || !hash_equals($hash, hash('sha256', $candidate))) {
			return 0;
		}
		return (int) self::get('api_key_user', 0);
	}

	/** The stored key's last four characters, for the panel; '' when there is no key. */
	public static function api_key_hint(): string
	{
		return (string) self::get('api_key_hint', '');
	}

	public static function approval_mode(): string
	{
		$mode = (string) self::get('approval_mode', 'deletes');
		return in_array($mode, self::APPROVAL_MODES, true) ? $mode : 'deletes';
	}

	/** A connection's access level; 'full' until one is set. */
	public static function access_level(string $connection): string
	{
		$level = ((array) self::get('access_levels', []))[$connection] ?? 'full';
		return in_array($level, self::ACCESS_LEVELS, true) ? $level : 'full';
	}

	public static function set_access_level(string $connection, string $level): void
	{
		$levels              = (array) self::get('access_levels', []);
		$levels[$connection] = $level;
		self::update(['access_levels' => $levels]);
	}

	/**
	 * Effective access-token TTL in seconds. The stored value must be one of
	 * the whitelisted choices; a filter has the final say.
	 */
	public static function access_token_ttl(): int
	{
		$ttl = (int) self::get('access_token_ttl_seconds', self::ACCESS_TOKEN_TTL_DEFAULT);
		if (!in_array($ttl, self::ACCESS_TOKEN_TTL_CHOICES, true)) {
			$ttl = self::ACCESS_TOKEN_TTL_DEFAULT;
		}

		/**
		 * Override the access-token TTL.
		 *
		 * @param int $ttl Seconds.
		 */
		$filtered = (int) apply_filters('pxlbsadminify_mcp_access_token_ttl', $ttl);
		return $filtered > 0 ? $filtered : $ttl;
	}
}
