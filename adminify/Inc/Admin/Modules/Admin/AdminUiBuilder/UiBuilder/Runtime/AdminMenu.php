<?php
/**
 * The admin menu, per theme.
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

/**
 * Hides and reorders top-level `$menu` entries on `parent_file` at 950, after Admin Menu Editor's 900.
 * Dashboard and Adminify's page stay for admins; hiding is not access control (screens open by URL).
 */
final class AdminMenu {

	/**
	 * @var array<string, mixed> The compiled `menu`: hide, order.
	 */
	private $rules;

	/**
	 * @param array<string, mixed> $compiled The compiled theme.
	 */
	public function __construct( array $compiled ) {
		/**
		 * Filter a theme's admin menu rules for the signed-in user.
		 *
		 * @since 5.0.0
		 *
		 * @param array    $rules    `hide` and `order`: menu links as wp-admin prints them
		 *                           (`upload.php`, `edit.php?post_type=page`, `admin.php?page=x`).
		 * @param int      $theme_id The theme being applied.
		 * @param \WP_User $user     The signed-in user.
		 */
		$this->rules = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/menu_items', (array) $compiled['menu'], (int) $compiled['id'], wp_get_current_user() );

		if ( $this->rules['hide'] || $this->rules['order'] ) {
			add_filter( 'parent_file', array( $this, 'apply' ), 950 );
		}
	}

	/**
	 * Rewrite the globals. `parent_file` is only the moment; its value passes through.
	 *
	 * @param string $parent_file The current screen's parent file.
	 * @return string
	 */
	public function apply( $parent_file ) {
		global $menu, $submenu;

		if ( ! is_array( $menu ) ) {
			return $parent_file;
		}

		// Entries no rule can hide, by their own slug.
		$keep = array( 'index.php' );
		if ( current_user_can( 'manage_options' ) ) {
			$keep[] = MenuManager::SLUG;
		}

		$hide  = array_flip( (array) $this->rules['hide'] );
		$order = array_flip( (array) $this->rules['order'] );
		$first = array();
		$rest  = array();

		foreach ( $menu as $item ) {
			// A row another plugin left as a non-array would break link()'s type.
			if ( ! is_array( $item ) ) {
				continue;
			}
			$slug = (string) ( $item[2] ?? '' );
			$link = self::link( $item, (array) ( $submenu[ $slug ] ?? array() ) );

			if ( isset( $hide[ $link ] ) && ! in_array( $slug, $keep, true ) ) {
				unset( $submenu[ $slug ] );
				continue;
			}

			if ( isset( $order[ $link ] ) ) {
				$first[ $order[ $link ] ] = $item;
			} else {
				$rest[] = $item;
			}
		}

		ksort( $first );

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- the menu is edited in place, as Admin Menu Editor does.
		$menu = array_merge( $first, $rest );

		return $parent_file;
	}

	/**
	 * A top-level entry's id as the builder names it: its #adminmenu href, relative to wp-admin.
	 * As _wp_menu_output(): first submenu item, admin.php?page= for plugin pages, else the file.
	 *
	 * @param array<int, mixed>                $item  A `$menu` entry; its slug is at index 2.
	 * @param array<int, array<int, mixed>>    $items That entry's `$submenu` list, or none.
	 * @return string
	 */
	public static function link( array $item, array $items = array() ): string {
		$slug = (string) ( $item[2] ?? '' );

		if ( $items ) {
			$slug = (string) ( array_values( $items )[0][2] ?? '' );
			$hook = get_plugin_page_hook( $slug, (string) ( $item[2] ?? '' ) );
		} else {
			$hook = get_plugin_page_hook( $slug, 'admin.php' );
		}

		// A page slug may carry a query string; the file is what comes before it.
		$file = (string) strtok( $slug, '?' );

		$is_plugin_page = ! empty( $hook )
			|| ( 'index.php' !== $slug && '' !== $file && file_exists( WP_PLUGIN_DIR . '/' . $file ) && ! file_exists( ABSPATH . 'wp-admin/' . $file ) );

		return $is_plugin_page ? 'admin.php?page=' . $slug : $slug;
	}
}
