<?php
/**
 * Disable Random Redirect module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\DisableRandomRedirect
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\DisableRandomRedirect;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable Random Redirect, wholly Pro: turns off WordPress 7.2's /random/ and ?random redirects.
 * `boot()` is empty on purpose; DisableRandomRedirectPro attaches the behaviour on licensed sites.
 */
class DisableRandomRedirect extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Core builds the /random/ rewrite rules from the filter the Pro half adds: drop them so the next request rebuilds them without.
	 */
	public function on_enable(): void {
		delete_option( 'rewrite_rules' );
	}

	/**
	 * {@inheritDoc}
	 * The same, so the rules come back.
	 */
	public function on_disable(): void {
		delete_option( 'rewrite_rules' );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
