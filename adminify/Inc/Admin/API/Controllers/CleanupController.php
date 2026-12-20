<?php
/**
 * Cleanup REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\Cleanup;
use WP_REST_Request;

/**
 * `adminify/v2/cleanup/<cache|inactive|all>`: Settings › General › Advanced.
 */
class CleanupController extends BaseController {

	/** Action => Cleanup method. */
	const ACTIONS = array(
		'cache'    => 'clear_cache',
		'inactive' => 'clear_inactive',
		'all'      => 'clear_all',
	);

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/cleanup/(?P<action>cache|inactive|all)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'run' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);
	}

	/**
	 * Run one cleanup.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function run( WP_REST_Request $request ) {
		$method = self::ACTIONS[ (string) $request['action'] ];

		return $this->respond( array( 'removed' => Cleanup::$method() ) );
	}
}
