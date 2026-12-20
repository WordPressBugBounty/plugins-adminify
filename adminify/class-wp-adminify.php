<?php
/**
 * Main free plugin class: loads the admin side, upgrades and Freemius hooks.
 *
 * @package PXLBSAdminify
 * @since 1.0.0
 */

namespace PXLBSAdminify;

use PXLBSAdminify\Libs\FreemiusHooks;
use PXLBSAdminify\Libs\PluginLinks;
use PXLBSAdminify\Inc\Admin\Admin;
use PXLBSAdminify\Inc\Admin\API\ResponseGuard;
use PXLBSAdminify\Inc\Classes\Pro_Upgrade;
use PXLBSAdminify\Inc\Classes\Upgrade;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_Adminify' ) ) {

	/**
	 * Main free plugin class.
	 */
	class WP_Adminify {

		const VERSION            = PXLBSADMINIFY_VER;
		private static $instance = null;

		private $was_active_before_update = false;

		public function __construct() {
			// Before anything can echo: an adminify/v2 request runs buffered so a
			// notice from any plugin cannot land in front of the JSON body.
			ResponseGuard::boot();

			add_action( 'plugins_loaded', array( $this, 'maybe_run_upgrades' ), -100 ); // This should run earlier
			add_action( 'plugins_loaded', array( $this, 'maybe_loaded_addons' ), -200 );
			// The Plugins-screen rows — action links and row meta — belong to
			// Libs\PluginLinks, which registers its own hooks.
			new PluginLinks();

			// Every Freemius SDK filter lives in Libs\FreemiusHooks.
			FreemiusHooks::register();

			// Freemius drops this plugin from `active_plugins` when it updates itself.
			add_filter( 'upgrader_pre_install', array( $this, 'pxlbsadminify_remember_active_state' ), 1, 2 );
			add_filter( 'upgrader_post_install', array( $this, 'pxlbsadminify_restore_active_state' ), 20, 3 );

			add_filter( 'admin_body_class', array( $this, 'pxlbsadminify_body_class' ), 99 );

			// Pro 4 beside Free 5: both must be on 5.
			add_action( 'admin_notices', array( '\PXLBSAdminify\Inc\Admin\Shared\Pro', 'outdated_notice' ) );
			add_action( 'network_admin_notices', array( '\PXLBSAdminify\Inc\Admin\Shared\Pro', 'outdated_notice' ) );


			// Load textdomain and include files on init for WP 6.7+ compatibility
			// Textdomain must be loaded before files that use translations
			// Priority order: 0=textdomain, 1=include files (registers options), 5=framework setup
			add_action( 'init', array( $this, 'pxlbsadminify_load_textdomain' ), 0 );
			add_action( 'init', array( $this, 'pxlbsadminify_include_files' ), 1 );

			// The wizard's redirects only matter in wp-admin, and only until it
			// is finished ('1') or skipped ('3') — states that never change
			// back. A skipped wizard can still be opened from the menu:
			// MenuManager registers that page itself.
			$wizard_state = get_option( 'pxlbsadminify_setup_wizard_ran' );
			if ( is_admin() && ! in_array( $wizard_state, array( '1', '3' ), true ) && apply_filters( 'pxlbsadminify_show_setup_wizard', true ) ) {
				new \PXLBSAdminify\Inc\Admin\SetupWizard\SetupWizard();
			}
		}



		/**
		 * Record whether this plugin was active when its own update starts.
		 *
		 * @param bool|\WP_Error $response   Install response.
		 * @param array          $hook_extra Extra arguments passed to hooked filters.
		 *
		 * @return bool|\WP_Error
		 */
		public function pxlbsadminify_remember_active_state( $response, $hook_extra ) {
			if ( ! empty( $hook_extra['plugin'] ) && PXLBSADMINIFY_BASE === $hook_extra['plugin'] ) {
				$this->was_active_before_update = in_array(
					PXLBSADMINIFY_BASE,
					(array) get_option( 'active_plugins', array() ),
					true
				);
			}

			return $response;
		}

		/**
		 * Put this plugin back into `active_plugins` after its own update.
		 *
		 * The Freemius SDK assumes the free and the premium build never run side by side,
		 * so FS_Plugin_Updater::_maybe_update_folder_name() rewrites our `active_plugins`
		 * entry to the premium basename once the free package is updated while Adminify Pro
		 * is installed - which silently deactivates this plugin. Both packages have to stay
		 * active here, so restore the entry the SDK removed.
		 *
		 * Network activations are unaffected: those live in `active_sitewide_plugins`, which
		 * the SDK handler never touches.
		 *
		 * @param bool|\WP_Error $response   Install response.
		 * @param array          $hook_extra Extra arguments passed to hooked filters.
		 * @param array          $result     Installation result data.
		 *
		 * @return bool|\WP_Error
		 */
		public function pxlbsadminify_restore_active_state( $response, $hook_extra, $result ) {
			if (
				empty( $hook_extra['plugin'] )
				|| PXLBSADMINIFY_BASE !== $hook_extra['plugin']
				|| ! $this->was_active_before_update
			) {
				return $response;
			}

			$active_plugins = (array) get_option( 'active_plugins', array() );

			if ( ! in_array( PXLBSADMINIFY_BASE, $active_plugins, true ) ) {
				$active_plugins[] = PXLBSADMINIFY_BASE;
				$active_plugins   = array_values( array_unique( $active_plugins ) );
				sort( $active_plugins );

				update_option( 'active_plugins', $active_plugins );
			}

			return $response;
		}

		/**
		 * Add Body Class
		 */
		public function pxlbsadminify_body_class( $classes ) {
			$classes .= ' wp-adminify ';
			if ( is_rtl() ) {
				$classes .= ' adminify-rtl ';
			}
			return $classes;
		}

		/**
		 * Addons Loaded Method
		 *
		 * @return void
		 */
		public function maybe_loaded_addons() {
			do_action( 'pxlbsadminify_plugin_loaded', self::get_instance() );
		}

		public function maybe_run_upgrades() {
			// An administrator's request only. This used to be `&&`, which let
			// every wp-admin request through — anonymous admin-ajax.php calls
			// included — so whoever happened to arrive first ran the upgrade.
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$upgrade = new Upgrade();

			if ( $upgrade->if_updates_available() ) {
				$upgrade->run_updates();
			}

			// The version is recorded before the v4 migration runs; until it finishes, try again.
			if ( ! get_option( \PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration::FLAG ) ) {
				add_action( 'init', array( '\PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration', 'run' ), 20 );
			}
		}

		public function pxlbsadminify_include_files() {
			Admin::instance();
		}


		public function pxlbsadminify_init() {
			// Backup for OLD Database
			$current_version = get_option( 'pxlbsadminify_version' );

			// Bail before touching the backup on an up-to-date install. It is no
			// longer autoloaded, so reading it unconditionally — as this used to —
			// would cost a query on every request, frontend included.
			if ( version_compare( $current_version, PXLBSADMINIFY_VER, '>=' ) ) {
				return;
			}

			if ( empty( get_option( 'pxlbsadminify_settings_backup' ) ) ) {
				// Never autoload: the backup is only read during an upgrade, so
				// autoloading it puts a second copy of every setting into memory
				// on every request.
				update_option( 'pxlbsadminify_settings_backup', get_option( 'pxlbsadminify_settings' ), false );
			} elseif ( function_exists( 'wp_set_option_autoload' ) ) {
				// Installs upgraded from before this change stored the backup
				// autoloaded. Normalise it once, on the same upgrade pass.
				wp_set_option_autoload( 'pxlbsadminify_settings_backup', false );
			}
		}


		/**
		 * Loads the text domain for localization.
		 *
		 * This function sets up the text domain for the WP Adminify plugin,
		 * allowing it to load translation files for the specified locale.
		 * It first attempts to load a custom translation file from the WordPress
		 * languages directory and then loads the default translation file from
		 * the plugin's languages directory.
		 *
		 * @return void
		 */
		public function pxlbsadminify_load_textdomain() {
			$locale = apply_filters( 'plugin_locale', determine_locale(), 'adminify' );

			load_textdomain( 'adminify', WP_LANG_DIR . '/adminify/adminify-' . $locale . '.mo' );
			// The bundled v5 file, then a translate.wordpress.org pack for what it lacks: the first loaded wins,
			// and WordPress alone would load only the pack, which predates v5's strings.
			load_textdomain( 'adminify', PXLBSADMINIFY_PATH . 'languages/adminify-' . $locale . '.mo' );
			load_textdomain( 'adminify', WP_LANG_DIR . '/plugins/adminify-' . $locale . '.mo' );
			// phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound -- retained for non-hosted / older-WP installs.
			load_plugin_textdomain( 'adminify', false, dirname( PXLBSADMINIFY_BASE ) . '/languages/' );
		}

		// Activation Hook
		public static function pxlbsadminify_activation_hook() {
			$current_adminify_version = get_option( 'pxlbsadminify_version', null );

			if ( get_option( 'pxlbsadminify_activation_time' ) === false ) {
				update_option( 'pxlbsadminify_activation_time', strtotime( 'now' ) );
			}

			if ( 'dismissed' === get_option( 'pxlbsadminify_plugin_update_info_notice', true ) ) {
				update_option( 'pxlbsadminify_plugin_update_info_notice', '' );
			}

			if ( is_null( $current_adminify_version ) ) {
				update_option( 'pxlbsadminify_version', self::VERSION );
			}

			// database upgrade logic here
			$old_data = get_option( 'pxlbsadminify_settings' );
			// Read only during an upgrade — keep it out of the autoload set.
			update_option( 'pxlbsadminify_settings_backup', $old_data, false );

			// v4 → v5: module toggles, module settings and white label move into
			// v5's storage, once. The backup above is taken first.
			\PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration::run();
		}

		// Deactivation Hook
		public static function pxlbsadminify_deactivation_hook()
		{
			delete_option('pxlbsadminify_activation_time');
			delete_option('pxlbsadminify_customizer_flush_url');
			wp_clear_scheduled_hook(Pro_Upgrade::SYNC_HOOK);
			wp_clear_scheduled_hook(\PXLBSAdminify\Inc\Admin\Settings\Privacy::HOOK);
		}


		/**
		 * Returns the singleton instance of the class.
		 */
		public static function get_instance() {
			if ( ! isset( self::$instance ) && ! ( self::$instance instanceof WP_Adminify ) ) {
				self::$instance = new WP_Adminify();
				self::$instance->pxlbsadminify_init();
			}

			return self::$instance;
		}
	}

	WP_Adminify::get_instance();
}
