<?php
/**
 * robots.txt & ads.txt module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\RobotsAdsTxt
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\RobotsAdsTxt;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * robots.txt, ads.txt and app-ads.txt, wholly Pro.
 * `boot()` is empty on purpose; RobotsAdsTxtPro attaches the behaviour on licensed sites.
 */
class RobotsAdsTxt extends BaseModule {

	/** The files this module answers for, and where each one's text lives. */
	const FILES = array(
		'ads.txt'     => 'ads',
		'app-ads.txt' => 'app_ads',
	);

	/**
	 * {@inheritDoc}
	 * Tells the panel which files a real file already answers, and where each can be read.
	 */
	public function settings_options(): array {
		$files = array();

		foreach ( array_merge( array( 'robots.txt' => 'robots' ), self::FILES ) as $file => $key ) {
			$files[ $key ] = array(
				'url'    => home_url( '/' . $file ),
				'onDisk' => file_exists( ABSPATH . $file ),
			);
		}

		return array(
			SettingsOptions::CUSTOM => array(
				'files' => $files,
				// With this off, WordPress's own robots.txt tells every robot
				// to go away, whatever is added here.
				'public' => (bool) get_option( 'blog_public' ),
			),
		);
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/seo/robots_ads_txt/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
