<?php
/**
 * UI Builder.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\Transfer\UiBuilderMigration;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard;

if ( ! defined( 'PXLBSADMINIFY_UI_BUILDER_API' ) ) {
	/** Version of the widget API, for add-ons to check before they register. */
	define( 'PXLBSADMINIFY_UI_BUILDER_API', 1 );
}

/**
 * UI Builder: wp-admin themes per user or role, built on the Admin UI Builder module.
 * Wiring only: post type and first-run migration; see ThemeRepository, Resolver and Runtime/.
 */
final class UiBuilder {

	/** Admin page slug; the Admin UI Builder module registers the page. */
	const SLUG = 'adminify-ui-builder';

	/** The builder's own entry, as in the Vite manifest. */
	const ENTRY = 'dev/admin/modules/admin-ui-builder/editor/index.tsx';

	/**
	 * @var UiBuilder|null
	 */
	private static $instance = null;

	/**
	 * The one instance; the constructor adds hooks. AdminUiBuilderModule::boot() calls it, so only while the module is on.
	 *
	 * @return UiBuilder
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Adds the hooks.
	 */
	private function __construct() {
		// REST and cron need the post type too, so this is not behind is_admin().
		add_action( 'init', array( ThemeRepository::class, 'register_post_type' ) );

		// A theme post can be removed outside the repository (multisite user
		// deletion, plugins, WP-CLI), so the index follows the post, not the REST route.
		add_action( 'deleted_post', array( ThemeRepository::class, 'forget' ), 10, 2 );
		add_action( 'trashed_post', array( ThemeRepository::class, 'forget_trashed' ) );

		// Drop the compiled row's cache on any theme state change. delete_post, not theme_deleted:
		// the post still has the version naming the entry, and outside deletes are covered.
		add_action( 'pxlbsadminify_module/admin/admin_ui_builder/theme_published', array( Compiler::class, 'forget' ) );
		add_action( 'pxlbsadminify_module/admin/admin_ui_builder/theme_saved', array( Compiler::class, 'forget' ) );
		add_action( 'delete_post', array( Compiler::class, 'forget' ) );

		// Notes what boxes the Dashboard is built with, so the builder can offer
		// the ones a plugin only registers on that screen.
		WpDashboard::boot();

		if ( is_admin() ) {
			// Added after the post type and before start_runtime (all init 10): themes exist before one is read.
			add_action( 'init', array( UiBuilderMigration::class, 'run' ) );
		}

		/**
		 * Fires once UI Builder has added its hooks.
		 *
		 * @since 5.0.0
		 *
		 * @param UiBuilder $ui_builder This instance.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/loaded', $this );
	}

	/**
	 * Apply the signed-in user's theme to this wp-admin request.
	 * Called by AdminUiBuilderModule::boot() on init, so it runs only while the module is on.
	 *
	 * @return void
	 */
	public static function start_runtime(): void {
		self::instance();

		/**
		 * Fires before the runtime is booted; Pro's Desktop Mode starts here, so a
		 * screen in one of its windows says so to what the runtime announces.
		 *
		 * @since 5.0.0
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/before_runtime' );

		// A preview lasts as long as its tab does, not one screen.
		add_action( 'admin_head', array( Preview::class, 'carry' ), 0 );
		// So WordPress's own tidying of the address bar drops it too.
		add_filter(
			'removable_query_args',
			static function ( $args ) {
				$args[] = Preview::EXIT;

				return $args;
			}
		);

		// Network admin uses the main site's theme.
		if ( is_user_admin() ) {
			return;
		}

		// The builder's Preview: this request in a theme's draft,
		// whoever it is assigned to (Preview.php).
		$previewed = Preview::theme_id() ? Preview::compiled( Preview::theme_id() ) : null;

		if ( $previewed ) {
			Runtime\Runtime::start( $previewed );
			Preview::announce();
		} elseif ( Resolver::theme_id() ) {
			Runtime\Runtime::boot( Resolver::theme_id() );
		}
	}

	/**
	 * The UI Builder screen, or one theme open in it.
	 *
	 * @param int $theme_id Theme to open; 0 for the list.
	 * @return string
	 */
	public static function url( $theme_id = 0 ) {
		return admin_url( 'admin.php?page=' . self::SLUG . '#/ui-builder' . ( $theme_id ? '/' . (int) $theme_id : '' ) );
	}
}
