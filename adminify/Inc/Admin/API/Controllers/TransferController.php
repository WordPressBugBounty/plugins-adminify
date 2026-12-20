<?php
/**
 * Import / Export REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\Transfer\Bundle;
use WP_Error;
use WP_REST_Request;

/**
 * Export, preview and import routes for settings files under /adminify/v2/transfer.
 * The file travels as text both ways; import accepts a .adminify file or a v4 .json export.
 */
class TransferController extends BaseController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/transfer/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		foreach ( array( 'preview', 'import' ) as $action ) {
			register_rest_route(
				$this->namespace(),
				'/transfer/' . $action,
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, $action ),
					'permission_callback' => array( $this, 'permission_check' ),
				)
			);
		}
	}

	/**
	 * The configuration as a .adminify file.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function export( WP_REST_Request $request ) {
		$scopes = array_filter( array_map( 'sanitize_key', explode( ',', (string) $request->get_param( 'scopes' ) ) ) );
		$bundle = Bundle::build( $scopes ? $scopes : Bundle::SCOPES );

		return $this->respond(
			array(
				'filename' => Bundle::filename(),
				'content'  => Bundle::encode( $bundle ),
				'scopes'   => $bundle['scopes'],
			)
		);
	}

	/**
	 * What importing the file would change.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function preview( WP_REST_Request $request ) {
		$bundle = $this->bundle( $request );

		return is_wp_error( $bundle ) ? $bundle : $this->respond( Bundle::preview( $bundle ) );
	}

	/**
	 * Apply the file.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function import( WP_REST_Request $request ) {
		$bundle = $this->bundle( $request );
		if ( is_wp_error( $bundle ) ) {
			return $bundle;
		}

		$keep = array_map( 'sanitize_text_field', array_filter( (array) $request->get_param( 'keep' ), 'is_string' ) );

		return $this->respond( Bundle::apply( $bundle, $keep ) );
	}

	/**
	 * The uploaded file, decoded.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return array|WP_Error
	 */
	private function bundle( WP_REST_Request $request ) {
		$content = $request->get_param( 'content' );

		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			return new WP_Error( 'adminify_no_file', __( 'No file content was sent.', 'adminify' ), array( 'status' => 400 ) );
		}

		return Bundle::decode( $content );
	}
}
