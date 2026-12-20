<?php
/**
 * Whether this site may use Pro features.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one answer to "is Pro active here?", for the panel and PHP gates alike.
 */
final class Pro {

	/** Answered once per request; nothing about a licence changes mid-request. */
	private static $active = null;

	/**
	 * Whether Pro features are available on this site.
	 *
	 * @return bool
	 */
	public static function is_active(): bool {
		if ( null === self::$active ) {
			// Pro must be loaded and licensed; the class check keeps a free build safe.
			$premium = class_exists( '\\PXLBSAdminify\\Pro\\Adminify_Pro' )
				&& ! self::is_outdated()
				&& function_exists( 'jltwp_adminify' )
				&& jltwp_adminify()->can_use_premium_code__premium_only();

			/**
			 * Filter to switch Pro off on a licensed site; it cannot switch it on.
			 *
			 * @param bool $premium
			 */
			self::$active = $premium && (bool) apply_filters( 'pxlbsadminify_panel_is_pro', $premium );
		}

		return self::$active;
	}

	/**
	 * Whether a Pro 4 is loaded: it has none of the code Free 5 unlocks, so it counts as no Pro.
	 *
	 * @return bool
	 */
	public static function is_outdated(): bool {
		return class_exists( '\\PXLBSAdminify\\Pro\\Adminify_Pro', false )
			&& ! defined( '\\PXLBSAdminify\\Pro\\Adminify_Pro::MIN_FREE_VERSION' );
	}

	/**
	 * Ask for Pro to be updated too; Free 5 already migrated the settings, so no backup step.
	 *
	 * @return void
	 */
	public static function outdated_notice() {
		if ( ! self::is_outdated() || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%1$s</p><p><a href="%2$s" class="button-primary">%3$s</a></p></div>',
			wp_kses_post( __( '<b>Adminify Pro features are paused.</b> Adminify is on version 5, but Adminify Pro is still on version 4. Update Adminify Pro to turn Pro features back on. Your settings are already moved over.', 'adminify' ) ),
			esc_url( self_admin_url( 'plugins.php?plugin_status=upgrade' ) ),
			esc_html__( 'See Update', 'adminify' )
		);
	}
}
