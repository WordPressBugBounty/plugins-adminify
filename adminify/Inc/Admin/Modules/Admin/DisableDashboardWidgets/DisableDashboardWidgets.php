<?php
/**
 * Disable Dashboard Widgets module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\DisableDashboardWidgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\DisableDashboardWidgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Disable Dashboard Widgets: hide the Dashboard widgets you tick.
 * Widgets exist only once built, so the panel builds them live and each Dashboard visit caches them.
 */
class DisableDashboardWidgets extends BaseModule {

	/** id|context => title of every widget the Dashboard last built. */
	const CACHE_OPTION = 'pxlbsadminify_dashboard_widgets';

	/** Core notices about an outdated browser or PHP stay, whatever is ticked. */
	const KEEP = array( 'dashboard_browser_nag', 'dashboard_php_nag' );

	/**
	 * {@inheritDoc}
	 *
	 * Key => default; the default's type is the field's type, and undeclared keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			// 'id|context' entries, e.g. 'dashboard_activity|normal'. Keep in step
			// with dev/admin/settings/modules/admin/disable-dashboard-widgets/index.tsx.
			'widgets' => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * The Dashboard's widgets built now, over those last recorded; slug is 'id|context'.
	 */
	public function settings_options(): array {
		$widgets = array();

		foreach ( array_merge( (array) get_option( self::CACHE_OPTION, array() ), $this->live_widgets() ) as $slug => $label ) {
			$widgets[] = array(
				'slug'  => (string) $slug,
				'label' => (string) $label,
			);
		}

		return array( SettingsOptions::CUSTOM => array( 'dashboardWidgets' => $widgets ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is switched on.
	 */
	public function boot(): void {
		// Late, so widgets other plugins add on the default priority exist.
		add_action( 'wp_dashboard_setup', array( $this, 'remember_widgets' ), 999 );
		add_action( 'wp_dashboard_setup', array( $this, 'remove_widgets' ), 1000 );
	}

	/**
	 * Record the widgets this Dashboard built, before any are removed.
	 *
	 * @return void
	 */
	public function remember_widgets() {
		// Only a real Dashboard visit; live_widgets() outside wp-admin misses some.
		if ( ! is_admin() ) {
			return;
		}

		$widgets = $this->collect_widgets();

		// Written only when it changed, not on every Dashboard visit.
		if ( get_option( self::CACHE_OPTION ) !== $widgets ) {
			update_option( self::CACHE_OPTION, $widgets, false );
		}
	}

	/**
	 * Build the Dashboard's widgets now, the way v4 did, so the panel lists
	 * them without a Dashboard visit.
	 *
	 * @return array<string, string> id|context => title.
	 */
	private function live_widgets() {
		// A REST request loads none of wp-admin; the Dashboard and the plugins
		// adding to it expect the whole admin API (wp_check_php_version() and more).
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		require_once ABSPATH . 'wp-admin/includes/dashboard.php';

		$widgets = array();
		// Same priority as remember_widgets(): before remove_widgets() takes the ticked ones out.
		$collect = function () use ( &$widgets ) {
			$widgets = $this->collect_widgets();
		};

		add_action( 'wp_dashboard_setup', $collect, 999 );
		try {
			set_current_screen( 'dashboard' );
			wp_dashboard_setup();
		} catch ( \Throwable $error ) {
			// Another plugin's box threw: the panel lists the cached widgets instead.
			unset( $error );
		} finally {
			remove_action( 'wp_dashboard_setup', $collect, 999 );
		}

		return $widgets;
	}

	/**
	 * The widgets the Dashboard has built so far.
	 *
	 * @return array<string, string> id|context => title.
	 */
	private function collect_widgets() {
		global $wp_meta_boxes;

		$widgets = array();

		foreach ( (array) ( $wp_meta_boxes['dashboard'] ?? array() ) as $context => $priorities ) {
			foreach ( (array) $priorities as $boxes ) {
				foreach ( (array) $boxes as $id => $box ) {
					if ( ! $box || in_array( $id, self::KEEP, true ) ) {
						continue;
					}
					$widgets[ $id . '|' . $context ] = wp_strip_all_tags( (string) ( $box['title'] ?? $id ) );
				}
			}
		}

		return $widgets;
	}

	/**
	 * Remove the ticked widgets.
	 *
	 * @return void
	 */
	public function remove_widgets() {
		foreach ( (array) $this->settings()['widgets'] as $entry ) {
			[$id, $context] = array_pad( explode( '|', (string) $entry, 2 ), 2, '' );

			if ( '' === $id || in_array( $id, self::KEEP, true ) ) {
				continue;
			}

			remove_meta_box( $id, 'dashboard', $context );
		}
	}
}
