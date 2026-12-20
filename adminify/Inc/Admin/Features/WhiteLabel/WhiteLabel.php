<?php
/**
 * White label: boots the parts that act on the settings.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\WhiteLabel
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\WhiteLabel;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Boots the white label surfaces; each hooks only what it was asked to change.
 * The admin footer (AdminFooterText) and plugin rebranding (Pro) read `Settings` themselves.
 */
final class WhiteLabel {

	private static $instance = null;

	/**
	 * Boot once per request.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {
		// Read only on admin_bar_init, so pages without the bar never load the panel option.
		add_action( 'admin_bar_init', array( $this, 'boot_admin_bar' ) );

		// Elementor registers on `plugins_loaded`, so this waits for `init`
		// rather than asking before it can answer.
		add_action( 'init', array( $this, 'boot_elementor' ), 20 );
	}

	/**
	 * Elementor's changes, when it is installed.
	 *
	 * @return void
	 */
	public function boot_elementor() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		new Elementor();
	}

	/**
	 * The admin bar's changes.
	 *
	 * @return void
	 */
	public function boot_admin_bar() {
		new AdminBar();
	}
}
