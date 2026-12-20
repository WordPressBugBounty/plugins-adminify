<?php
/**
 * Keeps stray PHP output out of the panel's REST responses.
 *
 * @package PXLBSAdminify\Inc\Admin\API
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;

/**
 * Buffers adminify/v2 requests so stray notices from any plugin cannot corrupt the JSON body.
 * Captured output is logged under WP_DEBUG_LOG and dropped; other REST namespaces are untouched.
 */
class ResponseGuard {

	/** Whether boot() has already run. */
	private static $booted = false;

	/** Nesting level of the buffer boot() opened, so only ours is closed. */
	private static $depth = 0;

	/**
	 * Start buffering when this request is headed for adminify/v2.
	 * Called as the plugin loads: notices on `plugins_loaded`/`init` predate `rest_pre_dispatch`.
	 */
	public static function boot(): void {
		if ( self::$booted || ! self::is_panel_request() ) {
			return;
		}

		self::$booted = true;

		// Core already turns display_errors off for JSON requests; this buffer is the
		// backstop for output echoed some other way.
		ob_start();
		self::$depth = ob_get_level();

		add_filter( 'rest_pre_serve_request', array( self::class, 'discard_stray_output' ), PHP_INT_MAX );
	}

	/**
	 * Drop whatever was echoed before the REST server wrote the body.
	 * Runs on `rest_pre_serve_request`; the filtered value passes through untouched.
	 *
	 * @param bool $served Whether the request has already been served.
	 * @return bool $served, unchanged.
	 */
	public static function discard_stray_output( $served ) {
		$stray = '';

		while ( self::$depth > 0 && ob_get_level() >= self::$depth ) {
			$stray = (string) ob_get_clean() . $stray;
		}

		self::$depth = 0;

		if ( '' !== trim( $stray ) && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[adminify] discarded output before REST body: ' . trim( $stray ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug logging, only with WP_DEBUG_LOG on.
		}

		return $served;
	}

	/**
	 * Whether the current request targets the panel's REST namespace.
	 * Runs before WordPress parses the request, so it checks the raw path and the `rest_route` arg.
	 */
	private static function is_panel_request(): bool {
		$namespace = '/' . BaseController::REST_NAMESPACE . '/';

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only routing check, no state change.
		if ( isset( $_GET['rest_route'] ) && is_string( $_GET['rest_route'] ) ) {
			return 0 === strpos( sanitize_text_field( wp_unslash( $_GET['rest_route'] ) ), $namespace );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
			return false;
		}

		return false !== strpos( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), $namespace );
	}
}
