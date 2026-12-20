<?php
/**
 * The Sidebar Generator add-on, as AddonAbsorber retires it.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sidebar Generator add-on → the Sidebar Generator module (Pro), keeping each sidebar's id.
 */
class SidebarGenerator {

	/** Plugin file, relative to the plugins folder. */
	const FILE = 'adminify-sidebar-generator/adminify-sidebar-generator.php';

	/** The module that replaces it. */
	const MODULE_ID = 'developer/sidebar-generator';

	/** Its setting that takes the add-on's data. */
	const SETTING = 'sidebars';

	/** Where the add-on stored its sidebars, newest key first. */
	const OPTIONS = array( 'pxlbsadminify_sidebar_settings', '_wp_adminify_sidebar_settings' );

	/** Shown in the notice. */
	public static function name(): string {
		return __( 'Sidebar Generator', 'adminify' );
	}

	/** Where its work is done now. */
	public static function new_home(): string {
		return __( 'Modules › Sidebar Generator', 'adminify' );
	}

	/**
	 * The add-on's sidebars as the module's. Empty when it never saved any.
	 *
	 * @return array<int, array{id: string, name: string, description: string}>
	 */
	public static function convert(): array {
		$rows = array();
		foreach ( self::OPTIONS as $key ) {
			$option = get_option( $key, array() );
			if ( is_array( $option ) && ! empty( $option['sidebars'] ) && is_array( $option['sidebars'] ) ) {
				$rows = array_values( $option['sidebars'] );
				break;
			}
		}

		$out = array();
		foreach ( $rows as $row ) {
			$title = is_array( $row ) ? trim( (string) ( $row['sidebar_title'] ?? '' ) ) : '';
			if ( '' === $title ) {
				continue;
			}

			$out[] = array(
				// The add-on's own formula, unchanged: its widgets are filed under it.
				'id'          => 'generated_sidebar-adminify-' . str_replace( ' ', '_', strtolower( $title ) ),
				'name'        => sanitize_text_field( $title ),
				'description' => sanitize_text_field( (string) ( $row['sidebar_desc'] ?? '' ) ),
			);
		}

		return $out;
	}
}
