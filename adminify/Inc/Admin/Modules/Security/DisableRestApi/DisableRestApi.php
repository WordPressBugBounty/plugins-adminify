<?php
/**
 * Disable REST API module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\DisableRestApi
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\DisableRestApi;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable REST API.
 */
class DisableRestApi extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		add_filter( 'rest_authentication_errors', array( $this, 'require_login' ) );

		// URL traces: the <head> link, oEmbed discovery, the HTTP Link header
		// and the RSD entry.
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		remove_action( 'xmlrpc_rsd_apis', 'rest_output_rsd' );
	}

	/**
	 * Refuse REST requests from visitors who are not logged in.
	 *
	 * @param \WP_Error|null|true $result Error from an earlier check, if any.
	 * @return \WP_Error|null|true
	 */
	public function require_login( $result ) {
		if ( ! empty( $result ) || is_user_logged_in() ) {
			return $result;
		}

		return new \WP_Error(
			'rest_api_authentication_required',
			__( 'The REST API has been restricted to authenticated users.', 'adminify' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
}
