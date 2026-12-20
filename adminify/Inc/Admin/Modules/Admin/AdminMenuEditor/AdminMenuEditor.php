<?php
/**
 * Admin Menu Editor module: metadata in module.json, behaviour here and in ./Concerns.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns\Assets;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns\EditsMenu;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns\MenuSnapshot;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns\SanitizesMenu;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services\AdminMenu;
use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Admin Menu Editor: rename, reorder, re-icon and hide wp-admin menu items, kept as one `menu` list.
 * The menu's look lives in Admin UI Builder; custom items and per-user hiding are Pro.
 */
class AdminMenuEditor extends BaseModule implements AdminMenu {

	use SanitizesMenu;
	use MenuSnapshot;
	use EditsMenu;
	use Assets;

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		// Keep in step with dev/admin/settings/modules/admin/admin-menu-editor/menu.ts.
		return array(
			// See Concerns\SanitizesMenu for an entry's shape.
			'menu' => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Roles for "Hidden for", and a copy of WordPress's menu, since a REST request builds none.
	 */
	public function settings_options(): array {
		return array(
			SettingsOptions::ROLES,
			SettingsOptions::CUSTOM => array(
				'adminMenu' => self::snapshot(),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * `menu` is deeper than the default cleaning goes.
	 */
	public function clean_setting( string $key, $value ) {
		return 'menu' === $key ? self::clean_menu( $value ) : null;
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is switched on. Wiring only.
	 */
	public function boot(): void {
		// parent_file fires after every admin_menu callback, just before printing:
		// copy WordPress's menu first, then apply the edits.
		add_filter( 'parent_file', array( $this, 'capture_menu' ), 799 );
		add_filter( 'parent_file', array( $this, 'apply_menu' ), 900 );
	}
}
