<?php
/**
 * Replace Media module; metadata lives in module.json, behaviour in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Media\ReplaceMedia
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Media\ReplaceMedia;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * A Pro-only module: the free build ships the manifest so the browser can show a locked card.
 * `boot()` and the settings are empty on purpose; ReplaceMediaPro supplies both on licensed sites.
 */
class ReplaceMedia extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
