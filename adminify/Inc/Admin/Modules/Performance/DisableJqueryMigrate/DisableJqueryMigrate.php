<?php
/**
 * Disable jQuery Migrate module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\DisableJqueryMigrate
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\DisableJqueryMigrate;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Removes jquery-migrate from the `jquery` dependencies, on the front end, in wp-admin, or both.
 */
class DisableJqueryMigrate extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Key => default; the default's type is the stored type, and unknown keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			// Keep in step with
			// dev/admin/settings/modules/performance/disable-jquery-migrate/index.tsx.
			'frontend' => true,
			'backend'  => false,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; read $this->settings() and hook accordingly.
	 */
	public function boot(): void {
		// Core's scripts are registered the first time wp_scripts() runs, which
		// may already have happened.
		if ( did_action( 'wp_default_scripts' ) ) {
			$this->remove_migrate( wp_scripts() );
		} else {
			add_action( 'wp_default_scripts', array( $this, 'remove_migrate' ), 9999 );
		}
	}

	/**
	 * Drop jquery-migrate from jQuery's dependencies where it is switched off.
	 *
	 * @param \WP_Scripts $scripts Script registry.
	 * @return void
	 */
	public function remove_migrate( $scripts ) {
		$settings = $this->settings();

		if ( ! $settings[ is_admin() ? 'backend' : 'frontend' ] || empty( $scripts->registered['jquery'] ) ) {
			return;
		}

		$jquery       = $scripts->registered['jquery'];
		$jquery->deps = array_values( array_diff( $jquery->deps, array( 'jquery-migrate' ) ) );
	}
}
