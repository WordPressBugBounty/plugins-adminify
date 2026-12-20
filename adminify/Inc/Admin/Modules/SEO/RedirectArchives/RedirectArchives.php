<?php
/**
 * Redirect Archives module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\RedirectArchives
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\RedirectArchives;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Redirect Archives — send chosen archive pages, and search, to the homepage.
 *
 * One switch per template. The v5 port of Tweaks::redirect_to_home().
 */
class RedirectArchives extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Key => default; the default's type sets the stored type, and undeclared keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			// Keep in step with
			// dev/admin/settings/modules/seo/redirect-archives/index.tsx.
			'date'        => false,
			'author'      => false,
			'tag'         => false,
			'category'    => false,
			'post_format' => false,
			'search'      => false,
		);
	}

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; reads $this->settings() and hooks accordingly.
	 */
	public function boot(): void {
		add_action( 'template_redirect', array( $this, 'redirect' ) );
	}

	/**
	 * Redirect the request home when its template is switched on.
	 *
	 * @return void
	 */
	public function redirect() {
		$settings = $this->settings();

		$matches = array(
			'date'        => is_date(),
			'author'      => is_author(),
			'tag'         => is_tag(),
			'category'    => is_category(),
			'post_format' => is_tax( 'post_format' ),
			'search'      => is_search(),
		);

		foreach ( $matches as $key => $is ) {
			if ( $is && ! empty( $settings[ $key ] ) ) {
				wp_safe_redirect( home_url( '/' ), 301 );
				exit;
			}
		}
	}
}
