<?php
/**
 * Hide Admin Notices module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\HideAdminNotices
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\HideAdminNotices;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Hide Admin Notices: a wholly Pro module; the free manifest only shows its locked card.
 */
class HideAdminNotices extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * None in the free build: every field is Pro, declared by the Pro half.
	 */
	public function settings_defaults(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 *
	 * The roles the "User Roles" field picks from.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::ROLES );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Empty on purpose — every line of behaviour belongs to the Pro half.
	 */
	public function boot(): void {
	}
}
