<?php
/**
 * Post Types Order — assets.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * The drag-and-drop script and styles, and the screens they load on.
 * Composed into PostTypesOrder, which registers the hooks and holds `$options`.
 */
trait Assets {
	public function pto_load_scripts() {
		global $pagenow;

		if ( $this->conditional_script_load() || ( 'upload.php' === $pagenow && ( isset( $this->options['pto_media'] ) && $this->options['pto_media'] ) ) ) {
			wp_enqueue_script( 'jquery' );
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_script( 'pxlbsadminify-post-type-order', self::asset( '.js' ), array( 'jquery', 'jquery-ui-sortable' ), PXLBSADMINIFY_VER, true );
			wp_localize_script(
				'pxlbsadminify-post-type-order',
				'PXLBSADMINIFY_PTO',
				array(
					'nonce' => wp_create_nonce( 'pxlbsadminify-pto-security-nonce' ),
				)
			);
		}
	}

	public function pto_css() {
		global $pagenow;
		if ( $this->conditional_script_load() || ( 'upload.php' === $pagenow && ( ! empty( $this->options['pto_media'] ) ) ) ) {
			wp_enqueue_style( 'pxlbsadminify-post-type-order', self::asset( '.css' ), array(), PXLBSADMINIFY_VER );
		}
	}

	/**
	 * The built drag-and-drop script or stylesheet; Pro's term screens use it too.
	 *
	 * @param string $ext '.js' or '.css'.
	 * @return string
	 */
	public static function asset( $ext ) {
		return PXLBSADMINIFY_ASSETS . 'admin/modules/post-types-order/post-types-order' . Utils::assets_ext( $ext );
	}

	public function conditional_script_load() {
		global $pagenow;

		$active = false;

		// Multisite > Sites
		if (
			function_exists( 'is_multisite' )
			&& is_multisite()
			&& 'sites.php' == $pagenow
		) {
			return true;
		}

		$objects = $this->pto_get_options();

		if ( empty( $objects ) ) {
			return false;
		}

		// exclude (sorting, addnew page, edit page)
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( isset( $_GET['orderby'] ) || ( ! empty( $_SERVER['REQUEST_URI'] ) && strstr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 'action=edit' ) || strstr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 'wp-admin/post-new.php' ) ) ) {
			return false;
		}

		if ( ! empty( $objects ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
			if ( isset( $_GET['post_type'] ) && ! isset( $_GET['taxonomy'] ) && in_array( sanitize_text_field( wp_unslash( $_GET['post_type'] ) ), $objects ) ) { // if page or custom post types
				$active = true;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
			if ( ! isset( $_GET['post_type'] ) && ( ! empty( $_SERVER['REQUEST_URI'] && strstr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), 'wp-admin/edit.php' ) ) && in_array( 'post', $objects ) ) ) {
				// if post
				$active = true;
			}
		}

		return $active;
	}
}
