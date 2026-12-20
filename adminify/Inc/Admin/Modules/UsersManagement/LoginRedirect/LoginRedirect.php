<?php
/**
 * Login Redirect module; its metadata lives in module.json.
 * ModuleRegistry reads only the manifest, so a switched-off module never loads this file.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\LoginRedirect
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\LoginRedirect;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Login Redirect, wholly Pro: custom login URL, hidden wp-admin, redirects by role or user.
 * `boot()` is empty on purpose; the Pro half attaches itself on licensed sites.
 */
class LoginRedirect extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
