<?php
/**
 * Image Upload Control module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Media\ImageUploadControl
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Media\ImageUploadControl;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Image Upload Control, wholly Pro.
 * `boot()` is empty on purpose; ImageUploadControlPro attaches the behaviour on licensed sites.
 */
class ImageUploadControl extends BaseModule {

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/media/image_upload_control/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
