<?php
/**
 * Show Comments ID Column module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\ShowCommentsIdColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\ShowCommentsIdColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Adds "ID" and "Parent ID" columns to the Comments list, after the "In response to" column.
 */
class ShowCommentsIdColumn extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		add_filter( 'manage_edit-comments_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_comments_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	/**
	 * Insert the two columns after the first three.
	 *
	 * @param array $columns Comments table columns.
	 * @return array
	 */
	public function add_columns( $columns ) {
		$ids = array(
			'adminify_comment_id' => __( 'ID', 'adminify' ),
			'adminify_parent_id'  => __( 'Parent ID', 'adminify' ),
		);

		$columns = (array) $columns;

		return array_slice( $columns, 0, 3, true ) + $ids + array_slice( $columns, 3, null, true );
	}

	/**
	 * A row's ID, or the ID of the comment it replies to (0 for none).
	 *
	 * @param string $column     Column id.
	 * @param int    $comment_id Row's comment.
	 * @return void
	 */
	public function column_content( $column, $comment_id ) {
		if ( 'adminify_comment_id' === $column ) {
			echo (int) $comment_id;
		} elseif ( 'adminify_parent_id' === $column ) {
			$comment = get_comment( $comment_id );
			echo $comment ? (int) $comment->comment_parent : 0;
		}
	}
}
