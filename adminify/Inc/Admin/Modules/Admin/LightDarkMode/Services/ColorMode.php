<?php
/**
 * Light/Dark Mode's shared names.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constants shared by LightDarkMode and its Concerns.
 * An interface because traits cannot see host constants, and trait constants need PHP 8.2.
 */
interface ColorMode {

	/** Per-user choice. v4's `color_mode` is copied here by LegacyMigration. */
	const USER_META = 'pxlbsadminify_color_mode';

	/**
	 * How long a choice made under the (Pro) schedule holds: `until:<ms>`, its next start or end.
	 */
	const USER_META_HOLD = 'pxlbsadminify_color_mode_hold';

	/** Where v4 kept the per-user choice; read only by LegacyMigration. */
	const LEGACY_USER_META = 'color_mode';

	/*
	 * The colour modes — an enum in all but name (native enums need PHP 8.1;
	 * the plugin supports 7.4). Use these, never the bare strings.
	 */
	const LIGHT = 'light';
	const DARK  = 'dark';
	/** Follow the device's own light/dark setting. */
	const SYSTEM = 'system';

	/** Every mode — what the site default and a user's choice can be. */
	const MODES = array( self::LIGHT, self::DARK, self::SYSTEM );

	/** v4 stored this for SYSTEM in some users' meta; migrated as SYSTEM. */
	const LEGACY_AUTO = 'auto';

	/** AJAX action the switcher posts to. */
	const AJAX_ACTION = 'pxlbsadminify_color_mode';
}
