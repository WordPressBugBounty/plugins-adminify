<?php
/**
 * Updates Manager module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Utilities\UpdatesManager
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Utilities\UpdatesManager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Updates Manager: a wholly Pro module; the free manifest only shows its locked card.
 */
class UpdatesManager extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/utilities/updates_manager/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Empty on purpose — every line of behaviour belongs to the Pro half.
	 */
	public function boot(): void {
	}
}
