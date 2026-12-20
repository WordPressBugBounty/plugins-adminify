<?php
/**
 * Settings REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;
use WP_REST_Request;

/**
 * GET/POST /adminify/v2/settings
 */
class SettingsController extends BaseController {

	/**
	 * Storage decisions belong to SettingsStore — this controller only
	 * validates, delegates and shapes the response.
	 *
	 * @var SettingsStore
	 */
	private $settings;

	public function __construct( SettingsStore $settings ) {
		parent::__construct();
		$this->settings = $settings;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
			)
		);
	}

	/**
	 * One flat object for the panel — SettingsStore reassembles it from the
	 * shared, panel and menu-editor options.
	 */
	public function get_settings() {
		return $this->respond( $this->settings->all_settings() );
	}

	/**
	 * Shallow-merge the posted keys into storage; SettingsStore picks each key's option.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_settings( WP_REST_Request $request ) {
		$patch = $this->validator->validate_settings_patch( $request->get_json_params() );

		if ( is_wp_error( $patch ) ) {
			return $patch;
		}

		return $this->respond( $this->settings->save_settings( $patch ) );
	}
}
