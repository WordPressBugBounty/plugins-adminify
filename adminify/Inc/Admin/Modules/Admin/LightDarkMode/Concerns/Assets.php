<?php
/**
 * What the module puts on admin pages.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services\ColorMode;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Enqueues the controller script, its data and the body class.
 * The engine is fetched only when a page is dark, so light pages never download it.
 */
trait Assets {

	/**
	 * The controller in <head>, preceded by the engine as a blocking script when the page may be dark.
	 * Blocking is what stops a flash of light before the first paint.
	 *
	 * @return void
	 */
	public function enqueue() {
		$deps = array();

		if ( ColorMode::LIGHT !== $this->known_mode() ) {
			wp_enqueue_script( 'pxlbsadminify-light-dark-engine', self::built( 'engine' ), array(), PXLBSADMINIFY_VER, false );
			$deps[] = 'pxlbsadminify-light-dark-engine';
		}

		wp_enqueue_script( 'pxlbsadminify-light-dark-mode', self::built( 'admin' ), $deps, PXLBSADMINIFY_VER, false );
		wp_localize_script(
			'pxlbsadminify-light-dark-mode',
			'PXLBSADMINIFY_LightDark',
			array(
				'defaultMode' => $this->default_mode(),
				'userMode'    => $this->user_mode(),
				'userHold'    => $this->user_hold(),
				// The mode names, so the controller has no copy of its own.
				'modes'       => array(
					'light'  => ColorMode::LIGHT,
					'dark'   => ColorMode::DARK,
					'system' => ColorMode::SYSTEM,
				),
				'engineUrl'   => self::built( 'engine' ) . '?ver=' . PXLBSADMINIFY_VER,
				// Path only: another host or port than siteurl would make the save cross-origin and
				// cookieless.
				'ajaxUrl'     => wp_make_link_relative( admin_url( 'admin-ajax.php' ) ),
				'nonce'       => wp_create_nonce( ColorMode::AJAX_ACTION ),
				'schedule'    => $this->schedule(),
				// For switchers drawn elsewhere (Admin UI Builder's topbar): whether to
				// offer one — the same setting as the admin bar's — and its labels.
				'switcher'    => $this->switcher_enabled(),
				'labels'      => $this->mode_labels(),
			)
		);

		// Only where the admin bar, and so the switcher, is on the page.
		if ( $this->switcher_enabled() && is_admin_bar_showing() ) {
			wp_enqueue_style( 'pxlbsadminify-light-dark-switcher', self::css( 'switcher' ), array(), PXLBSADMINIFY_VER );
		}
	}

	/**
	 * `pxlbsadminify-dark-mode` / `pxlbsadminify-light-mode` when PHP knows which; the
	 * controller sets it otherwise (system, schedule).
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$mode = $this->known_mode();

		return $mode ? $classes . ' pxlbsadminify-' . $mode . '-mode' : $classes;
	}

	/**
	 * A built script in assets/admin/modules/light-dark-mode/.
	 *
	 * @param string $name File name without extension.
	 * @return string
	 */
	private static function built( string $name ): string {
		return self::asset( $name, '.js' );
	}

	/**
	 * A built stylesheet in assets/admin/modules/light-dark-mode/, compiled
	 * from dev/admin/modules/light-dark-mode/scss/.
	 *
	 * @param string $name File name without extension.
	 * @return string
	 */
	protected static function css( string $name ): string {
		return self::asset( $name, '.css' );
	}

	/**
	 * URL of one of this module's built files (vite.config.js LEGACY_JS and
	 * LEGACY_CSS).
	 *
	 * @param string $name File name without extension.
	 * @param string $ext  '.js' or '.css'.
	 * @return string
	 */
	private static function asset( string $name, string $ext ): string {
		return PXLBSADMINIFY_URL . self::built_file( $name, $ext );
	}

	/**
	 * Plugin-relative path of a built file: the variant SCRIPT_DEBUG asks for, else whichever exists.
	 *
	 * @param string $name File name without extension.
	 * @param string $ext  '.js' or '.css'.
	 * @return string
	 */
	protected static function built_file( string $name, string $ext ): string {
		$file      = 'assets/admin/modules/light-dark-mode/' . $name;
		$preferred = Utils::assets_ext( $ext );
		$other     = $ext === $preferred ? '.min' . $ext : $ext;

		return $file . ( ! file_exists( PXLBSADMINIFY_PATH . $file . $preferred ) && file_exists( PXLBSADMINIFY_PATH . $file . $other ) ? $other : $preferred );
	}
}
