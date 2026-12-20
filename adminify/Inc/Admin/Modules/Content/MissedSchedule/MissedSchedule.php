<?php
/**
 * Missed Schedule Publisher module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\MissedSchedule
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\MissedSchedule;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Missed Schedule Publisher, wholly Pro.
 * `boot()` is empty on purpose; MissedSchedulePro attaches the behaviour on licensed sites.
 */
class MissedSchedule extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
