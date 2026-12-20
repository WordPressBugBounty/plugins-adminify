<?php
/**
 * Custom Post Statuses module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\PostStatuses
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\PostStatuses;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Custom Post Statuses, wholly Pro.
 * `boot()` is empty on purpose; PostStatusesPro attaches the behaviour on licensed sites.
 */
class PostStatuses extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists what it would pick from.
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
		return apply_filters( 'pxlbsadminify_module/content/post_statuses/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
