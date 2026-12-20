<?php
/**
 * Who Is Online module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\UsersManagement\ActiveUsers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\UsersManagement\ActiveUsers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Who Is Online, wholly Pro: a toolbar count of the accounts about right now.
 * `boot()` is empty on purpose; ActiveUsersPro attaches the behaviour on licensed sites.
 */
class ActiveUsers extends BaseModule {

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/users_management/active_users/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing should keep a record of where people were once this is off (ActiveUsersPro's Presence::META).
	 */
	public function on_disable(): void {
		delete_metadata( 'user', 0, 'pxlbsadminify_last_active', '', true );
	}
}
