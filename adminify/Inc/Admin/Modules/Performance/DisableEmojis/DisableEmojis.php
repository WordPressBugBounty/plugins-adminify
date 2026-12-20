<?php
/**
 * Disable Emojis module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\DisableEmojis
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\DisableEmojis;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable Emojis.
 */
class DisableEmojis extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		// Front end and embeds: the detection script and the styles
		// (wp_enqueue_emoji_styles since 6.4, print_emoji_styles before).
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'embed_head', 'print_emoji_detection_script' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'enqueue_embed_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );

		// Feeds and email keep the emoji characters instead of <img> tags.
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );

		// Keep text smilies and print no emoji base URL.
		// This also drops the s.w.org dns-prefetch hint on older cores.
		add_filter( 'option_use_smilies', '__return_false' );
		add_filter( 'emoji_svg_url', '__return_false' );

		// wp-admin adds its emoji hooks after init, so they come off later.
		add_action( 'admin_init', array( $this, 'remove_admin_emojis' ) );

		add_filter( 'tiny_mce_plugins', array( $this, 'remove_tinymce_plugin' ) );
	}

	/**
	 * Unhook the admin's detection script and styles.
	 *
	 * @return void
	 */
	public function remove_admin_emojis() {
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
	}

	/**
	 * Drop the classic editor's emoji plugin.
	 *
	 * @param array $plugins TinyMCE plugins.
	 * @return array
	 */
	public function remove_tinymce_plugin( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
	}
}
