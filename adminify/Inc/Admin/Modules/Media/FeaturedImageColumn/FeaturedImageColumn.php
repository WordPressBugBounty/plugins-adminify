<?php
/**
 * Featured Image Column module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Media\FeaturedImageColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Media\FeaturedImageColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * A Pro-only module: the free build ships the manifest so the browser can show a locked card.
 * `boot()` is empty on purpose; FeaturedImageColumnPro attaches itself on licensed sites.
 */
class FeaturedImageColumn extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
