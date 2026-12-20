<?php
/**
 * Settings › General › Advanced: clearing caches and stored data.
 *
 * @package PXLBSAdminify\Inc\Admin\Settings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Settings;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration;
use PXLBSAdminify\Inc\Admin\API\Services\Transfer\UiBuilderMigration;
use PXLBSAdminify\Inc\Admin\Features\MCP\Install;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeIndex;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeRepository;
use PXLBSAdminify\Inc\Admin\Modules\ModuleRegistry;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Modules\ModuleState;
use PXLBSAdminify\Inc\Classes\Upgrades\UploadsMove;
use PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons\AddonAbsorber;

/**
 * Each method returns how many stored rows it removed.
 */
class Cleanup {

	/** Transient name prefixes that only cache what can be fetched or built again. */
	const CACHE_TRANSIENTS = array(
		'pxlbsadminify_addon_plugins_data',
		'pxlbsadminify_checkout_plans',
		'pxlbsadminify_ga_stats',
		'pxlbsadminify_storage_database',
		'pxlbsadminify_storage_sizes',
		'pxlbsadminify_ui_builder_',
		'adminify_has_gravatar_',
	);

	/**
	 * Install and migration records Clear All Data leaves: deleting them would re-run one-time work
	 * (moving uploads, absorbing add-ons) or orphan UI Builder themes, which are posts and stay.
	 */
	const KEEP = array(
		'pxlbsadminify_version',
		'pxlbsadminify_activation_time',
		LegacyMigration::FLAG,
		UiBuilderMigration::OPTION,
		UiBuilderMigration::UNIFIED,
		UploadsMove::DONE,
		Install::DB_VERSION_OPTION,
		AddonAbsorber::OPTION,
		ThemeIndex::OPTION,
		ThemeRepository::OPTION_FALLBACK,
	);

	/**
	 * The module list cache and cached remote or computed data.
	 *
	 * @return int
	 */
	public static function clear_cache(): int {
		$count = delete_option( ModuleRegistry::CACHE_OPTION ) ? 1 : 0;

		foreach ( self::CACHE_TRANSIENTS as $prefix ) {
			foreach ( self::transients( $prefix ) as $name ) {
				$count += delete_transient( $name ) ? 1 : 0;
			}
		}

		return $count;
	}

	/**
	 * Settings of every module that is switched off.
	 *
	 * @return int
	 */
	public static function clear_inactive(): int {
		$state   = ModuleState::instance();
		$modules = ModulesManager::instance();
		$count   = 0;

		foreach ( array_keys( ModuleRegistry::all() ) as $id ) {
			if ( ! $state->is_enabled( (string) $id ) ) {
				$count += $modules->delete_module_data( (string) $id ) ? 1 : 0;
			}
		}

		return $count;
	}

	/**
	 * Every Adminify option and transient on this site, except KEEP. Posts and custom tables stay.
	 *
	 * @return int
	 */
	public static function clear_all(): int {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off listing of this plugin's rows; no API lists options by prefix.
		$names = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( 'pxlbsadminify_' ) . '%',
				$wpdb->esc_like( '_transient_pxlbsadminify_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_pxlbsadminify_' ) . '%'
			)
		);

		$count = 0;
		foreach ( array_diff( (array) $names, self::KEEP ) as $name ) {
			$count += delete_option( $name ) ? 1 : 0;
		}

		return $count;
	}

	/**
	 * Transient names starting with a prefix.
	 *
	 * @param string $prefix Name prefix.
	 * @return string[]
	 */
	private static function transients( string $prefix ): array {
		global $wpdb;

		$column = '_transient_' . $prefix;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- no API lists transients by prefix.
		$rows = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
				$wpdb->esc_like( $column ) . '%'
			)
		);

		return array_map(
			static function ( $row ) {
				return substr( (string) $row, strlen( '_transient_' ) );
			},
			(array) $rows
		);
	}
}
