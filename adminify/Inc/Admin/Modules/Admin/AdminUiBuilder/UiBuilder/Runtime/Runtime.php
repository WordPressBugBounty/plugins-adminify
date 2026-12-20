<?php
/**
 * UI Builder runtime.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Compiler;

/**
 * What a Live theme does to wp-admin for a user it is assigned to.
 * The compiled row is read once and handed to the parts, which only add the hooks they have work for.
 */
final class Runtime {

	/**
	 * Start the parts for a theme.
	 *
	 * @param int $theme_id The signed-in user's theme, from Resolver.
	 * @return void
	 */
	public static function boot( int $theme_id ): void {
		$compiled = Compiler::for_theme( $theme_id );

		// Gone since the index was built: as if no theme applied.
		if ( null === $compiled ) {
			return;
		}

		self::start( $compiled );
	}

	/**
	 * Start the parts from a compiled row — the stored one, or one compiled
	 * from a draft for a preview (Preview.php).
	 *
	 * @param array<string, mixed> $compiled The compiled theme.
	 * @return void
	 */
	public static function start( array $compiled ): void {
		new Shell( $compiled );
		new Chrome( $compiled );
		new AdminBar( $compiled );
		new AdminMenu( $compiled );
		new Dashboard( $compiled );
	}
}
