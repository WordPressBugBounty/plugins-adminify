<?php
/**
 * Admin UI Builder's shared names.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constants shared by AdminUiBuilderModule, its Concerns and its Pro half.
 * An interface because a trait cannot see its host class's constants.
 */
interface AdminUiBuilder {

	/**
	 * Which UI wp-admin gets (`ui`): Adminify's own sidebar and topbar, or WordPress's restyled.
	 */
	const UI_ADMINIFY = 'adminify';
	const UI_DEFAULT  = 'default';
	const UI_MODES    = array( self::UI_ADMINIFY, self::UI_DEFAULT );

	/** Default UI: the choices of its Settings tab — use these, never the bare strings. */
	const MENU_TYPES     = array( 'vertical', 'horizontal' );
	const MENU_MODES     = array( 'default', 'folded', 'rounded' );
	const SUBMENU_STYLES = array( 'default', 'accordion', 'toggle', 'two_step' );

	/** Default UI: the choices of its Styles tab's separator type. */
	const SEPARATOR_TYPES = array( 'default', 'line' );

	/** Default UI: the menu's typography choices; '' keeps WordPress's own. */
	const FONT_WEIGHTS     = array( '100', '200', '300', '400', '500', '600', '700', '800', '900' );
	const TEXT_TRANSFORMS  = array( 'none', 'uppercase', 'lowercase', 'capitalize' );
	const FONT_STYLES      = array( 'normal', 'italic', 'oblique' );
	const TEXT_DECORATIONS = array( 'none', 'underline', 'overline', 'line-through' );

	/** Default UI: the units each typography size takes; the first is the default. */
	const FONT_SIZE_UNITS = array( 'px', 'em', 'rem' );
	const SPACING_UNITS   = array( 'px', 'em' );
	const PADDING_UNITS   = array( 'px', 'em', 'rem' );

	/** Default UI: per-side box padding, as stored. */
	const PADDING = array(
		'top'    => '',
		'right'  => '',
		'bottom' => '',
		'left'   => '',
	);

	/** Default UI: script and style handle. */
	const DEFAULT_UI_HANDLE = 'pxlbsadminify-admin-theme-default-ui';

	/**
	 * Every layout id; each is a folder in dev/admin/modules/admin-ui-builder/shell/layouts/<id>/.
	 * Free ones are also listed in FREE_LAYOUTS (their meta.ts `free` must agree); Pro adds the rest, and their CSS.
	 */
	const LAYOUTS      = array( 'classic', 'floating', 'rail', 'compact', 'minimal', 'inset', 'island' );
	const FREE_LAYOUTS = array( 'classic' );

	/** A role's layout meaning "no Admin UI Builder for this role" (Pro, role based). */
	const LAYOUT_NONE = 'none';

	/** A theme's preset that leaves WordPress's own colours; WordPress's menu only, a shell draws preset1. */
	const PRESET_WORDPRESS = 'wordpress';

	/** Every colour preset. preset2–9 and custom come from the Pro half. */
	const PRESETS = array( 'preset1', 'preset2', 'preset3', 'preset4', 'preset5', 'preset6', 'preset7', 'preset8', 'preset9', 'custom' );

	/** WordPress's "Default" admin colour scheme (`modern` since 7.0): the one free scheme; the others are Pro. */
	const FREE_SCHEME = 'modern';

	/**
	 * The free colour preset (preset1, the white one), as its CSS variables.
	 */
	const FREE_PRESETS = array(
		'preset1' => array(
			'--pxlbsadminify-preset-background'        => '#F9F9F9',
			'--pxlbsadminify-primary'                  => '#3a3ae9',
			'--pxlbsadminify-menu-border'              => '#dedee7',
			'--pxlbsadminify-menu-bg'                  => '#ffffff',
			'--pxlbsadminify-menu-hover-bg'            => '#3a3ae9',
			'--pxlbsadminify-menu-text-color'          => '#48455f',
			'--pxlbsadminify-menu-text-hover-color'    => '#ffffff',
			'--pxlbsadminify-menu-active-bg'           => '#3a3ae9',
			'--pxlbsadminify-menu-active-color'        => '#ffffff',
			'--pxlbsadminify-submenu-wrapper-bg'       => '#ffffff',
			'--pxlbsadminify-submenu-hover-bg'         => 'transparent',
			'--pxlbsadminify-submenu-text-color'       => '#48455f',
			'--pxlbsadminify-submenu-text-hover-color' => '#3a3ae9',
			'--pxlbsadminify-submenu-active-bg'        => 'transparent',
			'--pxlbsadminify-submenu-active-color'     => '#3a3ae9',
			'--pxlbsadminify-notif-bg-color'           => '#3a3ae9',
			'--pxlbsadminify-notif-color'              => '#ffffff',
		),
	);

	/**
	 * Preset 2, as its CSS variables: Pro (AdminUiBuilderPro::presets()), kept whole beside preset1.
	 */
	const PRESET2 = array(
		'preset2' => array(
			'--pxlbsadminify-preset-background'        => '#F9F9F9',
			'--pxlbsadminify-primary'                  => '#0347FF',
			'--pxlbsadminify-menu-border'              => '#404052',
			'--pxlbsadminify-menu-bg'                  => '#14142B',
			'--pxlbsadminify-menu-hover-bg'            => '#0347FF',
			'--pxlbsadminify-menu-text-color'          => '#ffffff',
			'--pxlbsadminify-menu-text-hover-color'    => '#ffffff',
			'--pxlbsadminify-menu-active-bg'           => '#0347FF',
			'--pxlbsadminify-menu-active-color'        => '#ffffff',
			'--pxlbsadminify-submenu-wrapper-bg'       => '#14142B',
			'--pxlbsadminify-submenu-hover-bg'         => 'transparent',
			'--pxlbsadminify-submenu-text-color'       => '#ffffff',
			'--pxlbsadminify-submenu-text-hover-color' => '#0347FF',
			'--pxlbsadminify-submenu-active-bg'        => 'transparent',
			'--pxlbsadminify-submenu-active-color'     => '#0347FF',
			'--pxlbsadminify-notif-bg-color'           => '#0347FF',
			'--pxlbsadminify-notif-color'              => '#ffffff',
		),
	);

	/** Presets 3–9 (Pro, AdminUiBuilderPro::presets()): [primary, menu border, menu background]. */
	const PRO_PRESET_COLOURS = array(
		'preset3' => array( '#FF8811', '#615b5b', '#3F3535' ),
		'preset4' => array( '#2EB5E0', '#448c9e', '#0e6980' ),
		'preset5' => array( '#fd49a0', '#846ba5', '#603f8b' ),
		'preset6' => array( '#ffb705', '#f77073', '#eb3135' ),
		'preset7' => array( '#588157', '#5d776a', '#344e41' ),
		'preset8' => array( '#3c95ff', '#506bbe', '#2a4494' ),
		'preset9' => array( '#48c7fd', '#6f60cf', '#4738a6' ),
	);

	/** The React entry that draws the sidebar and topbar. */
	const ENTRY = 'dev/admin/modules/admin-ui-builder/shell/index.tsx';

	/** Its boot global. */
	const BOOT_GLOBAL = 'PXLBSAdminifyAdminTheme';

	/** Handle of the stylesheet that makes room for the shell. */
	const HANDLE = 'pxlbsadminify-admin-theme';

	/** Id of the element the shell's shadow root is attached to. */
	const HOST_ID = 'pxlbsadminify-admin-theme';

	/** Body class while the Admin UI Builder is drawn; the page layout keys on it. */
	const BODY_CLASS = 'pxlbsadminify-theme';
}
