<?php
/**
 * Disable Feed Links module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\DisableFeedLinks
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\DisableFeedLinks;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Removes feed <link> tags from <head> and redirects every feed request to the home page.
 */
class DisableFeedLinks extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'feed_links', 2 );

		foreach ( array( 'rdf', 'rss', 'rss2', 'atom' ) as $feed ) {
			remove_action( 'do_feed_' . $feed, 'do_feed_' . $feed, 10 );
			add_action( 'do_feed_' . $feed, array( $this, 'redirect' ), 1 );
		}
	}

	/**
	 * Redirect a feed request to the home page.
	 * Target and status keep v4's filter names, so existing customisations still apply.
	 *
	 * @return void
	 */
	public function redirect() {
		$target = apply_filters( 'pxlbsadminify_module/content/disable_feed_links/redirect_target', home_url() );
		$status = apply_filters( 'pxlbsadminify_module/content/disable_feed_links/redirect_status', 301 );

		wp_safe_redirect( $target, $status );
		exit;
	}
}
