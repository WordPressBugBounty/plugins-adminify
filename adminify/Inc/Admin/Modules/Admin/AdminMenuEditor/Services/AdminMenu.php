<?php
/**
 * Admin Menu Editor's shared names.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constants shared by AdminMenuEditor, its Concerns and its Pro half.
 * An interface because a trait cannot see its host class's constants (as LightDarkMode's ColorMode).
 */
interface AdminMenu {

	/** Most top-level entries (or submenu entries per parent) stored. */
	const MAX_ENTRIES = 300;

	/**
	 * Option holding the copy of WordPress's menu for the panel.
	 * Kept while the module is off, so the drawer has titles the moment it is switched back on.
	 */
	const SNAPSHOT_OPTION = 'pxlbsadminify_admin_menu_snapshot';

	/** Class on entries that open in a new window; the script reads it. */
	const NEW_WINDOW_CLASS = 'adminify-new-window';

	/**
	 * Icon of a custom menu item with none picked. The panel draws the same
	 * one — CUSTOM_ITEM_ICON in dev/admin/settings/modules/admin/admin-menu-editor/menu.ts.
	 */
	const CUSTOM_ITEM_ICON = 'dashicons-admin-links';

	/** Script handle. */
	const HANDLE = 'pxlbsadminify-admin-menu-editor';
}
