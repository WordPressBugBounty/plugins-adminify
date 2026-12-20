<?php
/**
 * The shape of a UI Builder theme.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\FieldTypes;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Defaults and sanitising for a theme's JSON: unknown keys are dropped, so the runtime can trust it.
 * `frames` (dashboard, admin bar, admin menu) is FrameSchema's.
 */
final class ThemeSchema {

	/** Version written into new themes. */
	const VERSION = 1;

	/** A theme is one or the other: wp-admin with a layout, or a desktop of windows. */
	const MODES = array( 'classic', 'desktop' );

	/**
	 * Layouts that are WordPress's own menu, restyled — down the side, or
	 * across the top — and not one of the Admin UI Builder's shells.
	 */
	const WP_LAYOUTS = array( 'default', 'horizontal' );

	/** The admin page background's positions; v4's nine, so migrated values keep. */
	const BACKGROUND_POSITIONS = array( 'left top', 'left center', 'left bottom', 'center top', 'center center', 'center bottom', 'right top', 'right center', 'right bottom' );

	/**
	 * Layouts that became the `menu_horizontal` option, and the layout each now is.
	 */
	const HORIZONTAL_LAYOUTS = array(
		'horizontal' => 'default',
		'topnav'     => 'classic',
	);

	/**
	 * A blank theme.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'version'         => self::VERSION,
			'mode'            => 'classic',
			'layout'          => 'default',
			// WordPress's own menu (WP_LAYOUTS): icons only or rounded items,
			// and how a submenu opens. The Admin UI Builder's MENU_MODES, SUBMENU_STYLES.
			'menu_mode'       => 'default',
			'submenu_style'   => 'default',
			// Accordion, Toggle and Two Step: a parent's click goes to its first page too.
			'submenu_link'    => false,
			// The menu across the top, any layout: WordPress's own, or a row under a shell's bar (Pro).
			'menu_horizontal' => false,
			// The Dashboard screen's "Dashboard" heading, above the widgets.
			'dashboard_title' => true,
			// …and how that menu is styled: its type, its spacing, its colours.
			'menu_styles'     => self::menu_styles( array() ),
			'color_preset'    => AdminUiBuilder::PRESET_WORDPRESS,
			// With the WordPress preset: the admin colour scheme every user of the theme gets.
			'wp_scheme'       => AdminUiBuilder::FREE_SCHEME,
			'custom_colors'   => array(),
			// The custom preset's corners, in px; null keeps the layout's own (Pro).
			'custom_radius'   => null,
			// The light logo's fields at the top, the dark one's under `dark` (ThemeSchema::logo_mode()).
			'logo'            => array( 'type' => 'image' ) + self::logo_mode( array() ) + array( 'dark' => self::logo_mode( array() ) ),
			// The sidebar menu's scrollbar, in px (0–12); 0 hides it.
			'scrollbar_width' => 6,
			// Every admin page's background (Pro): none, a gradient or an image.
			'background'      => self::background( array() ),
			'audience'        => array(
				'roles' => array(),
				'users' => array(),
			),
			'chrome'          => array(
				'help_tab'       => true,
				'screen_options' => true,
			),
			// The signed-in user at the foot of a shell's menu, and its look.
			'profile_card'    => self::profile_card( array() ),
			'frames'          => FrameSchema::defaults(),
			// The desktop this theme's users get in Desktop mode (Pro). Whether they
			// get it is `mode`; `enabled` in here says nothing.
			'desktop'         => self::desktop( array() ),
		);
	}

	/**
	 * A theme's desktop; empty without Pro, which cleans and fills it.
	 *
	 * @param array<string, mixed> $input The desktop as sent.
	 * @return array<string, mixed>
	 */
	private static function desktop( array $input ): array {
		/**
		 * Filter a theme's desktop as it is cleaned. Pro's Desktop Mode answers it.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, mixed> $clean The cleaned desktop; empty without Pro.
		 * @param array<string, mixed> $input The desktop as sent.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/clean_desktop', array(), $input );
	}

	/**
	 * Reduce anything to a valid theme.
	 *
	 * @param mixed $input Decoded JSON from a request, or stored data.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		if ( isset( $input['mode'] ) && in_array( $input['mode'], self::MODES, true ) ) {
			$out['mode'] = (string) $input['mode'];
		}

		$layout                 = isset( $input['layout'] ) ? (string) $input['layout'] : '';
		$out['menu_horizontal'] = ! empty( $input['menu_horizontal'] );
		if ( isset( $input['submenu_link'] ) ) {
			$out['submenu_link'] = (bool) $input['submenu_link'];
		}
		if ( isset( $input['dashboard_title'] ) ) {
			$out['dashboard_title'] = (bool) $input['dashboard_title'];
		}
		// Horizontal Nav and Top Nav are now an option of any layout: their themes keep their look.
		if ( isset( self::HORIZONTAL_LAYOUTS[ $layout ] ) ) {
			$layout                 = self::HORIZONTAL_LAYOUTS[ $layout ];
			$out['menu_horizontal'] = true;
		}
		if ( in_array( $layout, self::WP_LAYOUTS, true ) || in_array( $layout, AdminUiBuilder::LAYOUTS, true ) || AdminUiBuilder::LAYOUT_NONE === $layout ) {
			$out['layout'] = $layout;
		}

		if ( isset( $input['menu_mode'] ) && in_array( $input['menu_mode'], AdminUiBuilder::MENU_MODES, true ) ) {
			$out['menu_mode'] = (string) $input['menu_mode'];
		}
		if ( isset( $input['submenu_style'] ) && in_array( $input['submenu_style'], AdminUiBuilder::SUBMENU_STYLES, true ) ) {
			$out['submenu_style'] = (string) $input['submenu_style'];
		}
		$out['menu_styles'] = self::menu_styles( $input['menu_styles'] ?? array() );

		$preset = isset( $input['color_preset'] ) ? (string) $input['color_preset'] : '';
		if ( in_array( $preset, AdminUiBuilder::PRESETS, true ) || AdminUiBuilder::PRESET_WORDPRESS === $preset ) {
			$out['color_preset'] = $preset;
		}
		// Schemes register on admin_init, not in REST: any slug is kept, WordPress falls back to its default.
		$scheme = isset( $input['wp_scheme'] ) && is_string( $input['wp_scheme'] ) ? sanitize_key( $input['wp_scheme'] ) : '';
		if ( '' !== $scheme ) {
			$out['wp_scheme'] = $scheme;
		}

		$colors = isset( $input['custom_colors'] ) && is_array( $input['custom_colors'] ) ? $input['custom_colors'] : array();
		foreach ( $colors as $name => $value ) {
			if ( is_string( $name ) && is_string( $value ) && preg_match( '/^--pxlbsadminify-[a-z0-9-]+$/', $name ) && preg_match( '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value ) ) {
				$out['custom_colors'][ $name ] = strtolower( $value );
			}
		}

		if ( isset( $input['custom_radius'] ) && is_numeric( $input['custom_radius'] ) ) {
			$out['custom_radius'] = max( 0, min( 32, (int) $input['custom_radius'] ) );
		}

		$logo        = isset( $input['logo'] ) && is_array( $input['logo'] ) ? $input['logo'] : array();
		$out['logo'] = array(
			// 'none' is a logo taken away; an image with no address is the default one.
			'type' => isset( $logo['type'] ) && in_array( $logo['type'], array( 'text', 'none' ), true ) ? $logo['type'] : 'image',
		) + self::logo_mode( $logo ) + array( 'dark' => self::logo_mode( $logo['dark'] ?? array() ) );

		if ( isset( $input['scrollbar_width'] ) && is_numeric( $input['scrollbar_width'] ) ) {
			$out['scrollbar_width'] = max( 0, min( 12, (int) $input['scrollbar_width'] ) );
		}

		$out['background']   = self::background( $input['background'] ?? array() );
		$out['profile_card'] = self::profile_card( $input['profile_card'] ?? array() );

		$audience        = isset( $input['audience'] ) && is_array( $input['audience'] ) ? $input['audience'] : array();
		$out['audience'] = array(
			'roles' => self::roles( $audience['roles'] ?? array() ),
			'users' => self::ids( $audience['users'] ?? array() ),
		);

		$chrome = isset( $input['chrome'] ) && is_array( $input['chrome'] ) ? $input['chrome'] : array();
		foreach ( array_keys( $out['chrome'] ) as $key ) {
			if ( isset( $chrome[ $key ] ) ) {
				$out['chrome'][ $key ] = (bool) $chrome[ $key ];
			}
		}

		$out['frames'] = FrameSchema::sanitize( $input['frames'] ?? array() );

		$out['desktop'] = self::desktop( isset( $input['desktop'] ) && is_array( $input['desktop'] ) ? $input['desktop'] : array() );
		// No desktop without Pro, so no Desktop mode either.
		if ( ! $out['desktop'] ) {
			$out['mode'] = 'classic';
		}

		return ( self::$keep_pro || \PXLBSAdminify\Inc\Admin\Shared\Pro::is_active() ) ? $out : self::without_pro( $out );
	}

	/**
	 * Set by UiBuilderMigration: v4's Pro values must survive while Pro 4 is still paused.
	 *
	 * @var bool
	 */
	public static $keep_pro = false;

	/** Separator styles, of `menu_styles`: Pro. */
	const PRO_MENU_STYLES = array( 'separator_type', 'separator_color', 'separator_line_width', 'separator_gap' );

	/**
	 * Without the licence, Pro's fields are not kept: their defaults, whatever was sent or stored.
	 * The builder shows them locked (PRO beside the title, the field disabled).
	 *
	 * @param array<string, mixed> $out A cleaned theme.
	 * @return array<string, mixed>
	 */
	private static function without_pro( array $out ): array {
		$defaults = self::defaults();
		foreach ( array( 'menu_horizontal', 'scrollbar_width', 'background', 'custom_radius' ) as $key ) {
			$out[ $key ] = $defaults[ $key ];
		}
		foreach ( self::PRO_MENU_STYLES as $key ) {
			$out['menu_styles'][ $key ] = $defaults['menu_styles'][ $key ];
		}

		return $out;
	}

	/**
	 * WordPress's own menu styles, in the shape Admin UI Builder keeps them, so they pass to it as is.
	 * Sizes are kept as text ('' when unset), each with its unit; colours are hex, or left out.
	 *
	 * @param mixed $input Stored or submitted styles.
	 * @return array<string, mixed>
	 */
	public static function menu_styles( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$size   = static function ( $value ): string {
			return is_numeric( $value ) && (float) $value >= 0 ? (string) ( 0 + $value ) : '';
		};
		$box    = static function ( $value ) use ( $size ): array {
			$value = is_array( $value ) ? $value : array();
			$out   = AdminUiBuilder::PADDING;
			foreach ( array_keys( $out ) as $side ) {
				$out[ $side ] = $size( $value[ $side ] ?? '' );
			}

			return $out;
		};
		$colors = static function ( $value ): array {
			$out = array();
			foreach ( is_array( $value ) ? $value : array() as $name => $color ) {
				$color = Utils::sanitize_color( $color );
				if ( $color && is_string( $name ) && preg_match( '/^[a-z_]+$/', $name ) ) {
					$out[ $name ] = $color;
				}
			}

			return $out;
		};
		$line   = Utils::sanitize_color( $input['separator_color'] ?? '' );
		// One of the allowed values, or the first.
		$pick = static function ( $value, array $allowed, string $fallback = '' ): string {
			return in_array( $value, $allowed, true ) ? (string) $value : $fallback;
		};

		return array(
			'font_size'                => $size( $input['font_size'] ?? '' ),
			'font_size_unit'           => $pick( $input['font_size_unit'] ?? '', AdminUiBuilder::FONT_SIZE_UNITS, 'px' ),
			'font_weight'              => $pick( (string) ( $input['font_weight'] ?? '' ), AdminUiBuilder::FONT_WEIGHTS ),
			'text_transform'           => $pick( $input['text_transform'] ?? '', AdminUiBuilder::TEXT_TRANSFORMS ),
			'font_style'               => $pick( $input['font_style'] ?? '', AdminUiBuilder::FONT_STYLES ),
			'text_decoration'          => $pick( $input['text_decoration'] ?? '', AdminUiBuilder::TEXT_DECORATIONS ),
			'line_height'              => $size( $input['line_height'] ?? '' ),
			'line_height_unit'         => $pick( $input['line_height_unit'] ?? '', AdminUiBuilder::SPACING_UNITS, 'px' ),
			'letter_spacing'           => $size( $input['letter_spacing'] ?? '' ),
			'letter_spacing_unit'      => $pick( $input['letter_spacing_unit'] ?? '', AdminUiBuilder::SPACING_UNITS, 'px' ),
			'word_spacing'             => $size( $input['word_spacing'] ?? '' ),
			'word_spacing_unit'        => $pick( $input['word_spacing_unit'] ?? '', AdminUiBuilder::SPACING_UNITS, 'px' ),
			'wrapper_padding'          => $box( $input['wrapper_padding'] ?? array() ),
			'wrapper_padding_unit'     => $pick( $input['wrapper_padding_unit'] ?? '', AdminUiBuilder::PADDING_UNITS, 'px' ),
			'parent_vertical_padding'  => $size( $input['parent_vertical_padding'] ?? '' ),
			'sub_wrapper_padding'      => $box( $input['sub_wrapper_padding'] ?? array() ),
			'sub_wrapper_padding_unit' => $pick( $input['sub_wrapper_padding_unit'] ?? '', AdminUiBuilder::PADDING_UNITS, 'px' ),
			'sub_vertical_padding'     => $size( $input['sub_vertical_padding'] ?? '' ),
			'separator_type'           => in_array( $input['separator_type'] ?? '', AdminUiBuilder::SEPARATOR_TYPES, true ) ? (string) $input['separator_type'] : 'default',
			'separator_color'          => $line ? $line : '',
			'separator_line_width'     => $size( $input['separator_line_width'] ?? '' ),
			'separator_gap'            => $size( $input['separator_gap'] ?? '' ),
			'parent_colors'            => $colors( $input['parent_colors'] ?? array() ),
			'sub_colors'               => $colors( $input['sub_colors'] ?? array() ),
			'notification_colors'      => $colors( $input['notification_colors'] ?? array() ),
		);
	}

	/**
	 * The profile card: shown or not, its colours, padding and border ('' unset: the menu's own).
	 *
	 * @param mixed $input Stored or submitted card.
	 * @return array<string, mixed>
	 */
	public static function profile_card( $input ): array {
		$in     = is_array( $input ) ? $input : array();
		$colour = static fn ( string $key ): string => (string) FieldTypes::sanitize( array( 'type' => 'color' ), $in[ $key ] ?? '' );

		return array(
			'enabled'         => ! array_key_exists( 'enabled', $in ) || ! empty( $in['enabled'] ),
			'background'      => $colour( 'background' ),
			'color'           => $colour( 'color' ),
			'menu_background' => $colour( 'menu_background' ),
			'menu_color'      => $colour( 'menu_color' ),
			'padding'         => FieldTypes::sanitize( array( 'type' => 'spacing' ), $in['padding'] ?? null ),
			'border'          => FieldTypes::sanitize( array( 'type' => 'border' ), $in['border'] ?? null ),
		);
	}

	/**
	 * The logo's light and dark modes, each whole: what the dark one leaves unset is the light one's.
	 * A theme's logo (Compiler); without one, the module's own image and text as the light mode.
	 * The shell's logo (Concerns\Shell) and the desktop bar's (DesktopMode\Settings).
	 *
	 * @param array<string, mixed> $settings The module's settings, a theme's over them.
	 * @return array{light: array<string, mixed>, dark: array<string, mixed>}
	 */
	public static function logo_modes( array $settings ): array {
		$logo  = isset( $settings['logo'] ) && is_array( $settings['logo'] ) ? $settings['logo'] : array(
			'url'  => $settings['logo_image']['url'] ?? '',
			'text' => $settings['logo_text'] ?? '',
		);
		$light = self::logo_mode( $logo );
		$dark  = self::logo_mode( $logo['dark'] ?? array() );
		foreach ( $dark as $key => $value ) {
			// The colour is not carried over: light text on a dark ground would not be read.
			if ( 'color' !== $key && ( '' === $value || 0 === $value || 0.0 === $value ) ) {
				$dark[ $key ] = $light[ $key ];
			}
		}

		return array(
			'light' => $light,
			'dark'  => $dark,
		);
	}

	/**
	 * One mode of the logo, light or dark: its image, mini image and size, its text and type.
	 * 0 and '' are unset: the size the layout gives it, the menu's own font and colour.
	 *
	 * @param mixed $input Stored or submitted mode.
	 * @return array<string, mixed>
	 */
	public static function logo_mode( $input ): array {
		$in     = is_array( $input ) ? $input : array();
		$number = static function ( string $key, int $max ) use ( $in ): int {
			return isset( $in[ $key ] ) && is_numeric( $in[ $key ] ) ? max( 0, min( $max, (int) $in[ $key ] ) ) : 0;
		};
		$family = isset( $in['font_family'] ) ? trim( (string) $in['font_family'] ) : '';
		$color  = isset( $in['color'] ) ? (string) $in['color'] : '';

		return array(
			'id'             => isset( $in['id'] ) ? absint( $in['id'] ) : 0,
			'url'            => isset( $in['url'] ) ? esc_url_raw( (string) $in['url'] ) : '',
			'width'          => $number( 'width', 400 ),
			'height'         => $number( 'height', 200 ),
			'mini_id'        => isset( $in['mini_id'] ) ? absint( $in['mini_id'] ) : 0,
			'mini_url'       => isset( $in['mini_url'] ) ? esc_url_raw( (string) $in['mini_url'] ) : '',
			'text'           => isset( $in['text'] ) ? sanitize_text_field( (string) $in['text'] ) : '',
			// A Google family: letters, digits and spaces only, as it goes into a stylesheet.
			'font_family'    => preg_match( '/^[A-Za-z0-9 ]*$/', $family ) ? $family : '',
			'font_weight'    => isset( $in['font_weight'] ) && in_array( (string) $in['font_weight'], array( '100', '200', '300', '400', '500', '600', '700', '800', '900' ), true ) ? (string) $in['font_weight'] : '',
			'font_size'      => $number( 'font_size', 72 ),
			'letter_spacing' => isset( $in['letter_spacing'] ) && is_numeric( $in['letter_spacing'] ) ? max( -5, min( 20, round( (float) $in['letter_spacing'], 1 ) ) ) : 0,
			'color'          => preg_match( '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color ) ? strtolower( $color ) : '',
		);
	}

	/**
	 * The admin page background, in the shape the Pro half draws it (AdminUiBuilderPro::background_css()).
	 *
	 * @param mixed $input Stored or submitted background.
	 * @return array<string, mixed>
	 */
	public static function background( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$from  = Utils::sanitize_color( $input['from'] ?? '' );
		$to    = Utils::sanitize_color( $input['to'] ?? '' );
		$tint  = Utils::sanitize_color( $input['overlay'] ?? '' );
		$pick  = static function ( $value, array $allowed ): string {
			return in_array( $value, $allowed, true ) ? (string) $value : $allowed[0];
		};

		return array(
			'type'            => $pick( $input['type'] ?? '', array( 'none', 'gradient', 'image', 'video' ) ),
			'from'            => $from ? $from : '#0347ff',
			'to'              => $to ? $to : '#fd1919',
			'angle'           => isset( $input['angle'] ) && is_numeric( $input['angle'] ) ? max( 0, min( 360, (int) $input['angle'] ) ) : 135,
			'image'           => array(
				'id'  => absint( $input['image']['id'] ?? 0 ),
				'url' => esc_url_raw( (string) ( $input['image']['url'] ?? '' ) ),
			),
			'ken_burns'       => ! empty( $input['ken_burns'] ),
			// With Ken Burns: images after `image`, shown in turn. At most 10.
			'slides'          => array_slice(
				array_values(
					array_filter(
						array_map(
							static fn( $slide ) => array(
								'id'  => absint( $slide['id'] ?? 0 ),
								'url' => esc_url_raw( (string) ( $slide['url'] ?? '' ) ),
							),
							array_filter( (array) ( $input['slides'] ?? array() ), 'is_array' )
						),
						static fn( $slide ) => '' !== $slide['url']
					)
				),
				0,
				10
			),
			'video'           => array(
				'id'  => absint( $input['video']['id'] ?? 0 ),
				'url' => esc_url_raw( (string) ( $input['video']['url'] ?? '' ) ),
			),
			'size'            => $pick( $input['size'] ?? '', array( 'cover', 'contain', 'auto' ) ),
			'position'        => $pick( $input['position'] ?? '', array_merge( array( 'center center' ), self::BACKGROUND_POSITIONS ) ),
			'repeat'          => $pick( $input['repeat'] ?? '', array( 'no-repeat', 'repeat', 'repeat-x', 'repeat-y' ) ),
			'fixed'           => ! empty( $input['fixed'] ),
			// The image's own opacity (0–100) and blur (0–20px).
			'opacity'         => isset( $input['opacity'] ) && is_numeric( $input['opacity'] ) ? max( 0, min( 100, (int) $input['opacity'] ) ) : 100,
			'blur'            => isset( $input['blur'] ) && is_numeric( $input['blur'] ) ? max( 0, min( 20, (int) $input['blur'] ) ) : 0,
			// A colour over the image, '' for none, and how much of it shows (0–100).
			'overlay'         => $tint ? $tint : '',
			'overlay_opacity' => isset( $input['overlay_opacity'] ) && is_numeric( $input['overlay_opacity'] ) ? max( 0, min( 100, (int) $input['overlay_opacity'] ) ) : 50,
		);
	}

	/**
	 * Keep only role slugs this site has.
	 *
	 * @param mixed $roles Role slugs.
	 * @return string[]
	 */
	public static function roles( $roles ): array {
		$known = array_keys( wp_roles()->roles );

		return array_values( array_unique( array_intersect( array_map( 'strval', (array) $roles ), $known ) ) );
	}

	/**
	 * Keep only positive, unique integers.
	 *
	 * @param mixed $ids User ids.
	 * @return int[]
	 */
	private static function ids( $ids ): array {
		// Numbers only: intval() of a nested array is 1, which is a real user.
		$ids = array_map( 'intval', array_filter( (array) $ids, 'is_numeric' ) );

		return array_values(
			array_unique(
				array_filter(
					$ids,
					static function ( int $id ): bool {
						return $id > 0;
					}
				)
			)
		);
	}
}
