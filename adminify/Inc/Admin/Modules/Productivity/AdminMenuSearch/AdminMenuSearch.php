<?php
/**
 * Admin Menu Search module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\AdminMenuSearch
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\AdminMenuSearch;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Admin Menu Search: a wholly Pro module; the free manifest only shows its locked card.
 */
class AdminMenuSearch extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
