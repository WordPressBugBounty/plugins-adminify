<?php
/**
 * Revisions Control module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\RevisionsControl
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\RevisionsControl;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Revisions Control, wholly Pro.
 * `boot()` is empty on purpose; RevisionsControlPro attaches the behaviour on licensed sites.
 */
class RevisionsControl extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists what it would pick from.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
