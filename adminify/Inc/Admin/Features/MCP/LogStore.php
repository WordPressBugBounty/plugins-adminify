<?php
/**
 * MCP activity log of OAuth events and tool calls.
 * Tool calls store argument keys only, never values, so the log holds no PII.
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
 * Activity log store.
 */
class LogStore
{
	/** Days a log row is kept. */
	const KEEP_DAYS = 30;

	/** @return string Fully-prefixed table name. */
	public static function table(): string
	{
		global $wpdb;
		return $wpdb->prefix . 'pxlbsadminify_mcp_logs';
	}

	/** Create the log table. */
	public static function create_tables(): void
	{
		global $wpdb;
		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) NOT NULL AUTO_INCREMENT,
			timestamp datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
			source varchar(255) NOT NULL,
			action varchar(100) NOT NULL,
			request_data longtext,
			response_data longtext,
			status varchar(50) NOT NULL,
			PRIMARY KEY  (id),
			KEY timestamp (timestamp),
			KEY source (source)
		) {$collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * Append one row.
	 *
	 * @param string $source  Logical source, e.g. "MCP Server" / "OAuth Server".
	 * @param string $action  e.g. "tools/call:wp_get_posts" or "oauth:token".
	 * @param array  $request Request context (keys only — never raw values).
	 * @param array  $response Response context.
	 * @param string $status  "success" | "error".
	 */
	public static function log(string $source, string $action, array $request = [], array $response = [], string $status = 'success'): void
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin log table.
		$wpdb->insert(
			self::table(),
			[
				// UTC from PHP: the column default is the database server's own clock and zone.
				'timestamp'     => gmdate('Y-m-d H:i:s'),
				'source'        => $source,
				'action'        => $action,
				'request_data'  => wp_json_encode($request),
				'response_data' => wp_json_encode($response),
				'status'        => $status,
			],
			['%s', '%s', '%s', '%s', '%s', '%s']
		);
	}

	/** Delete rows older than KEEP_DAYS. Runs on the daily cleanup cron. */
	public static function cleanup_expired(): void
	{
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin log table.
		$wpdb->query($wpdb->prepare("DELETE FROM %i WHERE timestamp < DATE_SUB(UTC_TIMESTAMP(), INTERVAL %d DAY)", $table, self::KEEP_DAYS));
	}

	/**
	 * A page of log rows, newest first.
	 *
	 * @param int $per_page
	 * @param int $offset
	 * @return array{rows:array,total:int}
	 */
	public static function paginate(int $per_page, int $offset): array
	{
		global $wpdb;
		$table = self::table();
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom plugin log table.
		$total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $table));
		$rows  = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM %i ORDER BY timestamp DESC LIMIT %d OFFSET %d", $table, $per_page, $offset)
		);
		// phpcs:enable
		return ['rows' => is_array($rows) ? $rows : [], 'total' => $total];
	}
}
