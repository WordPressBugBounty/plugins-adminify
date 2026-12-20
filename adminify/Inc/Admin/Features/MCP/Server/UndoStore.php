<?php
/**
 * Undo snapshots for destructive tools, keyed by a one-time token in the tool envelope.
 * Stored gzip+base64 in a non-autoloaded option.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Server
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Server;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Undo store.
 */
class UndoStore
{
	const OPTION_PREFIX = 'pxlbsadminify_mcp_undo_';

	/** Snapshot lifetime (72h). */
	const DEFAULT_TTL = 259200;

	/**
	 * Persist a snapshot, returning the descriptor to merge into the envelope.
	 *
	 * @param array{op:string,summary:string,target:array,pre_op_state:mixed} $snapshot
	 * @return array{token:string,expires_at:string,summary:string,ttl_hours:int}
	 */
	public static function store(array $snapshot): array
	{
		$token   = bin2hex(random_bytes(16));
		$expires = time() + self::DEFAULT_TTL;

		$snapshot = array_merge($snapshot, [
			'token'      => $token,
			'created_at' => time(),
			'expires_at' => $expires,
		]);

		$payload = base64_encode(gzcompress((string) wp_json_encode($snapshot), 9));
		update_option(self::OPTION_PREFIX . $token, $payload, false);

		return [
			'token'      => $token,
			'expires_at' => gmdate('c', $expires),
			'summary'    => (string) $snapshot['summary'],
			'ttl_hours'  => 72,
		];
	}

	/**
	 * Read a snapshot. Every failure mode returns null (opaque by design).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function read(string $token): ?array
	{
		if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
			return null;
		}
		$payload = get_option(self::OPTION_PREFIX . $token, '');
		if (!is_string($payload) || '' === $payload) {
			return null;
		}
		$json = @gzuncompress((string) base64_decode($payload, true));
		if (false === $json) {
			return null;
		}
		$data = json_decode($json, true);
		if (!is_array($data)) {
			return null;
		}
		if (isset($data['expires_at']) && (int) $data['expires_at'] < time()) {
			self::delete($token);
			return null;
		}
		return $data;
	}

	/**
	 * Every live snapshot, newest first: the Recent Changes list.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all(): array
	{
		global $wpdb;
		$like = $wpdb->esc_like(self::OPTION_PREFIX) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like));
		// phpcs:enable

		$out = [];
		foreach ((array) $names as $name) {
			$snapshot = self::read(substr((string) $name, strlen(self::OPTION_PREFIX)));
			if ($snapshot) {
				$out[] = $snapshot;
			}
		}
		usort($out, static function ($a, $b) {
			return (int) $b['created_at'] <=> (int) $a['created_at'];
		});
		return $out;
	}

	public static function delete(string $token): bool
	{
		if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
			return false;
		}
		return delete_option(self::OPTION_PREFIX . $token);
	}

	/** Remove expired snapshots. Runs on the daily cleanup cron. */
	public static function cleanup_expired(): void
	{
		global $wpdb;
		$like = $wpdb->esc_like(self::OPTION_PREFIX) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $like));
		// phpcs:enable
		foreach ((array) $names as $name) {
			$token = substr((string) $name, strlen(self::OPTION_PREFIX));
			self::read($token); // read() deletes on expiry.
		}
	}

	/** Count of live snapshots (admin dashboard helper). */
	public static function count_active(): int
	{
		global $wpdb;
		$like = $wpdb->esc_like(self::OPTION_PREFIX) . '%';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s", $like));
		// phpcs:enable
	}
}
