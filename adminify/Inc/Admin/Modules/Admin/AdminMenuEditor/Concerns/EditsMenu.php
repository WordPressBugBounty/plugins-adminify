<?php
/**
 * Applying the edited menu.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services\AdminMenu;
use PXLBSAdminify\Inc\Admin\Shared\IconPicker;

/**
 * Rewrites the global $menu / $submenu from the edited list just before wp-admin prints them.
 * Entries added since keep their place after their predecessor; Pro items come in through filters.
 */
trait EditsMenu {

	/**
	 * What this trait needs from the class that composes it.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function settings(): array;

	/**
	 * Rebuild $menu and $submenu from the edited menu.
	 *
	 * @param string $parent_file Passed through.
	 * @return string
	 */
	public function apply_menu( $parent_file ) {
		global $menu, $submenu;

		$entries = (array) $this->settings()['menu'];

		if ( ! $entries || ! is_array( $menu ) || ( is_multisite() && is_network_admin() ) ) {
			return $parent_file;
		}

		if ( ! is_array( $submenu ) ) {
			$submenu = array();
		}

		$by_id = array();
		foreach ( $entries as $entry ) {
			$by_id[ $entry['id'] ] = $entry;
		}

		$live = array();
		foreach ( $menu as $item ) {
			// A row another plugin left as a non-array would break edit_item()'s type.
			if ( is_array( $item ) && ! empty( $item[2] ) ) {
				$live[ (string) $item[2] ] = $item;
			}
		}

		$new_menu    = array();
		$new_submenu = array();

		foreach ( self::merge_order( array_keys( $by_id ), array_keys( $live ) ) as $id ) {
			$entry = $by_id[ $id ] ?? null;

			if ( isset( $live[ $id ] ) ) {
				$item = $live[ $id ];

				// WordPress's own separators stay as they are unless hidden.
				if ( false !== strpos( (string) ( $item[4] ?? '' ), 'wp-menu-separator' ) ) {
					if ( ! $entry || ! $this->is_hidden( $entry ) ) {
						$new_menu[] = $item;
					}
					continue;
				}

				if ( $entry && $this->is_hidden( $entry ) ) {
					continue;
				}

				$children = $submenu[ $id ] ?? array();
				$item     = $entry ? $this->edit_item( $item, $entry ) : $item;
				if ( $entry ) {
					$children = is_array( $children ) ? $children : array();
					$added    = $this->edit_submenu( $children, $entry );
					if ( ! $children && $added ) {
						// As add_submenu_page(): WordPress links a parent to its first child, so its own page goes first.
						$added = $this->edit_submenu( array( array_slice( $item, 0, 4 ) ), $entry );
					}
					$children = $added;
				}

				$new_menu[] = $item;
				if ( $children ) {
					$new_submenu[ (string) $item[2] ] = $children;
				}
			} elseif ( $entry && ! $this->is_hidden( $entry ) ) {
				if ( 'separator' === $entry['type'] ) {
					$row = apply_filters( 'pxlbsadminify_module/admin/admin_menu_editor/separator', null, $entry );
				} elseif ( ! empty( $entry['custom'] ) ) {
					$row = apply_filters( 'pxlbsadminify_module/admin/admin_menu_editor/custom_item', null, $entry );
				} else {
					// Registered once, not any more.
					continue;
				}

				if ( ! is_array( $row ) ) {
					continue;
				}
				if ( 'separator' !== $entry['type'] && '' === $entry['url'] ) {
					$this->enqueue();
				}
				$new_menu[] = $row;

				$children = $this->edit_submenu( array(), $entry );
				if ( $children && ! empty( $row[2] ) ) {
					$new_submenu[ (string) $row[2] ] = $children;
				}
			} else {
				continue;
			}

			if ( $entry && ! empty( $entry['separator_below'] ) ) {
				$row = apply_filters( 'pxlbsadminify_module/admin/admin_menu_editor/separator', null, array( 'id' => $id . '-separator-below' ) );
				if ( is_array( $row ) ) {
					$new_menu[] = $row;
				}
			}
		}

		$menu    = $new_menu;
		$submenu = $new_submenu + array_diff_key( $submenu, $live );

		return $parent_file;
	}

