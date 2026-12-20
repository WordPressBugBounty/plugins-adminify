<?php
/**
 * IndexNow module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\Indexnow
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\Indexnow;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * IndexNow, wholly Pro: tell search engines when a post is published, changed or removed.
 * `boot()` is empty on purpose; IndexnowPro attaches the behaviour on licensed sites.
 */
class Indexnow extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists the post types it would pick from.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/seo/indexnow/clean_setting', null, $key, $value );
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
	 * Stops the queued sends (IndexnowPro::EVENT), which the Pro half schedules.
	 */
	public function on_disable(): void {
		wp_clear_scheduled_hook( 'pxlbsadminify_indexnow_send' );
	}
}
