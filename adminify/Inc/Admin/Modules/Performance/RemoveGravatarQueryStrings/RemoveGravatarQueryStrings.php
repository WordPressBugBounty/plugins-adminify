<?php
/**
 * Remove Gravatar Query Strings module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveGravatarQueryStrings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveGravatarQueryStrings;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Remove Gravatar Query Strings.
 */
class RemoveGravatarQueryStrings extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		add_filter( 'get_avatar_url', array( $this, 'remove_query_string' ) );
	}

	/**
	 * Strip the query string from gravatar.com URLs only; other avatar hosts may need theirs.
	 *
	 * @param string $url Avatar URL.
	 * @return string
	 */
	public function remove_query_string( $url ) {
		$host = (string) wp_parse_url( (string) $url, PHP_URL_HOST );

		if ( 'gravatar.com' !== $host && '.gravatar.com' !== substr( $host, -13 ) ) {
			return $url;
		}

		return strtok( (string) $url, '?' );
	}
}
