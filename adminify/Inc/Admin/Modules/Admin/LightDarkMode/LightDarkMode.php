<?php
/**
 * Light/Dark Mode module: metadata in module.json, behaviour here and in ./Concerns.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns\Assets;
use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns\ResolvesMode;
use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns\Switcher;
use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns\ThirdPartyCompat;
use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services\ColorMode;
use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;

/**
 * Light/Dark Mode: wp-admin in light, dark or the OS setting, as a site default or per-user pick.
 * The dark-mode engine loads only on dark pages; the schedule is Pro.
 */
class LightDarkMode extends BaseModule implements ColorMode {

	use ResolvesMode;
	use Assets;
	use Switcher;
	use ThirdPartyCompat;

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Keep in step with dev/admin/settings/modules/admin/light-dark-mode/index.tsx.
			'default_mode'  => self::SYSTEM,
			'show_switcher' => true,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; wiring only, nothing resolves until a hook fires.
	 */
	public function boot(): void {
		// Assets.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_fixes' ) );
		// After other plugins' own styles, so the fixes come later in the page.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_third_party_fixes' ), 100 );
		// The Customizer loads no admin_enqueue_scripts; v4 darkened it too.
		add_action( 'customize_controls_enqueue_scripts', array( $this, 'enqueue' ) );

		// Switcher.
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'save_user_mode' ) );
		// Saving Mode in the panel sets the saving admin's own pick.
		$option = ModulesManager::instance()->module_option( $this->id() );
		add_action( 'add_option_' . $option, array( $this, 'sync_mode_to_user' ), 10, 2 );
		add_action( 'update_option_' . $option, array( $this, 'sync_mode_to_user' ), 10, 2 );
		if ( $this->switcher_enabled() ) {
			add_action( 'admin_bar_menu', array( $this, 'add_switcher' ), 80 );
		}
	}
}
