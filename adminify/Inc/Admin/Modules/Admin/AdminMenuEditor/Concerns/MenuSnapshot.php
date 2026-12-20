<?php
/**
 * A copy of WordPress's admin menu, for the panel.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\MenuManager;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services\AdminMenu;

/**
 * Copies WordPress's built menu to an option for the panel, since the REST-loaded drawer has none.
 * Only on the Adminify settings screen and only when it changed; other screens skip it.
 */
trait MenuSnapshot {

	/**
	 * The stored copy, or [] before an administrator has loaded an admin
	 * screen with the module on.
	 *
	 * @return array{menu?: array, submenu?: array}
	 */
	public static function snapshot(): array {
		return (array) get_option( AdminMenu::SNAPSHOT_OPTION, array() );
	}

	/**
	 * Copy the menu; only an administrator's menu is complete.
	 * Hooked on parent_file before apply_menu(), so the copy is WordPress's menu, not the edited one.
	 *
	 * @param string $parent_file Passed through.
	 * @return string
	 */
	public function capture_menu( $parent_file ) {
		global $menu, $submenu;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of which screen this is.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( MenuManager::SLUG !== $page || ! is_array( $menu ) || ! current_user_can( 'manage_options' ) || is_network_admin() ) {
			return $parent_file;
		}

		$copy = array(
			'menu'    => array(),
			'submenu' => array(),
		);

		foreach ( $menu as $item ) {
			if ( empty( $item[2] ) ) {
				continue;
			}
			$separator = isset( $item[4] ) && false !== strpos( (string) $item[4], 'wp-menu-separator' );

			$copy['menu'][] = array(
				'id'    => (string) $item[2],
				'type'  => $separator ? 'separator' : 'item',
				'title' => $separator ? '' : self::plain_title( $item[0] ?? '' ),
				'icon'  => isset( $item[6] ) ? (string) $item[6] : '',
			);

			if ( ! $separator && ! empty( $submenu[ $item[2] ] ) && is_array( $submenu[ $item[2] ] ) ) {
				foreach ( $submenu[ $item[2] ] as $sub ) {
					// Adminify's band rules are drawn, not pages: nothing to rename or hide.
					if ( ! empty( $sub[2] ) && 0 !== strpos( (string) $sub[2], MenuManager::SEPARATOR_SLUG ) ) {
						$copy['submenu'][ (string) $item[2] ][] = array(
							'id'    => (string) $sub[2],
							'title' => self::plain_title( $sub[0] ?? '' ),
						);
					}
				}
			}
		}

		if ( self::snapshot() !== $copy ) {
			update_option( AdminMenu::SNAPSHOT_OPTION, $copy, false );
		}

		return $parent_file;
	}

	/**
	 * A menu title without its count bubbles or markup; any other span (a menu's own wrapper) keeps its text.
	 *
	 * @param string $title Menu title as registered.
	 * @return string
	 */
	private static function plain_title( $title ): string {
		// Core's bubbles, two spans deep: <span class="update-plugins count-3"><span class="plugin-count">3</span></span>.
		$title = preg_replace( '#<span[^>]*class="[^"]*(?:update-plugins|awaiting-mod|menu-counter)[^"]*"[^>]*>.*?</span>\s*</span>#s', '', (string) $title );

		return trim( wp_strip_all_tags( (string) $title ) );
	}
}
