<?php
/**
 * Auth middleware for REST routes.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Middleware
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Middleware;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;
use WP_REST_Request;

/**
 * Permission callback for every adminify/v2 route.
 * On multisite it requires a super admin, since panel routes write site-wide options.
 */
class AuthMiddleware {

	/**
	 * Permission check usable as a REST permission_callback.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return true|WP_Error
	 */
	public function check( WP_REST_Request $request ) {
		if ( is_multisite() && ! is_super_admin() ) {
			return $this->forbidden();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->forbidden();
		}

		return true;
	}

	/** The one refusal this middleware issues. */
	private function forbidden(): WP_Error {
		return new WP_Error(
			'rest_forbidden',
			__( 'Not allowed.', 'adminify' ),
			array( 'status' => 403 )
		);
	}
}
