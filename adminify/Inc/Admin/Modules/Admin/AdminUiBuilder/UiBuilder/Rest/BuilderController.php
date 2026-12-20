<?php
/**
 * Base of the UI Builder REST controllers.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;
use WP_Error;
use WP_REST_Request;

/**
 * Who may use the builder: one check, shared by every adminify/v2/ui-builder route.
 */
abstract class BuilderController extends BaseController {

	/**
	 * {@inheritDoc}
	 * A filter can narrow it; on multisite the panel already requires a super admin.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return true|WP_Error
	 */
	public function permission_check( WP_REST_Request $request ) {
		$allowed = parent::permission_check( $request );
		if ( true !== $allowed ) {
			return $allowed;
		}

		/**
		 * Filter the capability UI Builder needs, on top of the panel's own.
		 *
		 * @since 5.0.0
		 *
		 * @param string $capability Capability. Default 'manage_options'.
		 */
		$capability = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/capability', 'manage_options' );

		return current_user_can( $capability )
			? true
			: new WP_Error( 'rest_forbidden', __( 'You cannot manage UI Builder themes.', 'adminify' ), array( 'status' => 403 ) );
	}
}
