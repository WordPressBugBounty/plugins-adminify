<?php
/**
 * User Role Editor module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\UserRoleEditor
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\UserRoleEditor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * The card that installs and opens RoleMaster Suite. Roles themselves are RoleMaster Suite's job,
 * so this module stores nothing and hooks nothing (MODULE_ADDONS in registry.ts).
 */
class UserRoleEditor extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {}
}
