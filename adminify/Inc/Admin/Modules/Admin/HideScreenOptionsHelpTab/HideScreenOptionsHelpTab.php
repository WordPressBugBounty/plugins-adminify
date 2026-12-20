<?php
/**
 * Hide Screen Options & Help Tab module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\HideScreenOptionsHelpTab
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\HideScreenOptionsHelpTab;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Hide Screen Options & Help Tab: a wholly Pro module; the free manifest only shows its locked card.
 */
class HideScreenOptionsHelpTab extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * None in the free build: both fields are Pro, declared by the Pro half.
	 */
	public function settings_defaults(): array {
		return array();
	}

	/**
	 * {@inheritDoc}
	 *
	 * Empty on purpose — every line of behaviour belongs to the Pro half.
	 */
	public function boot(): void {
	}
}
