<?php
/**
 * SVG Upload module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Media\SvgUpload
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Media\SvgUpload;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * SVG Upload, wholly Pro.
 * `boot()` is empty on purpose; SvgUploadPro attaches the behaviour on licensed sites.
 */
class SvgUpload extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array( SettingsOptions::ROLES );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/media/svg_upload/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
