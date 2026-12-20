<?php
/**
 * Wider Admin Menu module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\WiderAdminMenu
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\WiderAdminMenu;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Wider Admin Menu: set the wp-admin sidebar to a width of your choice.
 * Prints rules for the stock menu and sets --pxlbsadminify-menu-width for Adminify's own menu styles.
 */
class WiderAdminMenu extends BaseModule {

	/** Narrowest and widest width accepted; WordPress's own is 160. */
	const MIN_WIDTH = 160;
	const MAX_WIDTH = 480;

	/**
	 * {@inheritDoc}
	 *
	 * Key => default; the default's type is the field's type, and undeclared keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			// Pixels. Keep in step with
			// dev/admin/settings/modules/admin/wider-admin-menu/index.tsx.
			'width' => 260,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; read $this->settings() here and hook accordingly.
	 */
	public function boot(): void {
		add_action( 'admin_head', array( $this, 'print_styles' ) );
	}

	/**
	 * Print the width rules.
	 *
	 * The folded (icons-only) menu keeps its own width.
	 *
	 * @return void
	 */
	public function print_styles() {
		$width = max( self::MIN_WIDTH, min( self::MAX_WIDTH, (int) $this->settings()['width'] ) );
		$px    = $width . 'px';

		// Below 783px the menu is an overlay; from 783 to 960 core auto-folds it, so claim the width
		// there only when the body says it is unfolded, or the editor slides under the sidebar.
		$css = '@media screen and (min-width:783px){:root{--pxlbsadminify-menu-width:' . $px . ';}' . $this->rules( 'body:not(.folded):not(.auto-fold)', $px ) . '}'
			. '@media screen and (min-width:961px){' . $this->rules( 'body:not(.folded)', $px ) . '}';

		echo '<style id="adminify-wider-admin-menu">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static CSS built from an int.
	}

	/**
	 * The width rules, under whichever body state has the menu open.
	 * Also shifts the fixed-position block editor, which would otherwise sit under a wider sidebar.
	 *
	 * @param string $body Body selector the menu is open under.
	 * @param string $px   The width, with its unit.
	 * @return string
	 */
	private function rules( string $body, string $px ): string {
		return $body . ' #wpcontent,' . $body . ' #wpfooter{margin-left:' . $px . ';}'
			. $body . ' #adminmenuback,' . $body . ' #adminmenuwrap,' . $body . ' #adminmenu{width:' . $px . ';}'
			. $body . ' #adminmenu .wp-submenu{width:auto;}'
			. $body . ' #adminmenu .wp-submenu:not(.wp-has-current-submenu .wp-submenu){left:' . $px . ';}'
			. $body . ' .interface-interface-skeleton{left:' . $px . ';}';
	}
}
