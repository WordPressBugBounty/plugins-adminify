<?php
/**
 * A theme's layout, colours and logo.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\MenuManager;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilderModule;

/**
 * Draws nothing itself: the Admin UI Builder module does, with the theme's values as its settings.
 * Its hooks only fire while the module is on; which layouts and presets are allowed is still its call.
 */
final class Shell {

	/**
	 * @var array<string, mixed> The compiled theme.
	 */
	private $theme;

	/**
	 * @param array<string, mixed> $compiled The compiled theme.
	 */
	public function __construct( array $compiled ) {
		$this->theme = $compiled;

		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_settings', array( $this, 'filter_settings' ) );
		// Late: the theme's layout wins over the Pro `role_layouts` setting.
		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_user_layout', array( $this, 'user_layout' ), 999 );
		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_css', array( $this, 'menu_css' ) );
		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_boot', array( $this, 'boot_data' ) );
	}

	/**
	 * The module's settings, with the theme's over them.
	 *
	 * @param array<string, mixed> $settings The module's own settings.
	 * @return array<string, mixed>
	 */
	public function filter_settings( $settings ) {
		$settings = (array) $settings;

		// The setup wizard saves what it reads, so it must see the module's own settings, not a theme's.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of which screen this is.
		if ( isset( $_GET['page'] ) && MenuManager::WIZARD_SLUG === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return $settings;
		}

		return array_merge( $settings, (array) $this->theme['settings'] );
	}

	/**
	 * The theme's layout. A theme saves "no Admin UI Builder for this audience" as
	 * `none`, which is AdminUiBuilder::LAYOUT_NONE.
	 *
	 * @return string
	 */
	public function user_layout( $layout = '' ) {
		// WordPress's own menu has no shell layout: the module's is left as it is.
		return (string) ( $this->theme['settings']['layout'] ?? $layout );
	}

	/**
	 * Tell the shell which theme it is drawing.
	 *
	 * @param array<string, mixed> $boot The shell's boot data.
	 * @return array<string, mixed>
	 */
	public function boot_data( $boot ) {
		$boot          = (array) $boot;
		$boot['theme'] = array(
			'id'   => (int) $this->theme['id'],
			// Read here, not compiled: a theme can be renamed without publishing.
			'name' => (string) get_post_field( 'post_title', (int) $this->theme['id'], 'raw' ),
		);

		return $boot;
	}

	/**
	 * A shell layout's menu type and spacing as stylesheet variables, only those the theme sets.
	 * WordPress's own menu gets the same settings as rules, from Concerns\MenuStyles.
	 *
	 * @param string $css CSS so far.
	 * @return string
	 */
	public function menu_css( $css ) {
		$s = (array) $this->theme['settings'];
		if ( AdminUiBuilder::UI_ADMINIFY !== ( $s['ui'] ?? '' ) ) {
			return $css;
		}

		$px   = static function ( $value ): string {
			return is_numeric( $value ) ? ( 0 + $value ) . 'px' : '';
		};
		// A typography size with its unit.
		$len  = static function ( string $key ) use ( $s ): string {
			$unit = in_array( $s[ $key . '_unit' ] ?? '', array( 'px', 'em', 'rem' ), true ) ? $s[ $key . '_unit' ] : 'px';

			return is_numeric( $s[ $key ] ?? '' ) ? ( 0 + $s[ $key ] ) . $unit : '';
		};
		// A padding in its unit; a side left unset keeps the layout's own px.
		$box  = static function ( $sides, $unit, array $own ): string {
			$sides = is_array( $sides ) ? $sides : array();
			$unit  = in_array( $unit, AdminUiBuilder::PADDING_UNITS, true ) ? $unit : 'px';
			$any   = false;
			$out   = array();
			foreach ( array( 'top', 'right', 'bottom', 'left' ) as $at => $side ) {
				$set   = is_numeric( $sides[ $side ] ?? '' ) ? ( 0 + $sides[ $side ] ) . $unit : '';
				$any   = $any || '' !== $set;
				$out[] = '' !== $set ? $set : $own[ $at ] . 'px';
			}

			return $any ? implode( ' ', $out ) : '';
		};
		$vars = array_filter(
			array(
				'--pxlbsadminify-menu-font-size'       => $len( 'font_size' ),
				'--pxlbsadminify-menu-line-height'     => $len( 'line_height' ),
				// What the layout has where a side is left unset (base.css).
				'--pxlbsadminify-menu-wrap-padding'    => $box( $s['wrapper_padding'] ?? array(), $s['wrapper_padding_unit'] ?? 'px', array( 12, 8, 12, 8 ) ),
				'--pxlbsadminify-menu-item-gap'        => $px( $s['parent_vertical_padding'] ?? '' ),
				'--pxlbsadminify-submenu-wrap-padding' => $box( $s['sub_wrapper_padding'] ?? array(), $s['sub_wrapper_padding_unit'] ?? 'px', array( 6, 0, 8, 28 ) ),
				'--pxlbsadminify-submenu-item-gap'     => $px( $s['sub_vertical_padding'] ?? '' ),
			),
			'strlen'
		);

		// Weight, transform, style, decoration and spacing, as --pxlbsadminify-menu-<property>.
		foreach ( AdminUiBuilderModule::typography( $s ) as $property => $value ) {
			$vars[ '--pxlbsadminify-menu-' . $property ] = $value;
		}

		if ( ! $vars ) {
			return $css;
		}

		$rules = '';
		foreach ( $vars as $name => $value ) {
			$rules .= $name . ':' . $value . ';';
		}

		return $css . ':root{' . $rules . '}';
	}
}
