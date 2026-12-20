<?php
/**
 * Remove Canonical URL module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\RemoveCanonicalUrl
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\RemoveCanonicalUrl;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Remove Canonical URL.
 */
class RemoveCanonicalUrl extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'embed_head', 'rel_canonical' );

		// Yoast SEO prints its own; the filter is inert without it.
		add_filter( 'wpseo_canonical', '__return_false' );
	}
}
