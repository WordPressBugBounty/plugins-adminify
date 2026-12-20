<?php
/**
 * Matches a request's User-Agent against the bundled AI-bot catalog; no outbound calls.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Firewall
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Firewall;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Bot catalog + UA matcher.
 */
class BotCatalog
{
	/** @var array<int,array<string,mixed>>|null Request-cached bot list. */
	private static $bots = null;

	/**
	 * Every known bot, in catalog order (specific UAs precede generic ones).
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all(): array
	{
		if (null === self::$bots) {
			$file = __DIR__ . '/data/bots.json';
			$data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
			self::$bots = (is_array($data) && !empty($data['bots']) && is_array($data['bots'])) ? $data['bots'] : [];
		}
		return self::$bots;
	}

	/**
	 * Bots grouped by owner, for the dashboard.
	 *
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public static function by_owner(): array
	{
		$out = [];
		foreach (self::all() as $bot) {
			$owner = (string) ($bot['owner'] ?? 'Other');
			$out[$owner][] = $bot;
		}
		return $out;
	}

	/**
	 * Match a User-Agent to a bot definition, or null.
	 *
	 * First match wins; the catalog is ordered specific-before-generic.
	 *
	 * @param string $ua
	 * @return array<string,mixed>|null
	 */
	public static function match(string $ua)
	{
		if ('' === $ua) {
			return null;
		}
		foreach (self::all() as $bot) {
			if (self::bot_matches($bot, $ua)) {
				return $bot;
			}
		}
		return null;
	}

	/**
	 * @param array<string,mixed> $bot
	 */
	private static function bot_matches(array $bot, string $ua): bool
	{
		if (empty($bot['ua_patterns']) || !is_array($bot['ua_patterns'])) {
			return false;
		}
		foreach ($bot['ua_patterns'] as $pattern) {
			$type  = $pattern['type'] ?? 'substring';
			$value = (string) ($pattern['value'] ?? '');
			if ('' === $value) {
				continue;
			}
			if ('regex' === $type) {
				if (@preg_match('/' . str_replace('/', '\/', $value) . '/', $ua)) {
					return true;
				}
			} elseif (false !== strpos($ua, $value)) {
				return true;
			}
		}
		return false;
	}
}
