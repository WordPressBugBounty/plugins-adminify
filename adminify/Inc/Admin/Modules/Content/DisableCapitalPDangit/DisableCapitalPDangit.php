<?php
/**
 * Disable Capital "P" Dangit module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\DisableCapitalPDangit
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\DisableCapitalPDangit;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable Capital "P" Dangit.
 */
class DisableCapitalPDangit extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		// Everywhere core hooks it, v4's three places plus the rest.
		foreach ( array( 'the_content', 'the_title', 'wp_title', 'document_title', 'widget_text_content' ) as $filter ) {
			remove_filter( $filter, 'capital_P_dangit', 11 );
		}
		remove_filter( 'comment_text', 'capital_P_dangit', 31 );
	}
}
