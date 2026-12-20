<?php
/**
 * AI Firewall settings and a bounded log of recent bot hits, in one non-autoloaded option.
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
 * Firewall store.
 */
class FirewallStore
{
	const OPTION = 'pxlbsadminify_mcp_firewall';

	/** Most recent hits retained. */
	const MAX_HITS = 200;

	/** Valid per-bot policies. */
	const POLICIES = ['allow', 'block', 'log-only'];

	/**
	 * @return array{enabled:bool,block_all:bool,policies:array<string,string>,hits:array<int,array<string,mixed>>}
	 */
	public static function all(): array
	{
		$stored = get_option(self::OPTION, []);
		if (!is_array($stored)) {
			$stored = [];
		}
		return array_merge([
			'enabled'   => false,
			'block_all' => false,
			'policies'  => [],
			'hits'      => [],
		], $stored);
	}

	public static function is_enabled(): bool
	{
		return (bool) self::all()['enabled'];
	}

	/**
	 * @param array<string,mixed> $patch
	 */
	public static function update(array $patch): void
	{
		$state = array_merge(self::all(), $patch);
		if (false === get_option(self::OPTION, false)) {
			add_option(self::OPTION, $state, '', false);
		} else {
			update_option(self::OPTION, $state, false);
		}
	}

	/**
	 * Effective policy for a bot: its stored override, else the catalog default.
	 *
	 * @param array<string,mixed> $bot
	 */
	public static function policy_for(array $bot): string
	{
		$id    = (string) ($bot['id'] ?? '');
		$state = self::all();

		if (isset($state['policies'][$id]) && in_array($state['policies'][$id], self::POLICIES, true)) {
			return (string) $state['policies'][$id];
		}
		return in_array($bot['default_policy'] ?? 'allow', self::POLICIES, true)
			? (string) $bot['default_policy']
			: 'allow';
	}

	public static function set_policy(string $bot_id, string $policy): void
	{
		if (!in_array($policy, self::POLICIES, true)) {
			return;
		}
		$state = self::all();
		$state['policies'][$bot_id] = $policy;
		self::update(['policies' => $state['policies']]);
	}

	/**
	 * Bulk-set explicit per-bot policies: allow all, block all (except always-allow), or reset.
	 *
	 * @param string                             $action 'allow' | 'block' | 'reset'
	 * @param array<int,array<string,mixed>>     $bots   The catalog.
	 */
	public static function bulk_set(string $action, array $bots): void
	{
		if ('reset' === $action) {
			self::update(['policies' => []]);
			return;
		}
		if ('allow' !== $action && 'block' !== $action) {
			return;
		}

		$policies = [];
		foreach ($bots as $bot) {
			$id = (string) ($bot['id'] ?? '');
			if ('' === $id) {
				continue;
			}
			if ('allow' === $action) {
				$policies[$id] = 'allow';
			} else {
				// Search bots (Googlebot etc.) are flagged always-allow — never block them.
				$policies[$id] = empty($bot['always_allow']) ? 'block' : 'allow';
			}
		}
		self::update(['policies' => $policies]);
	}

	/**
	 * Append a hit to the ring buffer.
	 *
	 * @param array{bot:string,owner:string,action:string,ua:string,path:string} $hit
	 */
	public static function record_hit(array $hit): void
	{
		$state          = self::all();
		$hit['t']       = time();
		$state['hits'][] = $hit;
		if (count($state['hits']) > self::MAX_HITS) {
			$state['hits'] = array_slice($state['hits'], -self::MAX_HITS);
		}
		self::update(['hits' => $state['hits']]);
	}

	/**
	 * Hits newer than $since seconds ago, newest first.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function recent_hits(int $since = DAY_IN_SECONDS): array
	{
		$cut  = time() - $since;
		$hits = array_filter(self::all()['hits'], static fn($h) => (int) ($h['t'] ?? 0) >= $cut);
		return array_reverse(array_values($hits));
	}
}
