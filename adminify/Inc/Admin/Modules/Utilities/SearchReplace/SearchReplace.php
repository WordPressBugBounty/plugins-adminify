<?php
/**
 * Search & Replace module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Utilities\SearchReplace
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Utilities\SearchReplace;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Search & Replace, wholly Pro: find and replace text across the database.
 * `boot()` is empty on purpose; SearchReplacePro attaches the screen and routes on licensed sites.
 */
class SearchReplace extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
