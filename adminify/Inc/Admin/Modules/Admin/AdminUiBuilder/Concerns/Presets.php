<?php
/**
 * Which layout and colours apply.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Shared\Pro;

/**
 * The saved layout and preset, checked against what this site may use, as --pxlbsadminify-* CSS variables.
 * Pro adds the rest by filter, so a Pro value on an unlicensed site falls back to the free default.
 */
trait Presets {

	/**
	 * What this trait needs from the class that composes it.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function settings(): array;

	/**
	 * Every preset this site may use, name => CSS variables.
	 *
	 * @return array<string, array<string, string>>
	 */
	public function presets(): array {
		return (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_presets', AdminUiBuilder::FREE_PRESETS );
	}

	/** @var string|null The signed-in user's layout; decided once per request. */
	private $user_layout = null;

	/**
	 * The signed-in user's layout, or AdminUiBuilder::LAYOUT_NONE when their role
	 * gets no Admin UI Builder.
	 *
	 * @return string
	 */
	public function layout(): string {
		if ( null !== $this->user_layout ) {
			return $this->user_layout;
		}

		$layouts = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_layouts', AdminUiBuilder::FREE_LAYOUTS );
		$layout  = (string) $this->settings()['layout'];
		$layout  = in_array( $layout, $layouts, true ) ? $layout : 'classic';

		$user   = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_user_layout', $layout, wp_get_current_user() );
		$usable = in_array( $user, $layouts, true ) || AdminUiBuilder::LAYOUT_NONE === $user;

		return $this->user_layout = $usable ? $user : $layout;
	}

	/**
	 * The colour preset in use, as CSS variables.
	 *
	 * @return array<string, string>
	 */
	public function preset_vars(): array {
		$presets = $this->presets();
		$name    = (string) $this->settings()['color_preset'];

		if ( AdminUiBuilder::PRESET_WORDPRESS === $name ) {
			$scheme = $this->scheme_vars();
			return $scheme ? $scheme : $presets['preset1'];
		}

		return $presets[ $name ] ?? $presets['preset1'];
	}

	/**
	 * The theme's WordPress colour scheme as a preset, for a shell to draw; free: the Default scheme only.
	 *
	 * @return array<string, string> Empty when the scheme is not registered.
	 */
	private function scheme_vars(): array {
		global $_wp_admin_css_colors;
		// Registered on admin_init, which a REST request (the builder's preview) skips.
		if ( empty( $_wp_admin_css_colors ) && function_exists( 'register_admin_color_schemes' ) ) {
			register_admin_color_schemes();
		}

		$slug   = Pro::is_active() ? (string) ( $this->settings()['wp_scheme'] ?? AdminUiBuilder::FREE_SCHEME ) : AdminUiBuilder::FREE_SCHEME;
		$scheme = $_wp_admin_css_colors[ $slug ] ?? null;
		$colors = $scheme ? array_values( (array) $scheme->colors ) : array();
		if ( count( $colors ) < 3 ) {
			return array();
		}

		// Four colours (menu, submenu, highlight, accent), or three with no submenu (the Default scheme).
		if ( count( $colors ) > 3 ) {
			list( $menu, $submenu, $highlight, $hover ) = $colors;
		} else {
			list( $menu, $highlight, $hover ) = $colors;
			$submenu                          = $menu;
		}
		// Dark text on a light menu (Light), light text on the rest: as WordPress draws them.
		$text = self::lightness( $menu ) > 0.6 ? '#333333' : '#f0f0f1';

		return array(
			'--pxlbsadminify-preset-background'        => '#f0f0f1',
			'--pxlbsadminify-primary'                  => $highlight,
			'--pxlbsadminify-menu-border'              => $submenu,
			'--pxlbsadminify-menu-bg'                  => $menu,
			'--pxlbsadminify-menu-hover-bg'            => $highlight,
			'--pxlbsadminify-menu-text-color'          => $text,
			'--pxlbsadminify-menu-text-hover-color'    => '#ffffff',
			'--pxlbsadminify-menu-active-bg'           => $highlight,
			'--pxlbsadminify-menu-active-color'        => '#ffffff',
			'--pxlbsadminify-submenu-wrapper-bg'       => $submenu,
			'--pxlbsadminify-submenu-hover-bg'         => 'transparent',
			'--pxlbsadminify-submenu-text-color'       => $text,
			'--pxlbsadminify-submenu-text-hover-color' => $hover,
			'--pxlbsadminify-submenu-active-bg'        => 'transparent',
			'--pxlbsadminify-submenu-active-color'     => $hover,
			'--pxlbsadminify-notif-bg-color'           => '#d63638',
			'--pxlbsadminify-notif-color'              => '#ffffff',
		);
	}

	/**
	 * A hex colour's lightness, 0–1 (wpSchemes.ts lightness()).
	 *
	 * @param string $hex `#999` or `#999999`.
	 * @return float
	 */
	private static function lightness( string $hex ): float {
		$digits = ltrim( $hex, '#' );
		if ( 3 === strlen( $digits ) ) {
			$digits = $digits[0] . $digits[0] . $digits[1] . $digits[1] . $digits[2] . $digits[2];
		}
		list( $r, $g, $b ) = array_map( 'hexdec', str_split( str_pad( substr( $digits, 0, 6 ), 6, '0' ), 2 ) );

		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) / 255;
	}

	/**
	 * The preset as a :root rule. Custom properties inherit into the shadow
	 * root, so the shell and the page read the same values.
	 *
	 * @return string
	 */
	public function preset_css(): string {
		$vars = '';
		foreach ( $this->preset_vars() as $name => $value ) {
			// Only --pxlbsadminify-* names, and values that can only be a colour
			// or a size — nothing that could close the rule.
			$value = preg_replace( '/[^#a-zA-Z0-9(),.%\s-]/', '', (string) $value );
			if ( preg_match( '/^--pxlbsadminify-[a-z0-9-]+$/', (string) $name ) && '' !== trim( (string) $value ) ) {
				$vars .= $name . ':' . $value . ';';
			}
		}

		return ':root{' . $vars . '}';
	}
}
