<?php
/**
 * Restrict Upload Types module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\RestrictUploads
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\RestrictUploads;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\Security\RestrictUploads\Services\FileTypes;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Restrict Upload Types, wholly Pro: only the chosen extensions can be uploaded.
 * `boot()` is empty on purpose; RestrictUploadsPro attaches the behaviour on licensed sites.
 * The type list stays here: the locked panel lists it, and the Pro half reads it.
 */
class RestrictUploads extends BaseModule {

	/**
	 * Every offered extension => mime.
	 *
	 * @return array<string, string>
	 */
	public function all_types(): array {
		// Core's full list plus what others add, not the allowed list: that one is
		// already narrowed by this module's own filter.
		$allowed = wp_get_mime_types() + (array) apply_filters( 'upload_mimes', array(), null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core's hook.
		// Never uploadable, as get_allowed_mime_types() drops them.
		unset( $allowed['swf'], $allowed['exe'] );
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			unset( $allowed['htm|html'], $allowed['js'] );
		}

		return FileTypes::all( $allowed );
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array( SettingsOptions::CUSTOM => array( 'fileTypes' => FileTypes::options( $this->all_types() ) ) );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/security/restrict_uploads/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
