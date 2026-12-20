<?php
/**
 * Admin Columns — the Featured Image column, editable in the list.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;
use WP_Error;
use WP_REST_Request;

/**
 * Featured image column: add, change or remove the image right from the list.
 * Saves at once over REST; whoever may edit the post may change its image.
 */
final class Thumbnails {

	/** Script and style handle. */
	const HANDLE = 'pxlbsadminify-ac-thumbnails';

	/**
	 * `adminify/v2/admin-columns/thumbnail`: set or remove a post's image.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			'adminify/v2',
			'/admin-columns/thumbnail',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'save' ),
				'permission_callback' => static fn ( WP_REST_Request $request ) => current_user_can( 'edit_post', (int) $request['post'] ),
				'args'                => array(
					'post'       => array(
						'type'     => 'integer',
						'required' => true,
					),
					'attachment' => array(
						'type'    => 'integer',
						'minimum' => 0,
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Set the image (an attachment id) or remove it (0); answer the new cell.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public static function save( WP_REST_Request $request ) {
		$post       = get_post( (int) $request['post'] );
		$attachment = (int) $request['attachment'];
		if ( ! $post ) {
			return new WP_Error( 'pxlbsadminify_ac_thumbnail_post', __( 'No such post.', 'adminify' ), array( 'status' => 404 ) );
		}
		if ( $attachment && ! wp_attachment_is_image( $attachment ) ) {
			return new WP_Error( 'pxlbsadminify_ac_thumbnail_image', __( 'That is not an image.', 'adminify' ), array( 'status' => 400 ) );
		}

		if ( $attachment ) {
			set_post_thumbnail( $post, $attachment );
		} else {
			delete_post_thumbnail( $post );
		}

		return rest_ensure_response( array( 'html' => self::cell( $post ) ) );
	}

	/**
	 * The cell: the image with Change / Remove, or the empty box.
	 *
	 * @param \WP_Post $post The row's post.
	 * @return string Escaped markup.
	 */
	public static function cell( \WP_Post $post ): string {
		$image    = get_the_post_thumbnail( $post, array( 96, 96 ), array( 'class' => 'pxlbs-ac-thumb__img' ) );
		$editable = current_user_can( 'edit_post', $post->ID );

		if ( '' === $image ) {
			if ( ! $editable ) {
				return '<span class="pxlbs-ac-thumb is-empty" aria-hidden="true"></span>';
			}
			return sprintf(
				'<div class="pxlbs-ac-thumb is-empty" data-post="%1$d"><button type="button" class="pxlbs-ac-thumb__add" data-act="add" aria-label="%2$s"><span class="dashicons dashicons-format-image" aria-hidden="true"></span><span class="pxlbs-ac-thumb__label">%3$s</span></button></div>',
				$post->ID,
				esc_attr__( 'Add a featured image', 'adminify' ),
				esc_html__( 'Add Image', 'adminify' )
			);
		}

		$actions = $editable
			? sprintf(
				'<span class="pxlbs-ac-thumb__actions"><button type="button" data-act="edit" aria-label="%1$s" title="%1$s"><span class="dashicons dashicons-edit" aria-hidden="true"></span></button><button type="button" data-act="remove" aria-label="%2$s" title="%2$s"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></span>',
				esc_attr__( 'Change the featured image', 'adminify' ),
				esc_attr__( 'Remove the featured image', 'adminify' )
			)
			: '';

		return sprintf( '<div class="pxlbs-ac-thumb" data-post="%1$d">%2$s%3$s</div>', $post->ID, $image, $actions );
	}

	/**
	 * The media library and the script that drives the cells, on a list that
	 * shows the column.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		// Built from dev/admin/modules/admin-columns/thumbnails/ (vite.config.js).
		$base = PXLBSADMINIFY_ASSETS . 'admin/modules/admin-columns/thumbnails/thumbnails';

		wp_enqueue_media();
		wp_enqueue_script( self::HANDLE, $base . Utils::assets_ext( '.js' ), array( 'jquery', 'media-views', 'wp-api-fetch' ), PXLBSADMINIFY_VER, true );
		wp_localize_script(
			self::HANDLE,
			'PXLBSAdminifyAdminColumnsThumbnails',
			array(
				'title'  => __( 'Featured image', 'adminify' ),
				'button' => __( 'Set featured image', 'adminify' ),
				'failed' => __( 'The image could not be saved.', 'adminify' ),
			)
		);

		wp_enqueue_style( self::HANDLE, $base . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
	}
}
