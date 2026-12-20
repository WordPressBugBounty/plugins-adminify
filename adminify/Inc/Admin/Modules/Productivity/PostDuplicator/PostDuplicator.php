<?php
/**
 * Post Duplicator module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\PostDuplicator
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\PostDuplicator;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * A "Clone" row action that copies a post, its terms and its meta as a draft.
 */
class PostDuplicator extends BaseModule {

	/**
	 * {@inheritDoc}
	 * `post_types` gets the Clone action (empty means off); Pro adds `taxonomies`.
	 */
	public function settings_defaults(): array {
		return array(
			'post_types' => self::FREE_POST_TYPES,
		);
	}

	/**
	 * {@inheritDoc}
	 * Lists `taxonomies` so the panel can draw the Pro field locked.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES, SettingsOptions::TAXONOMIES );
	}

	/**
	 * {@inheritDoc}
	 * Row actions are added on admin_init, once the site's post types are registered.
	 */
	public function boot(): void {
		add_action( 'admin_init', array( $this, 'post_duplicator_init' ) );
	}

	/**
	 * Register the row action, but only for post types that exist.
	 *
	 * @return void
	 */
	public function post_duplicator_init() {
		if ( empty( $this->chosen_post_types( 'post_types', true ) ) ) {
			return;
		}

		add_action( 'admin_action_adminify_duplicate', array( $this, 'duplicate_post_as_draft' ) );
		add_filter( 'post_row_actions', array( $this, 'duplicator_row_actions' ), 10, 2 );
		add_filter( 'page_row_actions', array( $this, 'duplicator_row_actions' ), 10, 2 );
	}

	/**
	 * Check if current user can clone
	 *
	 * @param int|\WP_Post $post Post being cloned.
	 * @return bool
	 */
	public function user_can_clone( $post ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return false;
		}

		if ( current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) {
			return true;
		}

		if ( current_user_can( 'contributor' ) || current_user_can( 'author' ) ) {
			$get_current_user_id = get_current_user_id();
			$post                = get_post( $post );
			$author_id           = $post->post_author;
			if ( $get_current_user_id == $author_id ) {
				return true;
			}
		}
		return false;
	}

	/*
	 * Add the duplicate link to action list for post_row_actions
	 */
	public function duplicator_row_actions( $actions, $post ) {
		$post_type          = $post->post_type;
		$allowed_post_types = $this->chosen_post_types( 'post_types', true );
		if ( ! in_array( $post_type, $allowed_post_types ) ) {
			return $actions;
		}
		if ( ! $this->user_can_clone( $post ) ) {
			return $actions;
		}

		$adminify_duplicate_link = admin_url( 'admin.php?action=adminify_duplicate&post=' . $post->ID );
		$adminify_duplicate_link = wp_nonce_url( $adminify_duplicate_link, 'pxlbsadminify_post_duplicator_nonce' );

		$actions['adminify_duplicate'] = sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $adminify_duplicate_link ),
			/* translators: %s: Post title. */
			esc_attr( sprintf( __( 'Duplicate "%s"', 'adminify' ), get_the_title( $post ) ) ),
			esc_html__( 'Duplicate', 'adminify' )
		);
		return $actions;
	}

	/*
	 * Function creates post duplicate as a draft and redirects then to the edit post screen
	 */
	public function duplicate_post_as_draft() {
		global $wpdb;

		if ( ! ( isset( $_GET['post'] ) || isset( $_POST['post'] ) || ( isset( $_REQUEST['action'] ) && 'adminify_duplicate' == $_REQUEST['action'] ) ) ) {
			wp_die( 'No post to duplicate has been supplied!' );
		}

		/*
		 * Nonce verification
		 * Return if nonce is not valid
		 */
		if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), 'pxlbsadminify_post_duplicator_nonce' ) ) {
			return;
		}

		/*
		 * get the original post id
		 */
		$post_id = ( isset( $_GET['post'] ) ? absint( $_GET['post'] ) : absint( $_POST['post'] ) );
		/*
		 * and all the original post data then
		 */
		$post = get_post( $post_id );
		if ( isset( $_SERVER['HTTP_REFERER'] ) && str_contains( esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), 'action=adminify_duplicate' ) ) {
			$redirect_url = admin_url( 'edit.php?post_type=' . $post->post_type );
			wp_safe_redirect( $redirect_url );

			// exit;
		}

		if ( ! $this->user_can_clone( $post ) ) {
			return;
		}

		/*
		 * if post data exists, create the post duplicate
		 */
		if ( isset( $post ) && null != $post ) {

			/*
			 * new post data array
			 */
			$args = array(
				'post_title'     => $post->post_title,
				'post_type'      => $post->post_type,
				'post_content'   => $post->post_content,
				'post_excerpt'   => $post->post_excerpt,
				'post_author'    => get_current_user_id(),
				'comment_status' => $post->comment_status,
				'ping_status'    => $post->ping_status,
				'post_name'      => $post->post_name,
				'post_parent'    => $post->post_parent,
				'post_password'  => $post->post_password,
				'post_status'    => 'draft',
				'to_ping'        => $post->to_ping,
				'menu_order'     => $post->menu_order,
			);

			/*
			 * insert the post by wp_insert_post() function
			 */
			$new_post_id = wp_insert_post( $args );

			/*
			 * get all current post terms ad set them to the new post draft
			 */
			$taxonomies = get_object_taxonomies( $post->post_type ); // returns array of taxonomy names for post type, ex array("category", "post_tag");
			foreach ( $taxonomies as $taxonomy ) {
				$post_terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'slugs' ) );
				wp_set_object_terms( $new_post_id, $post_terms, $taxonomy, false );
			}

			/*
			 * Duplicate all post meta, copying raw serialized rows byte-for-byte via $wpdb->insert().
			 */
			$new_post_id = absint( $new_post_id );
			$post_metas  = $new_post_id ? get_post_meta( $post_id ) : array();
			if ( ! empty( $post_metas ) && is_array( $post_metas ) ) {
				foreach ( $post_metas as $meta_key => $meta_values ) {
					// Do not copy these values
					if ( in_array( $meta_key, array( '_wp_old_slug', '_elementor_css' ), true ) ) {
						continue;
					}

					// Delete already added meta data triggered by wp_insert_post hook
					if ( '_elementor_template_type' == $meta_key ) {
						delete_post_meta( $new_post_id, '_elementor_template_type' );
					}

					foreach ( (array) $meta_values as $meta_value ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- raw copy keeps serialized values intact; $wpdb->insert() is parameterized.
						$wpdb->insert(
							$wpdb->postmeta,
							array(
								'post_id'    => $new_post_id,
								'meta_key'   => $meta_key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a column in an INSERT, not a meta query.
								'meta_value' => $meta_value, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- a column in an INSERT, not a meta query.
							),
							array( '%d', '%s', '%s' )
						);
					}
				}
				wp_cache_delete( $new_post_id, 'post_meta' );
			}

			/*
			 * finally, redirect to the edit post screen for the new draft
			 */
			$redirect_url = admin_url( 'edit.php?post_type=' . $post->post_type );
			wp_safe_redirect( $redirect_url );

			exit;
		} else {
			wp_die( 'Post creation failed, could not find original post: ' . absint( $post_id ) );
		}
	}
}
