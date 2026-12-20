<?php
/**
 * Tool calls held for an admin's approval ("Ask before"), and what came of them.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Server
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Server;

use PXLBSAdminify\Inc\Admin\Features\MCP\LogStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\Registry;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Approval requests, in one option: few at a time, and short-lived.
 */
class ApprovalStore
{
	const OPTION = 'pxlbsadminify_mcp_approvals';

	/** A request not decided within this long expires. */
	const WAIT = HOUR_IN_SECONDS;

	/** A decided request is kept this long, for the client to read its result. */
	const KEEP = DAY_IN_SECONDS;

	/**
	 * Hold a call for approval.
	 *
	 * @return array<string,mixed> The request.
	 */
	public static function create(string $tool, array $args, int $user_id, string $level, string $connection): array
	{
		$request = [
			'id'         => bin2hex(random_bytes(16)),
			'tool'       => $tool,
			'args'       => $args,
			'user_id'    => $user_id,
			'level'      => $level,
			'connection' => $connection,
			'created_at' => time(),
			'status'     => 'pending',
			'decided_at' => 0,
			'result'     => null,
		];

		$all                   = self::all();
		$all[$request['id']]   = $request;
		self::save($all);

		return $request;
	}

	/**
	 * Every request still kept, newest first; pending ones past their wait read as expired.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array
	{
		$now = time();
		$out = [];
		foreach ((array) get_option(self::OPTION, []) as $id => $request) {
			if ('pending' === $request['status'] && $request['created_at'] + self::WAIT < $now) {
				$request['status']     = 'expired';
				$request['decided_at'] = $request['created_at'] + self::WAIT;
			}
			if ('pending' === $request['status'] || $request['decided_at'] + self::KEEP >= $now) {
				$out[$id] = $request;
			}
		}
		uasort($out, static function ($a, $b) {
			return $b['created_at'] <=> $a['created_at'];
		});
		return $out;
	}

	/** @return array<string,mixed>|null */
	public static function get(string $id): ?array
	{
		return self::all()[$id] ?? null;
	}

	/**
	 * Approve (run the call, as the user and at the level that asked) or deny a pending request.
	 *
	 * @return array<string,mixed>|null The decided request; null when it is not pending.
	 */
	public static function decide(string $id, bool $approve): ?array
	{
		$all = self::all();
		if (!isset($all[$id]) || 'pending' !== $all[$id]['status']) {
			return null;
		}
		$request = $all[$id];

		// Marked first, so a second click while the tool runs finds nothing pending.
		$request['status']     = $approve ? 'approved' : 'denied';
		$request['decided_at'] = time();
		$all[$id]              = $request;
		self::save($all);

		if ($approve) {
			$admin = get_current_user_id();
			wp_set_current_user((int) $request['user_id']);
			try {
				$request['result'] = Registry::execute($request['tool'], (array) $request['args'], (string) $request['level']);
			} catch (\Throwable $e) {
				$request['result'] = Envelope::error('tool_failed', $e->getMessage());
			}
			wp_set_current_user($admin);

			$all      = self::all();
			$all[$id] = $request;
			self::save($all);
		}

		LogStore::log(
			'MCP Approvals',
			($approve ? 'approve:' : 'deny:') . $request['tool'],
			['tool' => $request['tool'], 'arg_keys' => array_keys((array) $request['args'])],
			['decided_by' => get_current_user_id()],
			$approve && !empty($request['result']['isError']) ? 'error' : 'success'
		);

		return $request;
	}

	/** @param array<string,array<string,mixed>> $all */
	private static function save(array $all): void
	{
		update_option(self::OPTION, $all, false);
	}
}
