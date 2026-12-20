<?php
/**
 * Custom icons REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Svg;
use WP_Error;
use WP_REST_Request;

/**
 * GET/POST /adminify/v2/icons/custom: list or upload the icon picker's custom icons.
 * Uploads are ordinary attachments in their own uploads folder.
 */
class IconController extends BaseController {

	/** Uploads subfolder new icons go to: uploads/adminify/icons (Uploads). */
	const FOLDER = 'adminify/icons';

	/**
	 * Where icons were uploaded before. Upgrades\UploadsMove moves them here in
	 * the background; until it has, they are listed with the rest.
	 */
	const LEGACY = 'adminify-custom-icons';

	/** Extensions an icon may have. */
	const MIMES = array(
		'svg'          => 'image/svg+xml',
		'png'          => 'image/png',
		'jpg|jpeg|jpe' => 'image/jpeg',
		'webp'         => 'image/webp',
		'gif'          => 'image/gif',
	);

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/icons/custom',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_icons' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_icons' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
			)
		);
	}

	/**
	 * Every icon in the folder, newest first.
	 *
	 * @return \WP_REST_Response
	 */
	public function list_icons() {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				// _wp_attached_file is relative to uploads/, e.g. "adminify/icons/logo.svg".
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin-only, bounded.
					'relation' => 'OR',
					array(
						'key'     => '_wp_attached_file',
						'value'   => self::FOLDER . '/',
						'compare' => 'LIKE',
					),
					array(
						'key'     => '_wp_attached_file',
						'value'   => self::LEGACY . '/',
						'compare' => 'LIKE',
					),
				),
			)
		);

		return $this->respond( array_values( array_filter( array_map( array( $this, 'present' ), $ids ) ) ) );
	}

	/**
	 * Upload each file in `files[]` into the icons folder.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function upload_icons( WP_REST_Request $request ) {
		$files = $request->get_file_params();
		$files = isset( $files['files'] ) ? $files['files'] : array();

		if ( empty( $files['name'] ) ) {
			return new WP_Error( 'adminify_no_file', __( 'No file was uploaded.', 'adminify' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		add_filter( 'upload_dir', array( $this, 'upload_dir' ) );
		add_filter( 'upload_mimes', array( $this, 'upload_mimes' ) );
		add_filter( 'wp_handle_upload_prefilter', array( $this, 'sanitize_svg' ) );

		$uploaded = array();
		$errors   = array();

		foreach ( (array) $files['name'] as $i => $name ) {
			// media_handle_upload() reads $_FILES by key, one file at a time.
			$_FILES['adminify_icon'] = array(
				'name'     => $name,
				'type'     => $files['type'][ $i ],
				'tmp_name' => $files['tmp_name'][ $i ],
				'error'    => $files['error'][ $i ],
				'size'     => $files['size'][ $i ],
			);

			$id = media_handle_upload(
				'adminify_icon',
				0,
				array(),
				array(
					'test_form' => false,
					'mimes'     => self::MIMES,
				)
			);

			if ( is_wp_error( $id ) ) {
				$errors[] = sprintf( '%s: %s', sanitize_file_name( $name ), $id->get_error_message() );
				continue;
			}

			$icon = $this->present( $id );
			if ( $icon ) {
				$uploaded[] = $icon;
			}
		}

		unset( $_FILES['adminify_icon'] );
		remove_filter( 'upload_dir', array( $this, 'upload_dir' ) );
		remove_filter( 'upload_mimes', array( $this, 'upload_mimes' ) );
		remove_filter( 'wp_handle_upload_prefilter', array( $this, 'sanitize_svg' ) );

		if ( ! $uploaded && $errors ) {
			return new WP_Error( 'adminify_upload_failed', implode( ' ', $errors ), array( 'status' => 400 ) );
		}

		return $this->respond( $uploaded );
	}

	/**
	 * One icon as the picker reads it.
	 *
	 * @param int $id Attachment ID.
	 * @return array{id:int,url:string,title:string}|null
	 */
	private function present( $id ) {
		$url = wp_get_attachment_url( $id );
		if ( ! $url ) {
			return null;
		}

		return array(
			'id'    => (int) $id,
			'url'   => $url,
			'title' => get_the_title( $id ),
		);
	}

	/**
	 * Point this request's uploads at the icons folder.
	 *
	 * @param array $dir wp_upload_dir() data.
	 * @return array
	 */
	public function upload_dir( $dir ) {
		$dir['subdir'] = '/' . self::FOLDER;
		$dir['path']   = $dir['basedir'] . $dir['subdir'];
		$dir['url']    = $dir['baseurl'] . $dir['subdir'];

		return $dir;
	}

	/**
	 * Allow exactly the icon types, SVG included, for this request only.
	 *
	 * @return array
	 */
	public function upload_mimes() {
		return self::MIMES;
	}

	/**
	 * Strip scripts and other active content from an uploaded SVG before it
	 * is saved — an SVG is markup, and it will be served from this site.
	 *
	 * @param array $file One $_FILES entry.
	 * @return array
	 */
	public function sanitize_svg( $file ) {
		$type = wp_check_filetype( $file['name'], self::MIMES );
		if ( 'svg' !== $type['ext'] ) {
			return $file;
		}

		return Svg::clean_upload( $file );
	}
}
