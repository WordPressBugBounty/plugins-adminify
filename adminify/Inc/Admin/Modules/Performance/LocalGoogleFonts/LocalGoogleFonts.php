<?php
/**
 * Local Google Fonts module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\LocalGoogleFonts
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\LocalGoogleFonts;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Local Google Fonts, wholly Pro.
 * `boot()` is empty on purpose; LocalGoogleFontsPro attaches the behaviour on licensed sites.
 */
class LocalGoogleFonts extends BaseModule {

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/performance/local_google_fonts/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
