<?php
/**
 * Active Plugins First module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\ActivePluginsFirst
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\ActivePluginsFirst;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Active Plugins First: active plugins at the top of the Plugins screen, each group alphabetical.
 * Only the drawn table is reordered, and a list sorted by a column is left as asked.
 */
class ActivePluginsFirst extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Fires on the site's and the network's Plugins screen alike.
		add_action( 'load-plugins.php', array( $this, 'load' ) );
	}

	/**
	 * Sort only for someone who may manage plugins on this screen, as core checks it
	 * (any role given the capability; on multisite, the network's own).
	 *
	 * @return void
	 */
	public function load(): void {
		if ( current_user_can( is_network_admin() ? 'manage_network_plugins' : 'activate_plugins' ) ) {
			add_action( 'pre_current_active_plugins', array( $this, 'sort' ) );
		}
	}

	/**
	 * Active plugins first, in the table about to be drawn.
	 *
	 * @return void
	 */
	public function sort(): void {
		global $wp_list_table, $plugins, $status, $page;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the list's own sort, read.
		if ( ! is_object( $wp_list_table ) || empty( $wp_list_table->items ) || isset( $_GET['orderby'] ) ) {
			return;
		}

		$whole    = isset( $plugins[ $status ] ) ? (array) $plugins[ $status ] : array();
		$per_page = (int) $wp_list_table->get_pagination_arg( 'per_page' );

		// One page holds them all: the page, reordered.
		if ( ! $per_page || count( $whole ) <= $per_page ) {
			$wp_list_table->items = $this->active_first( (array) $wp_list_table->items );
			return;
		}

		// Re-sort the whole list by name (as _order_callback), active first, then cut this page.
		uasort(
			$whole,
			static function ( $a, $b ) {
				return strcasecmp( (string) ( $a['Name'] ?? '' ), (string) ( $b['Name'] ?? '' ) );
			}
		);

		$wp_list_table->items = array();
		foreach ( array_slice( $this->active_first( $whole ), ( max( 1, (int) $page ) - 1 ) * $per_page, $per_page, true ) as $file => $data ) {
			// Translated headers, as the list table gives its own page; extra keys (update info) kept.
			$path                          = WP_PLUGIN_DIR . '/' . $file;
			$wp_list_table->items[ $file ] = is_file( $path ) ? array_merge( $data, get_plugin_data( $path, false, true ) ) : $data;
		}
	}

	/**
	 * @param array<string, array> $items Plugin file => data, in order.
	 * @return array<string, array> The active ones first, each group in its order.
	 */
	private function active_first( array $items ): array {
		$network = is_network_admin();
		$active  = array();
		$rest    = array();
		foreach ( $items as $file => $plugin ) {
			if ( $network ? is_plugin_active_for_network( $file ) : is_plugin_active( $file ) ) {
				$active[ $file ] = $plugin;
			} else {
				$rest[ $file ] = $plugin;
			}
		}

		// Keys are plugin files, never numeric: + keeps every one, in this order.
		return $active + $rest;
	}
}
