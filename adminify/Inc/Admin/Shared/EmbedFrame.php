<?php
/**
 * A front-end page shown inside a wp-admin iframe.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pages loaded with ?bknd=1 drop the admin bar, header and footer.
 * Registered from the boot() of each module that frames a page; WordPress skips duplicate callbacks.
 */
final class EmbedFrame {

	/**
	 * Add the front-end hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_filter( 'show_admin_bar', array( self::class, 'hide_admin_bar' ), PHP_INT_MAX );
		add_action( 'wp_head', array( self::class, 'remove_header_footer' ), PHP_INT_MAX );
	}

	/**
	 * Whether this request is a framed page.
	 *
	 * @return bool
	 */
	private static function requested(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		return isset( $_GET['bknd'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['bknd'] ) );
	}

	/**
	 * No admin bar inside the frame.
	 *
	 * @param bool $status Whether to show the admin bar.
	 * @return bool
	 */
	public static function hide_admin_bar( $status ) {
		return self::requested() ? false : $status;
	}

	/**
	 * Strip the theme's header and footer inside the frame.
	 *
	 * @return void
	 */
	public static function remove_header_footer() {
		if ( self::requested() ) {
			echo '<script>
				jQuery(document).ready(function($){
					$("header").remove();
					$("footer").remove();
				})
			</script>';
		}
	}
}
