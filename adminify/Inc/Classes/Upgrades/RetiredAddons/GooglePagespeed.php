<?php
/**
 * The Google PageSpeed add-on, as AddonAbsorber retires it.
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
 * Google PageSpeed add-on → the Google PageSpeed module. Only the API key moves:
 * the module reads the add-on's own table, so its reports are already there.
 */
class GooglePagespeed {

	/** Plugin file, relative to the plugins folder. */
	const FILE = 'adminify-google-pagespeed/adminify-google-pagespeed.php';

	/** The module that replaces it. */
	const MODULE_ID = 'performance/pagespeed';

	/** Empty: convert() returns the module's settings by key. */
	const SETTING = '';

	/** Where the add-on kept its key, misspelt as it is. */
	const KEY_OPTION = 'google_pagepseed_api_key';

	/** Shown in the notice. */
	public static function name(): string {
		return __( 'Google PageSpeed', 'adminify' );
	}

	/** Where its work is done now. */
	public static function new_home(): string {
		return __( 'Modules › Google PageSpeed', 'adminify' );
	}

	/**
	 * The add-on's key as the module's settings. Empty when it was never here;
	 * an active add-on without a key still answers, or its module stays off.
	 *
	 * @return array{api_key?: string}
	 */
	public static function convert(): array {
		$key = sanitize_text_field( (string) get_option( self::KEY_OPTION, '' ) );

		return '' !== $key || is_plugin_active( self::FILE ) ? array( 'api_key' => $key ) : array();
	}
}
