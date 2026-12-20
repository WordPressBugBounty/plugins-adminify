<?php
/**
 * Post Types Order module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns\Assets;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns\Ordering;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns\Sites;

/**
 * Drag-and-drop ordering of list tables, stored in menu_order.
 * Posts and pages are free; other post types and sortable taxonomies are Pro.
 */
class PostTypesOrder extends BaseModule {

	use Assets;
	use Ordering;
	use Sites;

	/**
	 * The resolved settings the Concerns read — `pto_posts`, `pto_media`. Set in start().
	 *
	 * @var array
	 */
	public $options = array();

	/**
	 * {@inheritDoc}
	 *
	 * The v4 defaults: pages sortable, media not.
	 */
	public function settings_defaults(): array {
		return array(
			'post_types' => array( 'page' ),
			'media'      => false,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Taxonomies are listed for the locked Pro field the panel draws.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES, SettingsOptions::TAXONOMIES );
	}

	/**
	 * {@inheritDoc}
	 * Hooks wait for `init` so the Pro half, booted just after, has added its taxonomies filter.
	 */
	public function boot(): void {
		add_action( 'init', array( $this, 'start' ) );
	}

	/**
	 * Resolve the settings, then register the ordering hooks — the query ones
	 * everywhere, the dragging ones only in wp-admin.
	 *
	 * @return void
	 */
	public function start() {
		$settings = $this->settings();

		$this->options = array(
			'pto_posts' => $this->chosen_post_types(),
			'pto_media' => ! empty( $settings['media'] ),
		);

		// Everywhere: the stored order is what queries return, front end included.
		add_action( 'pre_get_posts', array( $this, 'pto_pre_get_posts' ) );

		add_filter( 'get_previous_post_where', array( $this, 'pto_previous_post_where' ) );
		add_filter( 'get_previous_post_sort', array( $this, 'pto_previous_post_sort' ) );
		add_filter( 'get_next_post_where', array( $this, 'pto_next_post_where' ) );
		add_filter( 'get_next_post_sort', array( $this, 'pto_next_post_sort' ) );

		// Taxonomy ordering is Pro: PostTypesOrderPro.

		// reorder sites
		if ( function_exists( 'is_multisite' ) && is_multisite() && $this->reorders_sites() ) {
			// call from 'get_sites'
			add_filter( 'sites_clauses', array( $this, 'pto_sites_clauses' ), 10, 1 );

			// adminbar sites reorder
			add_filter( 'get_blogs_of_user', array( $this, 'pto_get_blogs_of_user' ), 10, 3 );
		}

		if ( is_admin() ) {
			$this->start_admin();
		}
	}

	/**
	 * The dragging itself: the list screens, their script and the AJAX saves.
	 * wp-admin only — admin-ajax.php counts, so the saves are covered.
	 *
	 * @return void
	 */
	private function start_admin() {
		// Only the list screens renumber menu_order — see refresh_screen().
		add_action( 'load-edit.php', array( $this, 'refresh_screen' ) );
		add_action( 'load-upload.php', array( $this, 'refresh_screen' ) );

		add_action( 'admin_init', array( $this, 'pto_load_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'pto_css' ), 99 );

		// sortable ajax action
		add_action( 'wp_ajax_pxlbsadminify_update_post_types_order', array( $this, 'pto_update_order' ) );

		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			add_action( 'wp_ajax_pxlbsadminify_update_post_types_order_sites', array( $this, 'pto_update_sites' ) );

			if ( $this->reorders_sites() ) {
				add_action( 'admin_init', array( $this, 'pto_refresh_network' ) );
			}
		}
	}

	/**
	 * Whether this request may reorder the network's sites — not while sites
	 * are being deleted.
	 *
	 * @return bool
	 */
	private function reorders_sites(): bool {
		$query = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';

		return 'action=deleteblog' !== $query && 'action=allblogs' !== $query;
	}

}
