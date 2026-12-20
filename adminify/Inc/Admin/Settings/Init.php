<?php
/**
 * The v5 settings panel page and its assets.
 *
 * @package PXLBSAdminify\Inc\Admin\Settings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Settings;

use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\IconPicker;
use PXLBSAdminify\Inc\Admin\Shared\UploadTypeHint;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;
use PXLBSAdminify\Inc\Admin\API\Services\AddonCatalog;
use PXLBSAdminify\Inc\Helpers\Utils;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The v5 settings panel: owns the "wp-adminify-settings" page and the adminify/v2 REST namespace.
 */
class Init {

	/** Top-level menu slug — every submenu, Freemius menu and deep link uses it. */
	const SLUG = 'wp-adminify-settings';

	/** Screen id of the v5 page. */
	const SCREEN_ID = 'toplevel_page_' . self::SLUG;

	/** Entry source path — the key this panel's bundle has in the manifest. */
	const ENTRY = 'dev/admin/settings/main.tsx';

	/** Freemius plan ids for product 7829, for sites Freemius can't sync plans on (not opted in). */
	const PLAN_IDS = array(
		'personal' => '14265',
		'business' => '14266',
		'agency'   => '14267',
	);

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// The menu is registered in MenuManager; the adminify/v2 routes in Admin::register_routes().
		add_action( 'in_admin_header', array( $this, 'suppress_admin_notices' ), PHP_INT_MAX );
	}

	/**
	 * The v5 panel renders its own status messaging, so third-party notices are
	 * dropped here rather than left to stack above the app.
	 */
	public function suppress_admin_notices() {
		$screen = get_current_screen();
		if ( ! $screen || self::SCREEN_ID !== $screen->id ) {
			return;
		}

		$this->drop_admin_notices();
	}

	/** Also run on the UI Builder screen. */
	public function drop_admin_notices() {
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
		remove_all_actions( 'user_admin_notices' );
		remove_all_actions( 'network_admin_notices' );
	}

	public function render_page() {
		?>
		<div id="pxlbsadminify-root"></div>
		<?php
	}

	public function enqueue_assets() {
		$this->enqueue_entry( self::ENTRY, 'PXLBSAdminifySettings', 'pxlbsadminify-settings' );
	}

	/**
	 * A panel entry with the panel's boot data: this app, or UI Builder's on its own page.
	 *
	 * @param string $source Entry source, as in the Vite manifest.
	 * @param string $global The window global its boot data is printed as.
	 * @param string $handle Stylesheet handle.
	 * @return void
	 */
	public function enqueue_entry( string $source, string $global, string $handle ): void {
		$entry = ViteManifest::entry( $source );
		if ( ! $entry ) {
			return;
		}

		$base = ViteManifest::base_url();

		UploadTypeHint::defer();

		// Media pickers in the drawers (watermark image, …) open wp.media.
		wp_enqueue_media();

		// WordPress's code editor, for the shared CodeField.
		wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		Utils::editor_scripts_to_footer();

		// Fonts the shared icon picker draws with (Dashicons, Simple Line Icons).
		IconPicker::enqueue_fonts();

		ViteManifest::enqueue_styles( $handle, $entry );

		$user = wp_get_current_user();
		// Common fields from the shared helper, the panel's own on top.
		$boot = Boot::common();

		// Ship the catalog inline so the module browser can paint on first
		// render instead of waiting on GET /modules.
		$boot += ModulesManager::instance()->localized_data();

		// Freemius checkout params, read from the Freemius instance rather than duplicated here.
		$fs               = function_exists( 'jltwp_adminify' ) ? jltwp_adminify() : null;
		$boot['checkout'] = array(
			'plugin_id'  => $fs ? (string) $fs->get_id() : '',
			'public_key' => $fs ? $fs->get_public_key() : '',
			'title'      => 'WP Adminify',
			'email'      => $user->user_email,
			// name => plan_id, so each tile's Buy-now can preselect its plan.
			'plans'      => $this->checkout_plan_map( $fs ),
		);

		// The header logo (branding, isAgency) comes with Boot::common(), for every entry.

		// So the Elementor white label screen can say when there is no
		// Elementor to dress. Its own fields save either way.
		$boot['hasElementor'] = did_action( 'elementor/loaded' ) > 0;

		// Add-ons that are active, so a module that fronts one (MODULE_ADDONS in
		// registry.ts) can send its gear to the add-on's screen.
		$boot['activeAddons'] = AddonCatalog::active_slugs();

		// The mark before the icon picker's title, white label aware.
		$boot['iconPickerLogo'] = IconPicker::logo_url();
		// The logo a UI Builder theme has until it is given one; none under white label.
		$boot['wordmark'] = IconPicker::wordmark();

		add_action(
			'admin_print_footer_scripts',
			function () use ( $base, $entry, $boot, $global ) {
				Boot::print_entry( $global, $boot, $base . $entry['js'] );
			}
		);
	}

	/**
	 * Freemius plan name => plan id, so the Free vs Pro tiles preselect a plan; cached for 12h.
	 *
	 * @param object|null $fs Freemius instance.
	 * @return array
	 */
	private function checkout_plan_map( $fs ) {
		if ( ! $fs || ! $fs->is_registered() ) {
			return self::PLAN_IDS;
		}
		$cached = get_transient( 'pxlbsadminify_checkout_plans' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$map = array();
		try {
			$ref = new \ReflectionMethod( $fs, '_sync_plans' );
			// Needed below PHP 8.1 only; a no-op after, and deprecated in 8.5.
			if ( PHP_VERSION_ID < 80100 ) {
				$ref->setAccessible( true );
			}
			$plans = $ref->invoke( $fs );
			foreach ( (array) $plans as $plan ) {
				if ( ! empty( $plan->name ) && ! empty( $plan->id ) ) {
					$map[ $plan->name ] = (string) $plan->id;
				}
			}
		} catch ( \Throwable $e ) {
			$map = array();
		}
		if ( ! $map ) {
			return self::PLAN_IDS;
		}
		set_transient( 'pxlbsadminify_checkout_plans', $map, 12 * HOUR_IN_SECONDS );
		return $map;
	}
}
