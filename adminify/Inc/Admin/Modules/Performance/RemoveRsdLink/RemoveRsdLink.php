<?php
/**
 * Remove RSD Link module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveRsdLink
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveRsdLink;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Remove RSD Link.
 */
class RemoveRsdLink extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'rsd_link' );
	}
}
