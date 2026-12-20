<?php
/**
 * Change Admin Text module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\ChangeAdminText
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\ChangeAdminText;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Change Admin Text, wholly Pro: replace translated strings WordPress and plugins print.
 * `boot()` is empty on purpose; ChangeAdminTextPro attaches the behaviour on licensed sites.
 */
class ChangeAdminText extends BaseModule {

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/admin/change_admin_text/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
