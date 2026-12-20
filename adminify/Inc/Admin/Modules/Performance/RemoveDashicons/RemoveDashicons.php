<?php
/**
 * Remove Dashicons module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveDashicons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\RemoveDashicons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Remove Dashicons.
 */
class RemoveDashicons extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		add_action( 'wp_print_styles', array( $this, 'remove_dashicons' ), 100 );
	}

	/**
	 * Drop Dashicons for logged-out visitors, except on the login and password-protected screens.
	 *
	 * @return void
	 */
	public function remove_dashicons() {
		global $pagenow;

		if ( is_user_logged_in() ) {
			return;
		}

		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		if ( 'wp-login.php' === $pagenow || false !== strpos( $uri, 'wp-login.php' ) || false !== strpos( $uri, 'protected-page=view' ) ) {
			return;
		}

		wp_dequeue_style( 'dashicons' );
		wp_deregister_style( 'dashicons' );
	}
}
