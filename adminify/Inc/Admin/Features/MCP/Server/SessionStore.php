<?php
/**
 * MCP sessions, bound to the credentials that opened them; only the id's SHA-256 is stored.
 * Kept in a table, not transients, so an object cache cannot evict one mid-conversation.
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
 * Session store.
 */
class SessionStore
{
	/** Sliding session lifetime. */
	const SESSION_TTL = DAY_IN_SECONDS;

	public static function table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'pxlbsadminify_mcp_sessions';
	}

	public static function create_tables(): void
	{
		global $wpdb;
		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			session_hash varchar(64) NOT NULL,
			auth_fingerprint varchar(64) NOT NULL DEFAULT '',
			last_event_id bigint(20) NOT NULL DEFAULT 0,
			created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			last_seen_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			expires_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY session_hash (session_hash),
			KEY expires_at (expires_at)
		) {$collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	private static function hash(string $session_id): string
	{
		return hash('sha256', $session_id);
	}

	public static function create_session(string $session_id, string $auth_fingerprint = ''): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom session table.
		$wpdb->insert(
			self::table(),
			[
				'session_hash'     => self::hash($session_id),
				'auth_fingerprint' => $auth_fingerprint,
				'expires_at'       => gmdate('Y-m-d H:i:s', time() + self::SESSION_TTL),
				// UTC from PHP, as expires_at: the column defaults are the database server's own zone.
				'created_at'       => gmdate('Y-m-d H:i:s'),
				'last_seen_at'     => gmdate('Y-m-d H:i:s'),
			],
			['%s', '%s', '%s', '%s', '%s']
		);
	}

	/**
	 * Verify a session and slide its expiry forward.
	 * SELECT then UPDATE: a same-second UPDATE reports 0 rows, which looks like "not found".
	 */
	public static function touch_session(string $session_id): bool
	{
		global $wpdb;
		$table = self::table();
		$hash  = self::hash($session_id);
		$now   = gmdate('Y-m-d H:i:s');
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var($wpdb->prepare("SELECT 1 FROM %i WHERE session_hash = %s AND expires_at > %s", $table, $hash, $now));
		if ($exists) {
			$wpdb->query($wpdb->prepare(
				"UPDATE %i SET last_seen_at = %s, expires_at = %s WHERE session_hash = %s",
				$table,
				$now,
				gmdate('Y-m-d H:i:s', time() + self::SESSION_TTL),
				$hash
			));
		}
		// phpcs:enable
		return (bool) $exists;
	}

	public static function get_fingerprint(string $session_id): ?string
	{
		global $wpdb;
		$table = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$fp = $wpdb->get_var($wpdb->prepare("SELECT auth_fingerprint FROM %i WHERE session_hash = %s", $table, self::hash($session_id)));
		// phpcs:enable
		return null === $fp ? null : (string) $fp;
	}

	public static function delete_session(string $session_id): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom session table.
		$wpdb->delete(self::table(), ['session_hash' => self::hash($session_id)], ['%s']);
	}

	public static function cleanup_expired(): void
	{
		global $wpdb;
		$table = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE expires_at < %s", $table, gmdate('Y-m-d H:i:s')));
		// phpcs:enable
	}
}
