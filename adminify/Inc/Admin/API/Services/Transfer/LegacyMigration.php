<?php
/**
 * One-time v4 → v5 settings migration.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn\Health;
use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services\ColorMode;
use PXLBSAdminify\Inc\Admin\Modules\ModuleRegistry;

/**
 * Moves a v4 site's settings into v5 storage once, via LegacyConverter, after update or activation.
 * The v4 option is left in place and v4 values overwrite what v5 holds.
 */
class LegacyMigration {

	/** Set once the migration has run; holds the version that ran it. */
	const FLAG = 'pxlbsadminify_v5_migrated';

	/** The v4 settings option. */
	const V4_OPTION = 'pxlbsadminify_settings';

	/** v4 kept Dashboard & Welcome widgets in an option of their own. */
	const V4_DASHBOARD_WIDGETS_OPTION = 'pxlbsadminify_dasboard_widgets';

	/** v4 kept the Menu Editor's menu in an option of its own. */
	const V4_MENU_EDITOR_OPTION = 'pxlbsadminify_menu_settings';

	/**
	 * Migrate, unless it already happened.
	 *
	 * @return void
	 */
	public static function run() {
		if ( get_option( self::FLAG ) ) {
			return;
		}

		// A throw part-way leaves the flag unset, so the next admin request tries again.
		try {
			self::migrate();
		} catch ( \Throwable $e ) {
			error_log( 'Adminify v5 migration failed, will retry: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- a failed upgrade must leave a trace.
			return;
		}

		// Autoloaded: the admin upgrade check reads it on every admin request.
		update_option( self::FLAG, PXLBSADMINIFY_VER, true );
	}

	/**
	 * Apply v4 settings and user meta; run() sets the flag once this returns.
	 *
	 * @return void
	 */
	private static function migrate() {
		$v4 = (array) get_option( self::V4_OPTION, array() );

		// Folded in under its own key, so the converter maps it like the rest.
		$widgets = get_option( self::V4_DASHBOARD_WIDGETS_OPTION, array() );
		if ( is_array( $widgets ) && isset( $widgets['dashboard_widget_types'] ) && is_array( $widgets['dashboard_widget_types'] ) ) {
			$v4['dashboard_widget_types'] = $widgets['dashboard_widget_types'];
		}

		$menu = get_option( self::V4_MENU_EDITOR_OPTION, array() );
		if ( is_array( $menu ) && $menu ) {
			$v4['admin_menu_editor'] = $menu;
		}

		if ( LegacyConverter::is_v4( $v4 ) ) {
			// No licence check, and trusted: code fields need unfiltered_html, and without it v4 code
			// would migrate as empty strings and never be retried.
			add_filter( 'map_meta_cap', array( __CLASS__, 'allow_code' ), 10, 2 );
			try {
				Bundle::apply( LegacyConverter::convert( $v4 ), array(), false );
			} finally {
				remove_filter( 'map_meta_cap', array( __CLASS__, 'allow_code' ), 10 );
			}
		}

		self::migrate_user_color_modes();
		self::migrate_user_last_logins();

		// The v4 options stay for a rollback, but nothing reads them on a
		// normal request any more — stop loading them on every page.
		if ( function_exists( 'wp_set_options_autoload' ) ) {
			wp_set_options_autoload( array( self::V4_OPTION, self::V4_DASHBOARD_WIDGETS_OPTION, self::V4_MENU_EDITOR_OPTION ), false );
		}
	}

	/**
	 * Grants unfiltered_html while run() applies v4 settings, so existing code is kept.
	 *
	 * @param string[] $caps Primitive caps the check maps to.
	 * @param string   $cap  The capability asked for.
	 * @return string[]
	 */
	public static function allow_code( $caps, $cap ) {
		return 'unfiltered_html' === $cap ? array( 'exist' ) : $caps;
	}

	/**
	 * Copy each user's v4 last-login time to v5's prefixed key, unless v5 already holds a later one.
	 * Set-based, not a loop per user: a shop or membership site can have tens of thousands.
	 *
	 * @return void
	 */
	private static function migrate_user_last_logins() {
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time migration; the user meta cache is flushed below.
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE %i n INNER JOIN %i o ON o.user_id = n.user_id AND o.meta_key = %s
				SET n.meta_value = o.meta_value
				WHERE n.meta_key = %s AND CAST(o.meta_value AS UNSIGNED) > CAST(n.meta_value AS UNSIGNED)',
				$wpdb->usermeta,
				$wpdb->usermeta,
				Health::LEGACY_LAST_LOGIN,
				Health::LAST_LOGIN
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (user_id, meta_key, meta_value)
				SELECT o.user_id, %s, MAX(CAST(o.meta_value AS UNSIGNED)) FROM %i o
				WHERE o.meta_key = %s AND CAST(o.meta_value AS UNSIGNED) > 0
				AND NOT EXISTS ( SELECT 1 FROM %i n WHERE n.user_id = o.user_id AND n.meta_key = %s )
				GROUP BY o.user_id',
				$wpdb->usermeta,
				Health::LAST_LOGIN,
				$wpdb->usermeta,
				Health::LEGACY_LAST_LOGIN,
				$wpdb->usermeta,
				Health::LAST_LOGIN
			)
		);
		// phpcs:enable

