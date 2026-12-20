<?php
/**
 * Default UI: the Styles tab as CSS.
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

/**
 * Fonts, paddings and colours of wp-admin's own menu, as inline CSS; only what is set is printed.
 * The menu width belongs to the Wider Admin Menu module, so it is not repeated here.
 */
trait MenuStyles {

	/**
	 * The Styles tab as CSS; '' when nothing is set.
	 *
	 * @param array<string, mixed> $s The module's settings.
	 * @return string
	 */
	public static function menu_styles_css( array $s ): string {
		$rules = array();

		// Typography. Submenu items stay a pixel smaller, as WordPress draws them.
		$items = '#adminmenu a.menu-top,#adminmenu .wp-submenu a';
		$size  = self::css_size( $s, 'font_size' );
		if ( $size ) {
			$rules[] = '#adminmenu a.menu-top{font-size:' . $size . '}';
			$rules[] = '#adminmenu .wp-submenu a{font-size:calc(' . $size . ' - 1px)}';
		}
		$height = self::css_size( $s, 'line_height' );
		if ( $height ) {
			$rules[] = $items . ',#adminmenu div.wp-menu-image:before{line-height:' . $height . '}';
		}
		foreach ( self::typography( $s ) as $property => $value ) {
			$rules[] = $items . '{' . $property . ':' . $value . '}';
		}

		// Menu wrapper padding.
		$wrap = self::css_padding( $s['wrapper_padding'], $s['wrapper_padding_unit'] ?? 'px' );
		if ( $wrap ) {
			$rules[] = '#adminmenu{box-sizing:border-box}#adminmenu .wp-submenu{width:auto}';
			foreach ( $wrap as $side => $value ) {
				$rules[] = '#adminmenu{padding-' . $side . ':' . $value . '}';
			}
			if ( isset( $wrap['right'] ) ) {
				$rules[] = '#adminmenu li.wp-has-submenu.wp-not-current-submenu:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{right:-' . $wrap['right'] . '}';
			}
			if ( isset( $wrap['left'] ) || isset( $wrap['right'] ) ) {
				$left    = $wrap['left'] ?? '0px';
				$right   = $wrap['right'] ?? '0px';
				$rules[] = 'body.folded #adminmenuback,body.folded #adminmenuwrap,body.folded #adminmenu{width:calc(36px + ' . $left . ' + ' . $right . ')}';
				$rules[] = 'body.folded #adminmenu .opensub .wp-submenu{left:calc(36px + ' . $right . ')}';
			}
		}

		// Space between parent items.
		if ( $gap = self::css_px( $s['parent_vertical_padding'] ) ) {
			$rules[] = '#adminmenu{display:flex;flex-direction:column;row-gap:' . $gap . '}';
		}

		// Submenu wrapper padding and the space between its items.
		foreach ( self::css_padding( $s['sub_wrapper_padding'], $s['sub_wrapper_padding_unit'] ?? 'px' ) as $side => $value ) {
			$rules[] = '#adminmenu .wp-submenu{padding-' . $side . ':' . $value . '}';
		}
		if ( $gap = self::css_px( $s['sub_vertical_padding'] ) ) {
			$rules[] = '#adminmenu .wp-submenu{display:flex;flex-direction:column;row-gap:' . $gap . '}';
		}

		// Parent menu colours.
		$parent = self::css_colors( $s['parent_colors'] );
		$map    = array(
			'wrap_bg'      => '#adminmenuback,#adminmenuwrap,#adminmenu{background:%s}',
			'hover_bg'     => '#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:%s}',
			'text_color'   => '#adminmenu li.menu-top>a,#adminmenu li.menu-top>a>.wp-menu-image::before,#collapse-menu #collapse-button{color:%s}',
			'text_hover'   => '#adminmenu li.menu-top:hover>a.menu-top,#adminmenu li.menu-top:hover>a.menu-top>.wp-menu-image::before{color:%s}',
			'active_bg'    => '#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.current a.menu-top{background:%s}',
			'active_color' => '#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.wp-has-current-submenu>a.menu-top>.wp-menu-image::before,#adminmenu li.current a.menu-top,#adminmenu li.current a.menu-top>.wp-menu-image::before{color:%s}',
		);
		foreach ( $map as $key => $rule ) {
			if ( isset( $parent[ $key ] ) ) {
				$rules[] = sprintf( $rule, $parent[ $key ] );
			}
		}

		// Submenu colours.
		$sub = self::css_colors( $s['sub_colors'] );
		$map = array(
			'wrap_bg'      => '#adminmenu>li .wp-submenu{background:%s}',
			'hover_bg'     => '#adminmenu>li .wp-submenu>li:hover>a{background:%s}',
			'text_color'   => '#adminmenu>li .wp-submenu>li>a{color:%s}',
			'text_hover'   => '#adminmenu>li .wp-submenu>li:hover>a{color:%s}',
			'active_bg'    => '#adminmenu .wp-submenu li.current a{background:%s}',
			'active_color' => '#adminmenu .wp-submenu li.current a{color:%s}',
		);
		foreach ( $map as $key => $rule ) {
			if ( isset( $sub[ $key ] ) ) {
				$rules[] = sprintf( $rule, $sub[ $key ] );
			}
		}

		// Notification bubbles.
		$notif = self::css_colors( $s['notification_colors'] );
		if ( isset( $notif['bg'] ) ) {
			$rules[] = '#adminmenu .menu-counter,#adminmenu .awaiting-mod,#adminmenu .update-plugins{background:' . $notif['bg'] . '}';
		}
		if ( isset( $notif['color'] ) ) {
			$rules[] = '#adminmenu .menu-counter,#adminmenu .awaiting-mod,#adminmenu .update-plugins{color:' . $notif['color'] . '}';
		}

		/**
		 * Filter the Default UI menu CSS; Pro adds the separators here.
		 *
		 * @since 5.0.0
		 *
		 * @param string               $css The rules so far.
		 * @param array<string, mixed> $s   The module's settings.
		 */
		return (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/menu_styles_css', implode( '', $rules ), $s );
	}

	/**
	 * A stored size as "12px", or '' when unset or not a number.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	private static function css_px( $value ): string {
		return is_numeric( $value ) && '' !== (string) $value ? ( (float) $value ) . 'px' : '';
	}

	/**
	 * A typography size with its stored unit ("1.2em"), or '' when unset.
	 *
	 * @param array<string, mixed> $s   The settings.
	 * @param string               $key The size's key; its unit is "<key>_unit".
	 * @return string
	 */
	public static function css_size( array $s, string $key ): string {
		$value = $s[ $key ] ?? '';
		$unit  = in_array( $s[ $key . '_unit' ] ?? '', array( 'px', 'em', 'rem' ), true ) ? $s[ $key . '_unit' ] : 'px';

		return is_numeric( $value ) && '' !== (string) $value ? ( (float) $value ) . $unit : '';
	}

	/**
	 * The menu's weight, transform, style, decoration and spacing, as property => value; only what is set.
	 * Shared with the shell layouts (Runtime\Shell::menu_css()), as AdminUiBuilderModule::typography().
	 *
	 * @param array<string, mixed> $s The settings.
	 * @return array<string, string>
	 */
	public static function typography( array $s ): array {
		$out = array(
			'font-weight'     => in_array( $s['font_weight'] ?? '', AdminUiBuilder::FONT_WEIGHTS, true ) ? $s['font_weight'] : '',
			'text-transform'  => in_array( $s['text_transform'] ?? '', AdminUiBuilder::TEXT_TRANSFORMS, true ) ? $s['text_transform'] : '',
			'font-style'      => in_array( $s['font_style'] ?? '', AdminUiBuilder::FONT_STYLES, true ) ? $s['font_style'] : '',
			'text-decoration' => in_array( $s['text_decoration'] ?? '', AdminUiBuilder::TEXT_DECORATIONS, true ) ? $s['text_decoration'] : '',
			'letter-spacing'  => self::css_size( $s, 'letter_spacing' ),
			'word-spacing'    => self::css_size( $s, 'word_spacing' ),
		);

		return array_filter( $out, 'strlen' );
	}

	/**
	 * The sides of a stored padding that are set, as side => "12px".
	 *
	 * @param mixed  $padding Stored top/right/bottom/left.
	 * @param string $unit    Its unit: px, em, rem or %.
	 * @return array<string, string>
	 */
	private static function css_padding( $padding, $unit = 'px' ): array {
		$unit  = in_array( $unit, AdminUiBuilder::PADDING_UNITS, true ) ? $unit : 'px';
		$sides = array();
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			$value = ( (array) $padding )[ $side ] ?? '';
			if ( is_numeric( $value ) ) {
				$sides[ $side ] = ( (float) $value ) . $unit;
			}
		}

		return $sides;
	}

	/**
	 * The valid hex colours of a stored colour group.
	 *
	 * @param mixed $colors key => colour.
	 * @return array<string, string>
	 */
	private static function css_colors( $colors ): array {
		$valid = array();
		foreach ( (array) $colors as $key => $color ) {
			$color = \PXLBSAdminify\Inc\Helpers\Utils::sanitize_color( $color );
			if ( $color ) {
				$valid[ (string) $key ] = $color;
			}
		}

		return $valid;
	}
}
