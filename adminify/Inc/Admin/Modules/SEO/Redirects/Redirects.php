<?php
/**
 * Redirects module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\Redirects
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\Redirects;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Redirects, wholly Pro: redirects, gone addresses and the 404 log.
 * `boot()` is empty on purpose; RedirectsPro attaches the behaviour on licensed sites.
 * Services\Store stays here: Email Reports reads the 404 log through it.
 */
class Redirects extends BaseModule {

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/seo/redirects/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
