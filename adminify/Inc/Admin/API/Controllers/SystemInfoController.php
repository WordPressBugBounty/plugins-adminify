<?php
/**
 * System info REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\SystemInfo;

/**
 * `adminify/v2/system-info`: Settings › System Info, the setup support asks for.
 */
class SystemInfoController extends BaseController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/system-info',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'report' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);
	}

	/**
	 * The four cards.
	 *
	 * @return \WP_REST_Response
	 */
	public function report() {
		return $this->respond( array( 'sections' => ( new SystemInfo() )->report() ) );
	}
}
