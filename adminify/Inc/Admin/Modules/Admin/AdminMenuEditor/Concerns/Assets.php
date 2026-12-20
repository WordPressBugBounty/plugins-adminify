<?php
/**
 * What the module puts on admin pages.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services\AdminMenu;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Enqueues the script that opens "new window" menu items in a new tab and keeps items with no link still.
 */
trait Assets {

	/**
	 * Load the script. The menu is edited after the head, so it goes in the footer.
	 *
	 * @return void
	 */
	public function enqueue() {
		wp_enqueue_script( AdminMenu::HANDLE, PXLBSADMINIFY_ASSETS . 'admin/modules/admin-menu-editor/admin-menu-editor' . Utils::assets_ext( '.js' ), array(), PXLBSADMINIFY_VER, true );
	}
}
