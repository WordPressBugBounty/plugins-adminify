<?php
/**
 * Admin Body Font module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminBodyFont
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminBodyFont;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Admin Body Font: a wholly Pro module; the free manifest only shows its locked card.
 */
class AdminBodyFont extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
