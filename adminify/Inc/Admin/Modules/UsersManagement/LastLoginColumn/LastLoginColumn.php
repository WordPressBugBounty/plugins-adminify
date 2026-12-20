<?php
/**
 * Last Login Column module; its metadata lives in module.json.
 * ModuleRegistry reads only the manifest, so a switched-off module never loads this file.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\LastLoginColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\LastLoginColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Last Login Column, a wholly Pro module listed here as a locked card.
 * `boot()` is empty on purpose; LastLoginColumnPro attaches itself on licensed sites.
 */
class LastLoginColumn extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
