<?php
/**
 * Storage for the settings panel options.
 *
 * @package PXLBSAdminify\Inc\Admin\Settings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Settings;

use PXLBSAdminify\Inc\Admin\Modules\ModuleState;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings storage for the v5 panel in `pxlbsadminify_settings`, `panel_` keys beside the untouched v4 keys.
 * Never autoloaded; read once per request, written only on change. Module toggles live in ModuleState.
 */
class SettingsStore {

	/**
	 * Every setting: the v5 panel's `panel_` keys and the v4 keys. Read by the
	 * panel's GET /settings, white label, the one-time migrations and imports.
	 */
	const OPTION = 'pxlbsadminify_settings';

	private static $instance = null;

	/** Request-level cache of the settings option. Null until first read. */
	private $options = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Every settings key the panel reads.
	 *
	 * @return array
	 */
	public function all_settings() {
		return array_merge(
			$this->panel(),
			// Module toggles live in their own option; the panel still sees one
			// flat tree, and export/import carries them with everything else.
			array( 'modules' => ModuleState::instance()->all() )
		);
	}

	/**
	 * Write a patch.
	 *
	 * @param array $patch key => value.
	 * @return array The merged settings after the write.
	 */
	public function save_settings( $patch ) {
		// The modules tree is not a settings key — hand it to its own storage,
		// which drops unknown ids rather than trusting an imported file.
		if ( array_key_exists( 'modules', $patch ) ) {
			ModuleState::instance()->apply( $patch['modules'] );
			unset( $patch['modules'] );
		}

		// Shallow merge. No write when nothing changed.
		$options = array_merge( $this->panel(), $patch );
		if ( $options !== $this->panel() ) {
			update_option( self::OPTION, $options, false );
			$this->options = $options;
		}

		return $this->all_settings();
	}

	/**
	 * The settings option, read at most once per request and only when
	 * something asks for it.
	 *
	 * @return array
	 */
	public function panel() {
		if ( null === $this->options ) {
			$options       = get_option( self::OPTION, array() );
			$this->options = is_array( $options ) ? $options : array();
		}
		return $this->options;
	}
}
