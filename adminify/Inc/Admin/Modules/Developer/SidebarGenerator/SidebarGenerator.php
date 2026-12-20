<?php
/**
 * Sidebar Generator module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\SidebarGenerator
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\SidebarGenerator;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * A wholly Pro module, listed here only so the browser can show it as a locked card.
 * boot() is empty; SidebarGeneratorPro holds the `sidebars` setting and registers the areas.
 */
class SidebarGenerator extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
