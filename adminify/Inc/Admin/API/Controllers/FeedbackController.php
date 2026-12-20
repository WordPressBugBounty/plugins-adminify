<?php
/**
 * Module feedback REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\Privacy;
use WP_Error;
use WP_REST_Request;

/**
 * `adminify/v2/feedback/module`: why a module was switched off, sent only with Feedback Popups on.
 */
class FeedbackController extends BaseController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/feedback/module',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'send' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'module' => array(
						'type'     => 'string',
						'required' => true,
						'pattern'  => '^[a-z0-9_-]+/[a-z0-9-]+$',
					),
					'reason' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => Privacy::REASONS,
					),
					'note'   => array(
						'type'      => 'string',
						'default'   => '',
						'maxLength' => 500,
					),
				),
			)
		);
	}

	/**
	 * Send one answer.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function send( WP_REST_Request $request ) {
		$sent = Privacy::instance()->send_module_feedback(
			(string) $request['module'],
			(string) $request['reason'],
			sanitize_textarea_field( (string) $request['note'] )
		);

		if ( ! $sent ) {
			return new WP_Error( 'rest_forbidden', __( 'Feedback Popups is off.', 'adminify' ), array( 'status' => 403 ) );
		}

		return $this->respond( array( 'sent' => true ) );
	}
}
