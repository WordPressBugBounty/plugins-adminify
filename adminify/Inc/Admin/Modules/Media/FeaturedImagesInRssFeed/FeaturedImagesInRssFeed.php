<?php
/**
 * Featured Images in RSS Feed module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Media\FeaturedImagesInRssFeed
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Media\FeaturedImagesInRssFeed;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Puts the post's featured image above its content and excerpt in RSS feeds.
 */
class FeaturedImagesInRssFeed extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		add_filter( 'the_excerpt_rss', array( $this, 'prepend_thumbnail' ) );
		add_filter( 'the_content_feed', array( $this, 'prepend_thumbnail' ) );
	}

	/**
	 * Put the featured image before the feed item's text.
	 *
	 * @param string $content Feed content or excerpt, already filtered.
	 * @return string
	 */
	public function prepend_thumbnail( $content ) {
		$post = get_post();

		if ( ! $post || ! has_post_thumbnail( $post ) ) {
			return $content;
		}

		return '<p>' . get_the_post_thumbnail( $post ) . '</p>' . $content;
	}
}
