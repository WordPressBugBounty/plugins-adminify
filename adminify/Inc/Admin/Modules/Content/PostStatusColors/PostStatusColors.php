<?php
/**
 * Post Status Background Colors module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\PostStatusColors
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\PostStatusColors;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * A wholly Pro module, listed here only so the browser can show it as a locked card.
 * boot() and the settings are empty; PostStatusColorsPro supplies both on licensed sites.
 */
class PostStatusColors extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