	/**
	 * A top-level entry with the editor's changes.
	 *
	 * @param array $item  $menu row.
	 * @param array $entry Edited entry.
	 * @return array
	 */
	private function edit_item( array $item, array $entry ): array {
		if ( '' !== $entry['name'] ) {
			// Keep WordPress's count bubble (updates, comments awaiting).
			$item[0] = esc_html( $entry['name'] ) . self::counts( $item[0] ?? '' );
		}

		if ( '' !== $entry['url'] ) {
			$item[2] = $entry['url'];
		}

		if ( '' !== $entry['icon'] ) {
			$item[6] = IconPicker::menu_icon( $entry['icon'] );
		}

		if ( ! empty( $entry['new_window'] ) ) {
			$item[4] = trim( ( $item[4] ?? '' ) . ' ' . AdminMenu::NEW_WINDOW_CLASS );
			$this->enqueue();
		}

		return $item;
	}

	/**
	 * A submenu with the editor's order and changes.
	 *
	 * @param array $children $submenu rows for this parent.
	 * @param array $entry    Edited parent entry.
	 * @return array
	 */
	private function edit_submenu( array $children, array $entry ): array {
		$edits = array();
		foreach ( (array) $entry['submenu'] as $child ) {
			$edits[ $child['id'] ] = $child;
		}

		$live = array();
		foreach ( $children as $child ) {
			if ( ! empty( $child[2] ) ) {
				$live[ (string) $child[2] ] = $child;
			}
		}

		$rows = array();
		foreach ( self::merge_order( array_keys( $edits ), array_keys( $live ) ) as $id ) {
			$edit = $edits[ $id ] ?? null;

			if ( $edit && $this->is_hidden( $edit ) ) {
				continue;
			}

			if ( isset( $live[ $id ] ) ) {
				$row = $live[ $id ];
			} elseif ( $edit && ! empty( $edit['custom'] ) ) {
				$row = apply_filters( 'pxlbsadminify_module/admin/admin_menu_editor/custom_subitem', null, $edit, $entry );
				if ( ! is_array( $row ) ) {
					continue;
				}
				if ( '' === $edit['url'] ) {
					$this->enqueue();
				}
			} else {
				continue;
			}

			if ( $edit ) {
				if ( '' !== $edit['name'] ) {
					$row[0] = esc_html( $edit['name'] ) . self::counts( $row[0] ?? '' );
				}
				if ( '' !== $edit['url'] ) {
					$row[2] = $edit['url'];
				}
				if ( ! empty( $edit['new_window'] ) ) {
					// Index 4 is the submenu item's class list.
					$row[4] = trim( ( $row[4] ?? '' ) . ' ' . AdminMenu::NEW_WINDOW_CLASS );
					$this->enqueue();
				}
			}

			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Whether an entry is hidden from the signed-in user, outright or by role (per-user rules are Pro).
	 *
	 * @param array $entry Edited entry.
	 * @return bool
	 */
	private function is_hidden( array $entry ): bool {
		if ( ! empty( $entry['hidden'] ) ) {
			return true;
		}

		$rules = (array) ( $entry['hidden_for'] ?? array() );
		if ( ! $rules ) {
			return false;
		}

		$user = wp_get_current_user();
		if ( array_intersect( (array) $user->roles, $rules ) ) {
			return true;
		}

		return (bool) apply_filters( 'pxlbsadminify_module/admin/admin_menu_editor/hidden_for_user', false, $rules, $user );
	}

	/**
	 * The edited order, with entries WordPress added since slotted in after their predecessor.
	 * Matches mergeOrder() in the panel's menu.ts, so the drawer shows what the menu becomes.
	 *
	 * @param string[] $saved Ids in the edited order.
	 * @param string[] $live  Ids WordPress registers, in its order.
	 * @return string[]
	 */
	public static function merge_order( array $saved, array $live ): array {
		$order = array_values( $saved );
		$prev  = null;

		foreach ( $live as $id ) {
			if ( false !== array_search( $id, $order, true ) ) {
				$prev = $id;
				continue;
			}
			$index = null === $prev ? 0 : (int) array_search( $prev, $order, true ) + 1;
			array_splice( $order, $index, 0, array( $id ) );
			$prev = $id;
		}

		return $order;
	}

	/**
	 * The count bubbles in a menu title ("Plugins <span class="update-plugins">…"),
	 * so a renamed item keeps them.
	 *
	 * @param string $title Menu title as registered.
	 * @return string
	 */
	private static function counts( $title ): string {
		// From the first <span> on: bubbles nest spans, so a pattern would cut
		// one in half.
		$at = strpos( (string) $title, '<span' );

		return false === $at ? '' : ' ' . substr( (string) $title, $at );
	}
}
