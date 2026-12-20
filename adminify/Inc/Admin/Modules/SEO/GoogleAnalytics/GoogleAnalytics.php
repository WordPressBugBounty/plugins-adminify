<?php
/**
 * Google Analytics module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\GoogleAnalytics
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\GoogleAnalytics;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Google Analytics, wholly Pro: the GA4 tag, and stats on the Dashboard, in builder widgets and MCP tools.
 * `boot()` is empty on purpose; GoogleAnalyticsPro attaches the behaviour on licensed sites.
 */
class GoogleAnalytics extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists the roles it would pick from.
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
		return apply_filters( 'pxlbsadminify_module/seo/google_analytics/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
