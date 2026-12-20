<?php
/**
 * The UI Builder screen: the Admin UI Builder module's settings.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\Init as SettingsPanel;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\UiBuilder;

/**
 * A page of its own under the Adminify menu, so it exists only while the
 * module is on. It mounts its own entry (dev/admin/modules/admin-ui-builder/editor).
 */
trait UiBuilderPage {

	/**
	 * The screen's entry in the Adminify menu.
	 *
	 * @param array<string, array<string, mixed>> $items The band so far.
	 * @return array<string, array<string, mixed>>
	 */
	public function ui_builder_menu_item( $items ) {
		$items['ui-builder'] = array(
			'title'    => esc_html__( 'UI Builder', 'adminify' ),
			'slug'     => UiBuilder::SLUG,
			'callback' => array( SettingsPanel::instance(), 'render_page' ),
			'position' => 1,
		);

		return $items;
	}

	/**
	 * The builder's bundle, on this screen only.
	 *
	 * @param string               $hook The page hook.
	 * @param array<string, mixed> $item The menu entry it was registered from.
	 * @return void
	 */
	public function bind_ui_builder_assets( $hook, array $item ): void {
		if ( UiBuilder::SLUG !== ( isset( $item['slug'] ) ? $item['slug'] : '' ) ) {
			return;
		}

		add_action(
			'load-' . $hook,
			static function () {
				$panel = SettingsPanel::instance();
				add_action( 'admin_head', array( self::class, 'print_builder_guard' ) );
				// The panel's boot data (catalog, checkout, logos) under the builder's own global.
				add_action(
					'admin_enqueue_scripts',
					static function () use ( $panel ) {
						$panel->enqueue_entry( UiBuilder::ENTRY, 'PXLBSAdminifyUiBuilder', 'pxlbsadminify-ui-builder' );
					}
				);
				// The canvas draws the Dashboard's boxes, which this stylesheet is written for.
				add_action(
					'admin_enqueue_scripts',
					static function () {
						wp_enqueue_style( 'dashboard' );
						wp_enqueue_style( 'site-health' );
					}
				);
				add_action( 'in_admin_header', array( $panel, 'drop_admin_notices' ), PHP_INT_MAX );
			}
		);
	}

	/**
	 * Hide the admin chrome on the builder's hash route from the first paint, before React loads.
	 * In the head and inline on purpose: the menu, toolbar and Admin UI Builder shell paint before the page body.
	 *
	 * @return void
	 */
	public static function print_builder_guard(): void {
		?>
		<style id="pxlbsadminify-builder-boot">
			html.pxlbsadminify-builder-route #adminmenumain,
			html.pxlbsadminify-builder-route #wpadminbar,
			html.pxlbsadminify-builder-route #wpfooter,
			html.pxlbsadminify-builder-route #pxlbsadminify-admin-theme {
				display: none !important;
			}
			html.pxlbsadminify-builder-route body #wpcontent,
			html.pxlbsadminify-builder-route body #wpbody-content {
				margin: 0 !important;
				padding: 0 !important;
			}
		</style>
		<script id="pxlbsadminify-builder-boot-js">
			( function () {
				var root = document.documentElement;
				var mark = function () {
					root.classList.toggle(
						'pxlbsadminify-builder-route',
						// The full-screen builder: a UI Builder theme. Its list is an ordinary screen.
						/^#\/ui-builder\/\d+/.test( window.location.hash )
					);
				};
				mark();
				window.addEventListener( 'hashchange', mark );
			}() );
		</script>
		<?php
	}
}
