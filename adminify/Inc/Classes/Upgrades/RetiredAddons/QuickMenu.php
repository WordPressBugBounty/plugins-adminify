<?php
/**
 * The Quick Menu add-on, as AddonAbsorber retires it.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Aliased: this file declares a QuickMenu of its own, the add-on half.
use PXLBSAdminify\Inc\Admin\Modules\Productivity\QuickMenu\QuickMenu as QuickMenuModule;

/**
 * Quick Menu add-on → the Quick Menu module.
 * Font Awesome icons become no icon, as Adminify 5 does not load Font Awesome.
 */
class QuickMenu {

	/** Plugin file, relative to the plugins folder. */
	const FILE = 'adminify-quick-circle-menu/adminify-quick-circle-menu.php';

	/** The module that replaces it. */
	const MODULE_ID = 'productivity/quick-menu';

	/** Its setting that takes the add-on's data. */
	const SETTING = 'items';

	/** Where the add-on stored its items, newest key first. */
	const OPTIONS = array( 'pxlbsadminify_quick_circle_menu', '_wpadminify_quick_circle_menu' );

	/** Shown in the notice. */
	public static function name(): string {
		return __( 'Quick Menu', 'adminify' );
	}

	/** Where its work is done now. */
	public static function new_home(): string {
		return __( 'Modules › Quick Menu', 'adminify' );
	}

	/**
	 * The add-on's items as the module's. Empty when it never saved any.
	 *
	 * @return array<int, array>
	 */
	public static function convert(): array {
		$rows = array();
		foreach ( self::OPTIONS as $key ) {
			$option = get_option( $key, array() );
			if ( is_array( $option ) && ! empty( $option['quick_menus'] ) && is_array( $option['quick_menus'] ) ) {
				$rows = array_values( $option['quick_menus'] );
				break;
			}
		}

		$out = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$link = isset( $row['menu_link'] ) && is_array( $row['menu_link'] ) ? $row['menu_link'] : array();
			$icon = trim( (string) ( $row['menu_icon'] ?? '' ) );

			$out[] = QuickMenuModule::clean_item(
				array(
					'title'  => (string) ( $row['menu_title'] ?? '' ),
					'url'    => (string) ( $link['url'] ?? '' ),
					'target' => (string) ( $link['target'] ?? '' ),
					'icon'   => 0 === strpos( $icon, 'dashicons' ) ? $icon : '',
				)
			);
		}

		return $out;
	}
}
