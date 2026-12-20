<?php
/**
 * REST route that records how the setup wizard ended.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\SetupWizard\SetupWizard;
use WP_REST_Request;

/**
 * POST /adminify/v2/setup-wizard: record whether the wizard was completed or skipped.
 * Skipped keeps it under Adminify > Setup Wizard; completed removes it from the menu.
 */
class SetupWizardController extends BaseController {

	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/setup-wizard',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'finish' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'status' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'complete', 'skipped' ),
					),
				),
			)
		);
	}

	public function finish( WP_REST_Request $request ) {
		$status = 'complete' === $request->get_param( 'status' ) ? SetupWizard::FINISHED : SetupWizard::CANCELED;

		update_option( SetupWizard::OPTION, $status );

		return $this->respond( array( 'status' => $request->get_param( 'status' ) ) );
	}
}
