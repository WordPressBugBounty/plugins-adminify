<?php
/**
 * Google PageSpeed module, ported from the Adminify Google PageSpeed add-on.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services\Store;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;

/**
 * Google PageSpeed reports on a screen of their own, every one kept in a history.
 */
class Pagespeed extends BaseModule {

	/** Submenu slug under the Adminify menu. */
	const SLUG = 'wp-adminify-pagespeed';

	/** Entry source path — the key this module's bundle has in the manifest. */
	const ENTRY = 'dev/admin/modules/pagespeed/index.tsx';

	/** Global the entry reads its boot data from. */
	const BOOT_GLOBAL = 'PXLBSAdminifyPagespeed';

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Google allows a few unkeyed requests, which is enough to try
			// this before signing up for a key.
			'api_key'  => '',
			// The device a report opens on; both are always tested.
			'strategy' => 'mobile',
			'locale'   => 'en',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'strategy' === $key ) {
			return 'desktop' === $value ? 'desktop' : 'mobile';
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function on_enable(): void {
		Store::install();
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		Store::install();

		add_filter( 'pxlbsadminify_admin_menu_module_items', array( $this, 'menu_item' ) );
		add_action( 'pxlbsadminify_admin_menu_page', array( $this, 'bind_assets' ), 10, 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		( new PagespeedController( $this ) )->register_routes();
	}

	/**
	 * This module's entry in the menu's "modules" band.
	 *
	 * @param array $items Entries collected so far.
	 * @return array
	 */
	public function menu_item( $items ) {
		$items['pagespeed'] = array(
			'title'    => $this->name(),
			'slug'     => self::SLUG,
			'callback' => array( $this, 'render_page' ),
			'position' => 13,
		);

		return $items;
	}

	/**
	 * Load this module's assets on its own screen and nowhere else.
	 *
	 * @param string $hook Page hook suffix MenuManager just registered.
	 * @param array  $item The menu item it registered.
	 * @return void
	 */
	public function bind_assets( $hook, array $item ): void {
		if ( self::SLUG !== ( $item['slug'] ?? '' ) ) {
			return;
		}

		add_action(
			'load-' . $hook,
			function () {
				add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			}
		);
	}

	/** The mount point index.tsx looks for. */
	public function render_page(): void {
		echo '<div id="pxlbsadminify-root"></div>';
	}

	/** Enqueue the built bundle and localize this module's boot data. */
	public function enqueue_assets(): void {
		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		ViteManifest::enqueue_styles( 'pxlbsadminify-pagespeed', $entry );

		$boot             = Boot::common();
		$boot['title']    = $this->name();
		$boot['moduleId'] = $this->id();
		$boot['homeUrl']  = home_url( '/' );

		$src = ViteManifest::base_url() . $entry['js'];

		add_action(
			'admin_print_footer_scripts',
			function () use ( $src, $boot ) {
				Boot::print_entry( self::BOOT_GLOBAL, $boot, $src );
			}
		);
	}
}
