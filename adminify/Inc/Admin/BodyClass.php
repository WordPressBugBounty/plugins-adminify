<?php
/**
 * Puts back the admin <body>'s classes when another plugin's output lost them.
 *
 * @package PXLBSAdminify\Inc\Admin
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Restores WordPress's admin body classes when output before the doctype (<!DOCTYPE>) made the browser drop them.
 * Every admin stylesheet keys on those classes, so without them the screen shows two menus.
 */
final class BodyClass {

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init(): void {
		// Before anything else in_admin_header prints (the admin theme's host is at 0).
		add_action( 'in_admin_header', array( self::class, 'restore' ), -100 );
	}

	/**
	 * Print the repair: only does anything on a page whose body lost its classes.
	 *
	 * @return void
	 */
	public static function restore(): void {
		// What admin-header.php put in the class attribute, after `wp-admin wp-core-ui no-js`.
		if ( empty( $GLOBALS['admin_body_classes'] ) || ! is_string( $GLOBALS['admin_body_classes'] ) ) {
			return;
		}

		$classes = 'wp-admin wp-core-ui js ' . $GLOBALS['admin_body_classes'];

		// Inline from the build: it has to run before the body paints.
		wp_print_inline_script_tag(
			Utils::asset_source( 'admin/js/body-class', '.js' ),
			array(
				'id'           => 'pxlbsadminify-body-class',
				'data-classes' => $classes,
			)
		);
	}
}
