<?php
/**
 * REST route registrar.
 *
 * @package PXLBSAdminify\Inc\Admin\API
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\AddonController;
use PXLBSAdminify\Inc\Admin\API\Controllers\ApiKeysController;
use PXLBSAdminify\Inc\Admin\API\Controllers\ChangelogController;
use PXLBSAdminify\Inc\Admin\API\Controllers\CleanupController;
use PXLBSAdminify\Inc\Admin\API\Controllers\FeedbackController;
use PXLBSAdminify\Inc\Admin\API\Controllers\SystemInfoController;
use PXLBSAdminify\Inc\Admin\API\Controllers\UsersController;
use PXLBSAdminify\Inc\Admin\API\Controllers\IconController;
use PXLBSAdminify\Inc\Admin\API\Controllers\ModuleController;
use PXLBSAdminify\Inc\Admin\API\Controllers\SettingsController;
use PXLBSAdminify\Inc\Admin\API\Controllers\SetupWizardController;
use PXLBSAdminify\Inc\Admin\API\Controllers\TransferController;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;

/**
 * Instantiates controllers and registers every adminify/v2 route.
 */
class Routes {

	/**
	 * Module catalog and toggles.
	 *
	 * @var ModulesManager
	 */
	private $modules;

	/**
	 * Settings option storage.
	 *
	 * @var SettingsStore
	 */
	private $settings;

	public function __construct( ModulesManager $modules, SettingsStore $settings ) {
		$this->modules  = $modules;
		$this->settings = $settings;
	}

	/** Register every controller's routes. Fires on rest_api_init. */
	public function register_routes(): void {
		( new SettingsController( $this->settings ) )->register_routes();
		( new ModuleController( $this->modules ) )->register_routes();
		( new AddonController() )->register_routes();
		( new ApiKeysController() )->register_routes();
		( new ChangelogController() )->register_routes();
		( new IconController() )->register_routes();
		( new TransferController() )->register_routes();
		( new SetupWizardController() )->register_routes();
		( new CleanupController() )->register_routes();
		( new FeedbackController() )->register_routes();
		( new SystemInfoController() )->register_routes();
		( new UsersController() )->register_routes();
	}
}
