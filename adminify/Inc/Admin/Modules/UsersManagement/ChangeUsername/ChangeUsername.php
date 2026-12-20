<?php
/**
 * Change Username module; its metadata lives in module.json.
 * ModuleRegistry reads only the manifest, so a switched-off module never loads this file.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\ChangeUsername
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\ChangeUsername;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Change Username, a wholly Pro module listed here as a locked card.
 * `boot()` is empty on purpose; ChangeUsernamePro attaches itself on licensed sites.
 */
class ChangeUsername extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
