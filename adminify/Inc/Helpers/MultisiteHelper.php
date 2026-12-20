<?php
/**
 * Multisite helpers: network activation and network-wide options.
 *
 * @package PXLBSAdminify\Inc\Helpers
 * @since 1.0.0
 */

namespace PXLBSAdminify\Inc\Helpers;

// no direct access allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Multisite helpers.
 *
 * @author Pixar Labs <support@pixarlabs.com>
 */
class MultisiteHelper {

	public function is_network_active() {
		if ( ! function_exists( 'is_plugin_active_for_network' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . '/wp-admin/includes/plugin.php';
		}

		return ( is_plugin_active_for_network( PXLBSADMINIFY_BASE ) ? true : false );
	}

	/**
	 * Check Multisite Supports
	 *
	 * @return void
	 */
	public function is_multisite_supported() {
		return ( $this->is_network_active() && apply_filters( 'pxlbsadminify_ms_support', false ) ? true : false );
	}

}
