<?php
/**
 * Disable Comments module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\DisableComments
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\DisableComments;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Turns comments off per post type, along with the comment UI around them.
 * Posts and pages are free; other post types and the extra options are Pro.
 */
class DisableComments extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'post_types'                   => array(),
			'remove_admin_bar'             => false,
			'redirect_comments_page'       => false,
			'remove_admin_menu'            => false,
			'remove_discussion_menu'       => false,
			'close_front'                  => false,
			'remove_comment_notes'         => false,
			'remove_url_field'             => false,
			'remove_recent_comments_style' => false,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		$settings = $this->settings();

		if ( $this->chosen_post_types() ) {
			add_action( 'admin_init', array( $this, 'disable_for_post_types' ) );

			add_filter( 'xmlrpc_allow_anonymous_comments', '__return_false' );
			add_filter( 'xmlrpc_methods', array( $this, 'disable_xmlrpc_comments' ) );
			add_filter( 'rest_endpoints', array( $this, 'disable_rest_api_comments_endpoints' ) );
			add_filter( 'rest_pre_insert_comment', array( $this, 'return_blank_comment' ), 10, 2 );
		}

		if ( ! empty( $settings['close_front'] ) ) {
			add_filter( 'comments_open', '__return_false', 20, 2 );
			add_filter( 'pings_open', '__return_false', 20, 2 );
		}

		if ( ! empty( $settings['remove_comment_notes'] ) ) {
			add_filter( 'comment_form_defaults', array( $this, 'remove_comments_notes' ) );
		}

		if ( ! empty( $settings['remove_admin_bar'] ) ) {
			add_action( 'wp_before_admin_bar_render', array( $this, 'remove_admin_bar_menus' ), 0 );
		}

		if ( ! empty( $settings['remove_url_field'] ) ) {
			add_filter( 'comment_form_default_fields', array( $this, 'remove_url_field_comment_form' ) );
		}

		if ( ! empty( $settings['remove_admin_menu'] ) ) {
			add_action( 'admin_menu', array( $this, 'remove_comments_admin_menu' ) );
		}

		if ( ! empty( $settings['remove_discussion_menu'] ) ) {
			add_action( 'admin_menu', array( $this, 'remove_discussion_submenu' ) );
		}

		if ( ! empty( $settings['redirect_comments_page'] ) ) {
			add_action( 'load-edit-comments.php', array( $this, 'redirect_comments_page' ) );
		}

		if ( ! empty( $settings['remove_recent_comments_style'] ) ) {
			add_action( 'widgets_init', array( $this, 'remove_recent_comments_style' ) );
			add_filter( 'show_recent_comments_widget_style', '__return_false' );
		}
	}

	/**
	 * Remove comment and trackback support, and their meta boxes.
	 *
	 * @return void
	 */
	public function disable_for_post_types() {
		foreach ( $this->chosen_post_types() as $post_type ) {
			if ( ! post_type_supports( $post_type, 'comments' ) ) {
				continue;
			}

			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );

			foreach ( array( 'commentstatusdiv', 'commentsdiv', 'trackbacksdiv' ) as $box ) {
				remove_meta_box( $box, $post_type, 'normal' );
				remove_meta_box( $box, $post_type, 'side' );
			}
		}
	}

	/**
	 * Send anyone opening Comments to the dashboard.
	 *
	 * @return void
	 */
	public function redirect_comments_page() {
		wp_safe_redirect( admin_url() );
		exit;
	}

	/** Remove Settings › Discussion. */
	public function remove_discussion_submenu() {
		remove_submenu_page( 'options-general.php', 'options-discussion.php' );
	}

	/** Remove the Comments menu. */
	public function remove_comments_admin_menu() {
		remove_menu_page( 'edit-comments.php' );
	}

	/** Remove the hardcoded .recentcomments style the Recent Comments widget prints. */
	public function remove_recent_comments_style() {
		global $wp_widget_factory;

		if ( isset( $wp_widget_factory->widgets['WP_Widget_Recent_Comments'] ) ) {
			remove_action( 'wp_head', array( $wp_widget_factory->widgets['WP_Widget_Recent_Comments'], 'recent_comments_style' ) );
		}
	}

	/**
	 * Drop a comment posted over REST.
	 *
	 * @link https://plugins.trac.wordpress.org/browser/disable-comments/tags/2.4.5/disable-comments.php
	 *
	 * @param mixed $prepared_comment Prepared comment.
	 * @param mixed $request          Request.
	 * @return null
	 */
	public function return_blank_comment( $prepared_comment, $request ) {
		return null;
	}

	/**
	 * Remove the comments endpoints from the REST API.
	 *
	 * @link https://plugins.trac.wordpress.org/browser/disable-comments/tags/2.4.5/disable-comments.php
	 *
	 * @param array $endpoints Registered endpoints.
	 * @return array
	 */
	public function disable_rest_api_comments_endpoints( $endpoints ) {
		unset( $endpoints['comments'], $endpoints['/wp/v2/comments'], $endpoints['/wp/v2/comments/(?P<id>[\d]+)'] );

		return $endpoints;
	}

	/**
	 * Remove comment creation from XML-RPC.
	 *
	 * @param array $methods XML-RPC methods.
	 * @return array
	 */
	public function disable_xmlrpc_comments( $methods ) {
		unset( $methods['wp.newComment'] );

		return $methods;
	}

	/**
	 * Remove "Your email address will not be published…" from the form.
	 *
	 * @param array $defaults Comment form defaults.
	 * @return array
	 */
	public function remove_comments_notes( $defaults ) {
		$defaults['comment_notes_before'] = '';

		return $defaults;
	}

	/** Remove Comments from the admin bar. */
	public function remove_admin_bar_menus() {
		global $wp_admin_bar;

		$wp_admin_bar->remove_menu( 'comments' );
	}

	/**
	 * Remove the website field from the comment form.
	 *
	 * @param array $fields Comment form fields.
	 * @return array
	 */
	public function remove_url_field_comment_form( $fields ) {
		unset( $fields['url'] );

		return $fields;
	}
}
