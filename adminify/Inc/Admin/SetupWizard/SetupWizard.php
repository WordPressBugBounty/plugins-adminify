<?php
/**
 * Opens the setup wizard after activation.
 *
 * @package PXLBSAdminify\Inc\Admin\SetupWizard
 * @since 1.0.9
 */

namespace PXLBSAdminify\Inc\Admin\SetupWizard;

// no direct access allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The setup wizard's lifecycle: opens it once after activation and records how it ended.
 */
class SetupWizard {

	/** Where the state is kept. */
	const OPTION = 'pxlbsadminify_setup_wizard_ran';

	/** States, as stored. */
	const NOT_STARTED = '0';
	const FINISHED    = '1';
	const STARTED     = '2';
	const CANCELED    = '3';

	public function __construct() {
		Page::instance();
		add_action( 'admin_init', array( $this, 'redirects' ) );
	}

	public function redirects() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( ! current_user_can( 'administrator' ) || is_network_admin() || isset( $_GET['activate-multi'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$state = get_option( self::OPTION, self::NOT_STARTED );

		// Started, then left for the dashboard or the settings panel without
		// finishing: treat it as skipped, so it does not open again.
		if ( self::STARTED === $state && ! Page::is_current() && $this->is_landing_screen() ) {
			update_option( self::OPTION, self::CANCELED );
			return;
		}

		// Never opened: open it once.
		if ( ! in_array( $state, array( self::FINISHED, self::STARTED, self::CANCELED ), true ) && ! wp_doing_ajax() ) {
			update_option( self::OPTION, self::STARTED );
			wp_safe_redirect( admin_url( 'index.php?page=' . \PXLBSAdminify\Inc\Admin\MenuManager::WIZARD_SLUG ) );
			exit;
		}
	}

	/**
	 * The Dashboard or the settings panel.
	 *
	 * @return bool
	 */
	private function is_landing_screen(): bool {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		return ( 'index.php' === $pagenow && '' === $page )
			|| ( 'admin.php' === $pagenow && \PXLBSAdminify\Inc\Admin\MenuManager::SLUG === $page );
	}
}
