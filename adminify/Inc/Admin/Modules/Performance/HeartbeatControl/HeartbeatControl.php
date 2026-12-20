<?php
/**
 * Heartbeat Control module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\HeartbeatControl
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\HeartbeatControl;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Heartbeat Control, a Pro-only module; the free manifest shows a locked card.
 * Fields and behaviour live in Pro/Modules/Performance/HeartbeatControl/HeartbeatControlPro.php.
 */
class HeartbeatControl extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
