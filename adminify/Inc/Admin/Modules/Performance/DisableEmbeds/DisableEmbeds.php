<?php
/**
 * Disable Embeds module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\DisableEmbeds
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\DisableEmbeds;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable Embeds, a Pro-only module; the free manifest shows a locked card.
 * Behaviour lives in Pro/Modules/Performance/DisableEmbeds/DisableEmbedsPro.php.
 */
class DisableEmbeds extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
