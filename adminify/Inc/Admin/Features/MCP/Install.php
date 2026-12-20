<?php
/**
 * MCP schema installer, run at runtime since modules have no activation hook.
 * Creates missing tables when the db-version lags, and flushes rewrite rules once per version.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\TokenStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\SessionStore;

/**
 * Runtime installer / schema healer.
 */
class Install
{
	/** Option holding the schema version last installed. */
	const DB_VERSION_OPTION = 'pxlbsadminify_mcp_db_version';

	/** Bump when any table schema changes. */
	const SCHEMA_VERSION = '1.0.0';

	/** Set for an hour when the tables could not be created. */
	const INSTALL_FAILED = 'pxlbsadminify_mcp_install_failed';

	/**
	 * Create/heal schema when out of date, then schedule cron + flush rewrites.
	 */
	public static function maybe_install(): void
	{
		// The probe is two queries, so only on a wp-admin page: a lost table is healed on an admin's next visit.
		$probe = is_admin() && !wp_doing_ajax();
		if (get_option(self::DB_VERSION_OPTION) === self::SCHEMA_VERSION && (!$probe || self::tables_exist())) {
			self::ensure_cron();
			return;
		}

		// The last try could not create the tables (no CREATE grant): wait before dbDelta again.
		if (get_transient(self::INSTALL_FAILED)) {
			return;
		}

		TokenStore::create_tables();
		SessionStore::create_tables();
		LogStore::create_tables();

		self::ensure_cron();

		// One-time rewrite flush so /authorize, /token, /register and the
		// .well-known routes resolve immediately after install/upgrade.
		flush_rewrite_rules(false);

		if (self::tables_exist()) {
			update_option(self::DB_VERSION_OPTION, self::SCHEMA_VERSION);
		} else {
			set_transient(self::INSTALL_FAILED, 1, HOUR_IN_SECONDS);
		}
	}

	/** Verify the tables OAuth + sessions depend on physically exist. */
	private static function tables_exist(): bool
	{
		global $wpdb;
		$required = [TokenStore::clients_table(), SessionStore::table()];
		foreach ($required as $table) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- schema probe.
			if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
				return false;
			}
		}
		return true;
	}

	/** Schedule the daily cleanup event if it is not already queued. */
	private static function ensure_cron(): void
	{
		if (!wp_next_scheduled(MCP::CRON_HOOK)) {
			wp_schedule_event(time(), 'daily', MCP::CRON_HOOK);
		}
	}
}
