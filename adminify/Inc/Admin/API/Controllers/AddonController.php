<?php
/**
 * Add-ons REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\AddonCatalog;
use WP_Error;
use WP_REST_Request;

/**
 * GET /adminify/v2/addons, GET /adminify/v2/addons/versions, POST /adminify/v2/addons/install,
 * POST /adminify/v2/addons/deactivate
 */
class AddonController extends BaseController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/addons',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_addons' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/addons/versions',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_versions' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		// Installing needs more than the panel's own capability, so these two
		// carry their own checks rather than the inherited one.
		register_rest_route(
			$this->namespace(),
			'/addons/install',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'install_addons' ),
				'permission_callback' => array( $this, 'can_install' ),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/addons/deactivate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'deactivate_addon' ),
				'permission_callback' => array( $this, 'can_deactivate' ),
			)
		);
	}

	/**
	 * Installing may also activate, so both capabilities are required.
	 *
	 * @return true|WP_Error
	 */
	public function can_install() {
		if ( is_multisite() && ! is_super_admin() ) {
			return new WP_Error( 'rest_forbidden', __( 'Super admin required.', 'adminify' ), array( 'status' => 403 ) );
		}

		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to install plugins.', 'adminify' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * @return true|WP_Error
	 */
	public function can_deactivate() {
		if ( is_multisite() && ! is_super_admin() ) {
			return new WP_Error( 'rest_forbidden', __( 'Super admin required.', 'adminify' ), array( 'status' => 403 ) );
		}

		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to deactivate plugins.', 'adminify' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Install and activate the add-ons named in the request.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function install_addons( WP_REST_Request $request ) {
		$body   = (array) $request->get_json_params();
		$addons = isset( $body['addons'] ) ? (array) $body['addons'] : array();

		if ( ! $addons ) {
			return new WP_Error( 'no_addons', __( 'No add-ons were selected.', 'adminify' ), array( 'status' => 400 ) );
		}

		return $this->respond( array( 'results' => AddonCatalog::install( $addons ) ) );
	}

	/**
	 * Deactivate one add-on, leaving it installed.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function deactivate_addon( WP_REST_Request $request ) {
		$body = (array) $request->get_json_params();
		$slug = sanitize_key( isset( $body['addon'] ) ? (string) $body['addon'] : '' );

		if ( '' === $slug ) {
			return new WP_Error( 'no_addon', __( 'No add-on specified.', 'adminify' ), array( 'status' => 400 ) );
		}

		$deactivated = AddonCatalog::deactivate( $slug );

		if ( is_wp_error( $deactivated ) ) {
			return $deactivated;
		}

		return $this->respond( array( 'addon' => $slug ) );
	}

	/**
	 * The catalogue in the flat shape the panel reads. Local data only, so it
	 * answers at once; versions and updates come from get_versions().
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_addons() {
		$installed_versions = $this->installed_versions();
		$addons             = array();

		foreach ( AddonCatalog::with_status() as $slug => $addon ) {
			$addon  = (array) $addon;
			$status = isset( $addon['status'] ) ? $addon['status'] : 'not-installed';

			$description = '';
			if ( isset( $addon['short_description'] ) ) {
				$description = $addon['short_description'];
			} elseif ( isset( $addon['desc'] ) ) {
				$description = $addon['desc'];
			} elseif ( isset( $addon['description'] ) ) {
				$description = $addon['description'];
			}

			// Installed version, else the one a hosted add-on states in the file.
			$version = $installed_versions[ $slug ] ?? ( $addon['version'] ?? '' );

			$addons[] = array(
				'slug'        => $slug,
				'name'        => isset( $addon['name'] ) ? $addon['name'] : $slug,
				'description' => wp_strip_all_tags( (string) $description ),
				'icon'        => isset( $addon['icon'] ) ? $addon['icon'] : '',
				'version'     => '' !== (string) $version ? (string) $version : null,
				'update'      => null,
				'status'      => 'activated' === $status ? 'active' : ( 'installed' === $status ? 'inactive' : 'not-installed' ),
				'pro'         => ! empty( $addon['is_pro'] ),
			);
		}

		return $this->respond( $addons );
	}

	/**
	 * Slug => { version, update }: the version to show and the newer one available, if any.
	 * Fetched after the list; `refresh` re-asks wordpress.org ("Check for updates").
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_versions( WP_REST_Request $request ) {
		if ( $request->get_param( 'refresh' ) ) {
			AddonCatalog::flush();
		}

		$installed_versions = $this->installed_versions();
		$versions           = array();

		foreach ( AddonCatalog::latest_versions() as $slug => $latest ) {
			$current = isset( $installed_versions[ $slug ] ) ? (string) $installed_versions[ $slug ] : '';

			$versions[ $slug ] = array(
				'version' => '' !== $current ? $current : $latest,
				'update'  => ( '' !== $current && version_compare( $current, $latest, '<' ) ) ? $latest : null,
			);
		}

		// An object even when empty, so the client can index it by slug.
		return $this->respond( (object) $versions );
	}

	/**
	 * Plugin folder => installed version, so updates can be flagged.
	 *
	 * @return array<string, string>
	 */
	private function installed_versions(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$versions = array();
		foreach ( get_plugins() as $file => $data ) {
			$versions[ dirname( (string) $file ) ] = isset( $data['Version'] ) ? $data['Version'] : '';
		}

		return $versions;
	}
}
