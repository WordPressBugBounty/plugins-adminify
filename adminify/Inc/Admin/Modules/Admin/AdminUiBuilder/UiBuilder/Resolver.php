<?php
/**
 * Which theme a user gets.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Picks a user's theme on the server: the fallback. Pro picks the user's or their role's first,
 * through the resolve_theme filter (AdminUiBuilderPro::theme_for()), so the index is built either way.
 */
final class Resolver {

	/**
	 * The signed-in user's theme, decided once per request — per site and
	 * user, so switch_to_blog() and switching users never answer for another.
	 *
	 * @var array<string, int> "{blog id}:{user id}" => theme id.
	 */
	private static $theme_ids = array();

	/**
	 * The theme a given user gets.
	 *
	 * @param \WP_User $user User.
	 * @return int Theme id, or 0 for none.
	 */
	public static function for_user( \WP_User $user ): int {
		$index = ThemeIndex::get();
		$id    = isset( $index['default'] ) ? (int) $index['default'] : 0;

		/**
		 * Filter which theme a user gets.
		 *
		 * @since 5.0.0
		 *
		 * @param int      $id   Theme id, or 0 for none.
		 * @param \WP_User $user The user.
		 */
		return (int) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/resolve_theme', $id, $user );
	}

	/**
	 * The signed-in user's theme.
	 *
	 * @return int Theme id, or 0 for none.
	 */
	public static function theme_id(): int {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) {
			return 0;
		}

		$key = get_current_blog_id() . ':' . $user->ID;
		if ( ! isset( self::$theme_ids[ $key ] ) ) {
			self::$theme_ids[ $key ] = self::for_user( $user );
		}

		return self::$theme_ids[ $key ];
	}
}
