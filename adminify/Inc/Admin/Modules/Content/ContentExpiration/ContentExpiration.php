<?php
/**
 * Content Expiration module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\ContentExpiration
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\ContentExpiration;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Content Expiration, wholly Pro: a date a post stops being public.
 * `boot()` is empty on purpose; ContentExpirationPro attaches the behaviour on licensed sites.
 */
class ContentExpiration extends BaseModule {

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
		return apply_filters( 'pxlbsadminify_module/content/content_expiration/clean_setting', null, $key, $value );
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
	 * Forgets the next date due (ContentExpirationPro::NEXT) so a later run never acts on a stale one.
	 */
	public function on_disable(): void {
		delete_option( 'pxlbsadminify_next_expiry' );
	}
}
