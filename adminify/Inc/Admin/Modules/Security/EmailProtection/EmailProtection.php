<?php
/**
 * Email Address Protection module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\EmailProtection
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\EmailProtection;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Email Address Protection, wholly Pro: emails in content written as character references.
 * `boot()` is empty on purpose; EmailProtectionPro attaches the behaviour on licensed sites.
 */
class EmailProtection extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
