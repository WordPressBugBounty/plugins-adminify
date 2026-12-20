<?php
/**
 * The URLs Adminify links to.
 *
 * @package PXLBSAdminify\Inc\Helpers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Helpers;

use PXLBSAdminify\Inc\Admin\Settings\Init;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The URLs Adminify links out to, kept in one place so each is changed once.
 */
class NavigationHelper {

	/** The plugin's home page, e.g. the footer credit link. */
	const HOME_URL = 'https://wpadminify.com';

	/** Premium support goes to the contact form, free support to the .org forum. */
	const SUPPORT_URL_PRO  = self::HOME_URL . '/contact';
	const SUPPORT_URL_FREE = 'https://wordpress.org/support/plugin/adminify/#new-topic-0';

	/** Marketing site pages linked from the Plugins screen and the panel. */
	const PRICING_URL   = self::HOME_URL . '/pricing';
	const DOCS_ROOT			= self::HOME_URL . '/docs';
	const DOCS_URL      = self::DOCS_ROOT . '/adminify/getting-started/install-and-activate';
	const CHANGELOG_URL = self::HOME_URL . '/changelogs';
	const TUTORIALS_URL = 'https://www.youtube.com/playlist?list=PLqpMw0NsHXV-EKj9Xm1DMGa6FGniHHly8';
	const PRIVACY_URL   = self::HOME_URL . '/privacy-policy';

	/** Where the "Rate Now" notice sends the user. */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/adminify/reviews/';

	/** The v4.0 release notes, linked from that version's database-upgrade notice. */
	const V4_UPDATES_URL = self::HOME_URL . '/what-is-new-in-wp-adminify-v4-0/';

	/**
	 * The settings panel URL, using Settings\Init's slug so a rename cannot leave a dead link.
	 *
	 * @return string
	 */
	public static function settings_url(): string {
		return admin_url( 'admin.php?page=' . Init::SLUG );
	}

	/**
	 * The Freemius account screen, network-aware.
	 *
	 * @return string
	 */
	public static function account_url(): string {
		$page = 'admin.php?page=' . Init::SLUG . '-account';

		return is_network_admin() ? network_admin_url( $page ) : admin_url( $page );
	}

	/**
	 * Where "Support" sends the user.
	 *
	 * @return string
	 */
	public static function support_url(): string {
		$support_url = jltwp_adminify()->can_use_premium_code__premium_only()
			? self::SUPPORT_URL_PRO
			: self::SUPPORT_URL_FREE;

		/**
		 * Filter the support destination — white-labelled sites point it at
		 * their own help desk.
		 *
		 * @param string $support_url
		 */
		return apply_filters( 'pxlbsadminify_support_url', $support_url );
	}
}
