<?php
/**
 * The white label settings, as the runtime reads them.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\WhiteLabel
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\WhiteLabel;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;
use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * The one reader for `panel_white_label`, so the licence gate applies in one place.
 */
final class Settings {

	/** The panel key. `panel_` routes it to the panel's own option. */
	const KEY = 'panel_white_label';

	/** Read once per request — the option is read once by SettingsStore too. */
	private static $settings = null;

	/**
	 * The stored settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function settings(): array {
		if ( null === self::$settings ) {
			$panel          = SettingsStore::instance()->panel();
			self::$settings = isset( $panel[ self::KEY ] ) && is_array( $panel[ self::KEY ] ) ? $panel[ self::KEY ] : array();
		}

		return self::$settings;
	}

	/**
	 * A field of the WordPress branding group.
	 *
	 * @param string $key     Field name, e.g. 'remove_howdy'.
	 * @param mixed  $default Returned when unset.
	 * @return mixed
	 */
	public static function wordpress( string $key, $default = null ) {
		$group = self::settings()['wordpress'] ?? array();

		return isset( $group[ $key ] ) ? $group[ $key ] : $default;
	}

	/**
	 * A field of the Elementor group.
	 * Agency plan only: other sites get the default whatever is stored.
	 *
	 * @param string $key     Field name, e.g. 'hide_logo'.
	 * @param mixed  $default Returned when not on the agency plan, or unset.
	 * @return mixed
	 */
	public static function elementor( string $key, $default = null ) {
		if ( ! self::is_agency() ) {
			return $default;
		}

		$group = self::settings()['elementor'] ?? array();

		return isset( $group[ $key ] ) ? $group[ $key ] : $default;
	}

	/**
	 * A field of the Adminify branding group.
	 * Agency plan only: other sites get the default whatever is stored.
	 *
	 * @param string $key     Field name, e.g. 'plugin_name'.
	 * @param mixed  $default Returned when unlicensed or unset.
	 * @return mixed
	 */
	public static function adminify( string $key, $default = null ) {
		if ( ! self::is_agency() ) {
			return $default;
		}

		$group = self::settings()['adminify'] ?? array();

		return isset( $group[ $key ] ) ? $group[ $key ] : $default;
	}

	/**
	 * The plugin's name in the admin menu: the white-label menu label, else
	 * "Adminify" or "Adminify Pro".
	 *
	 * @return string
	 */
	public static function menu_label(): string {
		$label = (string) self::adminify( 'menu_label', '' );

		return '' !== $label ? $label : Utils::get_pro_label();
	}

	/**
	 * The plugin's menu icon: the white-label icon, else Adminify's own.
	 *
	 * @return string
	 */
	public static function menu_icon(): string {
		$icon = (array) self::adminify( 'menu_icon', array() );

		return ! empty( $icon['url'] ) ? (string) $icon['url'] : self::adminify_icon();
	}

	/**
	 * Adminify's mark as add_menu_page() takes it: on WordPress 7.2+ a registered icon,
	 * drawn inline in the menu's colour; before, a base64 SVG that svg-painter recolours.
	 *
	 * @return string
	 */
	private static function adminify_icon(): string {
		$svg = Utils::image_svg( 'menu-icon.svg' );
		// currentColor takes the menu's colour; the padded viewBox matches core's glyphs at 24px.
		$name = Utils::admin_icon(
			'logo',
			'Adminify',
			str_replace( array( 'fill="white"', 'viewBox="0 0 16 16"' ), array( 'fill="currentColor"', 'viewBox="-2 -2 20 20"' ), $svg )
		);

		return '' !== $name ? $name : 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- core's own menu icon format.
	}

	/**
	 * Whether this site is on the agency plan.
	 *
	 * @return bool
	 */
	public static function is_agency(): bool {
		return Pro::is_active() && function_exists( 'jltwp_adminify' ) && jltwp_adminify()->is_plan( 'agency' );
	}
}
