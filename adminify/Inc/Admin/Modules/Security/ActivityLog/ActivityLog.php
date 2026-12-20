<?php
/**
 * Activity Log module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\ActivityLog
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\ActivityLog;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * The card that installs and opens Activity Logs. The logging itself is Activity Logs' job,
 * so this module stores nothing and hooks nothing (MODULE_ADDONS in registry.ts).
 */
class ActivityLog extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {}
}
