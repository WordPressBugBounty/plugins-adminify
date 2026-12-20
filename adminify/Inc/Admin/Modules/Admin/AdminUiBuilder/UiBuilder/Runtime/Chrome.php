<?php
/**
 * WordPress's own chrome, per theme.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The two `chrome` toggles (help tab, screen options); one left on adds no hook.
 */
final class Chrome {

	/**
	 * @param array<string, mixed> $compiled The compiled theme.
	 */
	public function __construct( array $compiled ) {
		$chrome = (array) $compiled['chrome'];

		if ( empty( $chrome['screen_options'] ) ) {
			add_filter( 'screen_options_show_screen', '__return_false' );
		}

		if ( empty( $chrome['help_tab'] ) ) {
			// admin_head: after core adds its help tabs on load-{page}, before
			// the header prints them.
			add_action( 'admin_head', array( $this, 'remove_help_tabs' ) );
		}
	}

	/**
	 * @return void
	 */
	public function remove_help_tabs(): void {
		$screen = get_current_screen();
		if ( $screen ) {
			$screen->remove_help_tabs();
		}
	}
}