		self::forget_user_meta();
	}

	/**
	 * Copy each user's light/dark choice from v4's `color_mode` meta to v5's key ("auto" as system).
	 * Only valid modes are copied: `color_mode` is a generic key other plugins may use.
	 *
	 * @return void
	 */
	private static function migrate_user_color_modes() {
		global $wpdb;

		$modes = array_merge( ColorMode::MODES, array( ColorMode::LEGACY_AUTO ) );
		$in    = implode( ', ', array_fill( 0, count( $modes ), '%s' ) );
		$mode  = 'IF(o.meta_value = %s, %s, o.meta_value)';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- one-time migration; $in and $mode hold only placeholders, args passed as an array.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE %i n INNER JOIN %i o ON o.user_id = n.user_id AND o.meta_key = %s
				SET n.meta_value = {$mode}
				WHERE n.meta_key = %s AND o.meta_value IN ({$in})",
				array_merge(
					array( $wpdb->usermeta, $wpdb->usermeta, ColorMode::LEGACY_USER_META, ColorMode::LEGACY_AUTO, ColorMode::SYSTEM, ColorMode::USER_META ),
					$modes
				)
			)
		);

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO %i (user_id, meta_key, meta_value)
				SELECT o.user_id, %s, MAX({$mode}) FROM %i o
				WHERE o.meta_key = %s AND o.meta_value IN ({$in})
				AND NOT EXISTS ( SELECT 1 FROM %i n WHERE n.user_id = o.user_id AND n.meta_key = %s )
				GROUP BY o.user_id",
				array_merge(
					array( $wpdb->usermeta, ColorMode::USER_META, ColorMode::LEGACY_AUTO, ColorMode::SYSTEM, $wpdb->usermeta, ColorMode::LEGACY_USER_META ),
					$modes,
					array( $wpdb->usermeta, ColorMode::USER_META )
				)
			)
		);
		// phpcs:enable

		self::forget_user_meta();
	}

	/**
	 * Drop cached user meta, which the queries above changed behind the cache's back.
	 *
	 * @return void
	 */
	private static function forget_user_meta() {
		if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'user_meta' );
		}
	}

	/**
	 * Each module's on/off from v4, by its manifest's legacy_path; ModuleState seeds itself from it once.
	 *
	 * @return array<string, array<string, int>>
	 */
	public static function module_toggles(): array {
		$v4    = get_option( self::V4_OPTION, array() );
		$v4    = is_array( $v4 ) ? $v4 : array();
		$state = array();

		foreach ( ModuleRegistry::toggleable() as $module ) {
			if ( empty( $module['legacy_path'] ) ) {
				continue;
			}

			$node = $v4;
			foreach ( $module['legacy_path'] as $segment ) {
				if ( ! is_array( $node ) || ! isset( $node[ $segment ] ) ) {
					$node = null;
					break;
				}
				$node = $node[ $segment ];
			}

			$state[ (string) $module['category'] ][ (string) $module['slug'] ] = empty( $node ) ? 0 : 1;
		}

		return $state;
	}
}
