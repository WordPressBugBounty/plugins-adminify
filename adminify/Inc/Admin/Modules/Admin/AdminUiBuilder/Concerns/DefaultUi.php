<?php
/**
 * Default UI: WordPress's own menu, restyled.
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
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Default UI: the shell is not drawn, and wp-admin's own menu gets the Settings and Styles tabs.
 * Folded or rounded mode, accordion or toggle submenus, inline styles (MenuStyles); horizontal is Pro.
 */
trait DefaultUi {

	/**
	 * What this trait needs from the class that composes it.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function settings(): array;

	/**
	 * The Styles tab as CSS — Concerns\MenuStyles.
	 *
	 * @param array<string, mixed> $s The module's settings.
	 * @return string
	 */
	abstract public static function menu_styles_css( array $s ): string;

	/**
	 * The preset as a :root rule — Concerns\Presets.
	 *
	 * @return string
	 */
	abstract public function preset_css(): string;

	/**
	 * Whether the theme's colour preset paints WordPress's menu, toolbar and page.
	 *
	 * @return bool
	 */
	private function default_ui_preset(): bool {
		return AdminUiBuilder::PRESET_WORDPRESS !== ( $this->settings()['color_preset'] ?? AdminUiBuilder::PRESET_WORDPRESS );
	}

	/**
	 * Body classes the stylesheet and script key on.
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function default_ui_body_class( $classes ) {
		$settings = $this->settings();
		$add      = array();

		if ( 'folded' === $settings['menu_mode'] ) {
			$add[] = 'folded';
		} elseif ( 'rounded' === $settings['menu_mode'] ) {
			$add[] = 'adminify-menu-rounded';
		}

		if ( in_array( $settings['submenu_style'], array( 'accordion', 'toggle' ), true ) ) {
			$add[] = 'adminify-submenu-' . $settings['submenu_style'];
			if ( ! empty( $settings['submenu_link'] ) ) {
				$add[] = 'adminify-submenu-link';
			}
		}

		// default-ui.css colours the menu, toolbar and page from the preset's variables.
		if ( $this->default_ui_preset() ) {
			$add[] = 'adminify-preset';
		}

		return $add ? $classes . ' ' . implode( ' ', $add ) . ' ' : $classes;
	}

	/**
	 * Load the stylesheet, the Styles tab's inline CSS and the script.
	 *
	 * @return void
	 */
	public function enqueue_default_ui() {
		$base = PXLBSADMINIFY_ASSETS . 'admin/modules/admin-ui-builder/default-ui/default-ui';

		wp_enqueue_style( AdminUiBuilder::DEFAULT_UI_HANDLE, $base . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
		wp_enqueue_script( AdminUiBuilder::DEFAULT_UI_HANDLE, $base . Utils::assets_ext( '.js' ), array(), PXLBSADMINIFY_VER, true );

		// The preset's variables first: the Styles tab's own colours, after them, win.
		$css = ( $this->default_ui_preset() ? $this->preset_css() : '' ) . self::menu_styles_css( $this->settings() );
		if ( '' !== $css ) {
			wp_add_inline_style( AdminUiBuilder::DEFAULT_UI_HANDLE, $css );
		}
	}
}
