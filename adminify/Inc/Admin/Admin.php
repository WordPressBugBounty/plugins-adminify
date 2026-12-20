<?php
/**
 * Boots the admin side: modules, settings panel, menu and REST routes.
 *
 * @package PXLBSAdminify\Inc\Admin
 * @since 1.0.0
 */

namespace PXLBSAdminify\Inc\Admin;

use PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons\AddonAbsorber;
use PXLBSAdminify\Inc\Classes\Upgrades\UploadsMove;
use PXLBSAdminify\Inc\Admin\API\Routes;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;
use PXLBSAdminify\Inc\Classes\AdminFooterText;
use PXLBSAdminify\Inc\Admin\Modules\ModuleLoader;
use PXLBSAdminify\Libs\Featured;
use PXLBSAdminify\Inc\Classes\Feedback;
use PXLBSAdminify\Inc\Classes\Notifications\Notifications;
use PXLBSAdminify\Inc\Classes\Pro_Upgrade;

// no direct access allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! class_exists( 'Admin' ) ) {
	/**
	 * Boots the admin side once: modules, settings panel, menu and REST routes.
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	class Admin {


		private static $instance = null;

		/**
		 * The one Admin instance; single because the constructor registers hooks.
		 *
		 * @return Admin
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		private function __construct() {
			$this->init();

			// REST requests are not admin requests, so the panel's adminify/v2
			// routes register here, not behind init()'s is_admin() check.
			add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		}

		/**
		 * Boot modules, the settings panel and the admin menu; MenuManager last, to collect their entries.
		 *
		 * @return void
		 */
		public function init() {
			ModuleLoader::instance();

			// Always-on Site Health test that reports capability checks rewritten by another plugin.
			Shared\CapabilityIntegrity::register();

			// The MCP server + AI Firewall serve front-end and REST requests,
			// so they are not behind the is_admin() check below either.
			Features\MCP\MCP::instance();

			// Its tools reach the MCP connector over REST, so not behind is_admin() either.
			Features\AiAssistant\AiAssistant::instance();

			// The admin bar shows on the front end too, so this is not behind
			// the is_admin() check below. It hooks nothing when the page is off.
			Features\WhiteLabel\WhiteLabel::instance();

			// Moves what older versions kept under uploads into uploads/adminify,
			// in the background: cron runs on any request, not only admin ones.
			UploadsMove::init();

			// The weekly usage ping runs on cron, so not behind is_admin(); off until opted in.
			Settings\Privacy::instance();

			// The media modal also opens on the front end (page builders), so not behind is_admin().
			Shared\UploadTypeHint::init();

			// Its daily campaign sync runs on cron, which is not an admin request.
			if ( is_admin() || wp_doing_cron() ) {
				new Pro_Upgrade();
			}

			// These three only add admin hooks, and init() also runs on the front end.
			if ( is_admin() ) {
				// Every hook it adds is admin-only: admin_menu, admin_head, …
				MenuManager::instance();
				Settings\Init::instance();

				// A page whose <body> lost its classes to another plugin's early output.
				BodyClass::init();

				// Add-ons that became modules: move their data, switch them off.
				AddonAbsorber::instance();

				new Notifications();
				new Featured();
				new Feedback();
				new AdminFooterText();
			}
		}

		/**
		 * The adminify/v2 routes. Built when REST starts, not on every request.
		 *
		 * @return void
		 */
		public function register_routes() {
			( new Routes( ModulesManager::instance(), SettingsStore::instance() ) )->register_routes();
		}
	}
}
