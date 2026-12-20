<?php
/**
 * Registration Date Column module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\RegistrationDateColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\RegistrationDateColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Registration Date Column, wholly Pro: when each user signed up, on the Users screen.
 * `boot()` is empty on purpose; RegistrationDateColumnPro attaches the behaviour on licensed sites.
 */
class RegistrationDateColumn extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
