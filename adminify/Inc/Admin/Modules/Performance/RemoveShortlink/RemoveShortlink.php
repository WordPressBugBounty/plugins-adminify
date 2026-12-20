<?php
/**
 * Remove Shortlink module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveShortlink
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveShortlink;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Remove Shortlink.
 */
class RemoveShortlink extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'template_redirect', 'wp_shortlink_header', 100 );
	}
}
