<?php
/**
 * Last Updated Date module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\LastUpdatedDate
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\LastUpdatedDate;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Shows "Last updated on <date>" above or below a post edited on a later day than it was published.
 */
class LastUpdatedDate extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Keep in step with
			// dev/admin/settings/modules/content/last-updated-date/index.tsx.
			'post_types' => array( 'post' ),
			'position'   => 'before',
			// {date} is the updated date in the site's date format.
			'label'      => __( 'Last updated on {date}', 'adminify' ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * Keep post types to registered ones and position to a known value.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Incoming value.
	 * @return mixed|null
	 */
	public function clean_setting( string $key, $value ) {
		switch ( $key ) {
			case 'post_types':
				return SettingsOptions::clean_slugs( $value, SettingsOptions::POST_TYPES );
			case 'position':
				return in_array( $value, array( 'before', 'after' ), true ) ? $value : 'before';
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		add_filter( 'the_content', array( $this, 'add_to_content' ), 20 );
	}

	/**
	 * Before or after the post's content, on its own page and in lists of full posts.
	 *
	 * @param string $content The content.
	 * @return string
	 */
	public function add_to_content( $content ) {
		$settings = $this->settings();
		if ( ! in_array( get_post_type(), (array) $settings['post_types'], true ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		// Auto-made excerpts run the_content too.
		if ( is_feed() || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		// Days in the site's timezone.
		if ( get_the_modified_time( 'Y-m-d' ) <= get_the_time( 'Y-m-d' ) ) {
			return $content;
		}

		$text = str_replace( '{date}', get_the_modified_date(), (string) $settings['label'] );
		$line = '<p class="pxlbsadminify-last-updated">' . esc_html( $text ) . '</p>';

		return 'after' === $settings['position'] ? $content . $line : $line . $content;
	}
}
