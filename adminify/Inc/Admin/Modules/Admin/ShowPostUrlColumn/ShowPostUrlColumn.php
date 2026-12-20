<?php
/**
 * Show Post Url Column module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\ShowPostUrlColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\ShowPostUrlColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * A "URL Path" column (permalink without the domain) on chosen post type lists; drafts are greyed.
 * Posts and pages are free; other post types are Pro.
 */
class ShowPostUrlColumn extends BaseModule {

	/** The column's id. */
	const COLUMN = 'adminify-posts-column-slug';

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'post_types' => array( 'post', 'page' ),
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
	 * Columns are hooked on admin_init, after post types register on `init`.
	 */
	public function boot(): void {
		add_action( 'admin_init', array( $this, 'add_columns' ) );
	}

	/**
	 * Hook the column into each chosen post type's list.
	 *
	 * @return void
	 */
	public function add_columns() {
		foreach ( $this->chosen_post_types( 'post_types', true ) as $post_type ) {
			add_filter( "manage_{$post_type}_posts_columns", array( $this, 'column_head' ) );
			add_action( "manage_{$post_type}_posts_custom_column", array( $this, 'column_content' ), 10, 2 );
		}
	}

	/**
	 * Add the column.
	 *
	 * @param array $columns List table columns.
	 * @return array
	 */
	public function column_head( $columns ) {
		$columns[ self::COLUMN ] = __( 'URL Path', 'adminify' );

		return $columns;
	}

	/**
	 * The cell: the path, greyed for a post not yet published.
	 *
	 * @param string $column_name Column id.
	 * @param int    $post_id     Row's post.
	 * @return void
	 */
	public function column_content( $column_name, $post_id ) {
		if ( self::COLUMN !== $column_name ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$home = get_home_url();

		if ( in_array( $post->post_status, array( 'draft', 'pending', 'future' ), true ) ) {
			// The path it will get: the sample permalink with its slug placeholder filled in.
			list($permalink, $slug) = get_sample_permalink( $post_id );
			$path                   = str_replace( array( '%pagename%', '%postname%' ), $slug, str_replace( $home, '', $permalink ) );

			printf( '<span style="color: #9c9c9c;">%s</span>', esc_html( urldecode( $path ) ) );
			return;
		}

		echo esc_html( urldecode( str_replace( $home, '', (string) get_permalink( $post_id ) ) ) );
	}
}
