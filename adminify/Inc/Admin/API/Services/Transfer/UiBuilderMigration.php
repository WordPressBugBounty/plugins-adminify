<?php
/**
 * First-run themes.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeIndex;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeRepository;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeSchema;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use PXLBSAdminify\Inc\Admin\Modules\ModuleState;

/**
 * Turns the Admin UI Builder module's settings into themes, once; the settings themselves stay.
 * A Default theme becomes the fallback, plus one Live theme per distinct Pro `role_layouts` layout.
 */
final class UiBuilderMigration {

	/** Where Desktop Mode kept the site's desktop, and each theme's, before themes held them. */
	const DESKTOP_OPTION        = 'adminify_desktop_mode';
	const DESKTOP_THEMES_OPTION = 'adminify_desktop_mode_themes';

	const OPTION           = 'pxlbsadminify_ui_builder_migrated';
	const ADMIN_UI_BUILDER = 'admin/admin-ui-builder';

	/** Set once what was beside the themes has been moved into them; see unify(). */
	const UNIFIED = 'pxlbsadminify_ui_builder_unified';

	/** How many steps unify() has; the option holds how many a site has taken. */
	const STEPS = 3;

	/**
	 * Run once per site.
	 *
	 * @return void
	 */
	public static function run(): void {
		// Free is usually updated before Pro, so Pro is off here; its fields stay until Pro 5 draws them.
		ThemeSchema::$keep_pro = true;
		// wp-admin's init also runs for logged-out visitors on admin-ajax.php and admin-post.php.
		if ( current_user_can( 'manage_options' ) ) {
			self::themes();
		}
		self::unify();
		ThemeSchema::$keep_pro = false;
	}

	/**
	 * The first step: a theme from the Admin UI Builder's settings, and one for
	 * each of its role layouts.
	 *
	 * @return void
	 */
	private static function themes(): void {
		// Marked first, so a failure half way never creates the themes twice. add_option() fails if
		// the option exists, making this atomic; autoloaded, so later checks cost no query.
		if ( ! add_option( self::OPTION, 1, '', true ) ) {
			return;
		}

		$settings = (array) ModulesManager::instance()->module_data( self::ADMIN_UI_BUILDER, array() );
		$base     = array(
			'layout'        => self::first_layout( $settings ),
			'color_preset'  => $settings['color_preset'] ?? 'preset1',
			'custom_colors' => $settings['custom_colors'] ?? array(),
			'background'    => $settings['background'] ?? array(),
			// v4's dark logo, mini logos, size and typography come as `logo` (LegacyConverter::logo_mode()).
			'logo'          => array(
				'type' => $settings['logo_type'] ?? 'image',
				'id'   => $settings['logo_image']['id'] ?? 0,
				'url'  => $settings['logo_image']['url'] ?? '',
				'text' => $settings['logo_text'] ?? '',
			) + ( isset( $settings['logo'] ) && is_array( $settings['logo'] ) ? $settings['logo'] : array() ),
		);

		$default = ThemeRepository::create( __( 'Default', 'adminify' ), $base );
		if ( is_wp_error( $default ) ) {
			return;
		}

		update_option( ThemeRepository::OPTION_FALLBACK, $default, false );

		if ( ModuleState::instance()->is_enabled( self::ADMIN_UI_BUILDER ) ) {
			ThemeRepository::publish( $default );
		}

		$by_layout = array();
		foreach ( (array) ( $settings['role_layouts'] ?? array() ) as $role => $layout ) {
			if ( '' !== (string) $layout ) {
				$by_layout[ self::old_layout( (string) $layout ) ][] = (string) $role;
			}
		}

		foreach ( $by_layout as $layout => $roles ) {
			$name = 'none' === $layout
				? __( 'WordPress default', 'adminify' )
				/* translators: %s: layout name, e.g. "Rail". */
				: sprintf( __( '%s layout', 'adminify' ), ucfirst( $layout ) );

			$id = ThemeRepository::create(
				$name,
				array_merge(
					$base,
					array(
						'layout'   => $layout,
						'audience' => array( 'roles' => $roles ),
					)
				)
			);

			if ( ! is_wp_error( $id ) ) {
				ThemeRepository::publish( $id );
			}
		}

		ThemeIndex::rebuild();
	}

	/**
	 * Settings from before the rename: `classic` was the retired layout, which became WordPress's menu.
	 *
	 * @param string $layout The stored layout.
	 * @return string
	 */
	private static function old_layout( string $layout ): string {
		return 'classic' === $layout ? 'default' : $layout;
	}

	/**
	 * The Default theme's layout. v4's Adminify UI (LegacyConverter) saves no layout, and means today's Classic.
	 *
	 * @param array $settings The module's stored settings.
	 * @return string
	 */
	private static function first_layout( array $settings ): string {
		// Nothing stored (a fresh install) is today's Classic too; only a stored `classic` is the retired one.
		if ( ! isset( $settings['layout'] ) ) {
			return 'classic';
		}
		return self::old_layout( (string) $settings['layout'] );
	}

	/**
	 * Step two: copy the site's menu, menu styles and desktop into each theme, so nothing changes.
	 * Nothing is deleted (for a rollback); UiBuilder runs this before it dresses any request.
	 *
	 * @return void
	 */
	public static function unify(): void {
		// Progress: 0 none, 1 desktops and menu, 2 menu styles too, 3 WordPress's colours kept. Written before the work,
		// so a half-done run is never repeated over what a theme has since become.
		$done = (int) get_option( self::UNIFIED, 0 );
		// Until themes() has made the themes there is nothing to move into.
		if ( $done >= self::STEPS || ! get_option( self::OPTION ) ) {
			return;
		}
		update_option( self::UNIFIED, self::STEPS, true );

		$settings = (array) ModulesManager::instance()->module_data( self::ADMIN_UI_BUILDER, array() );
		$patch    = array();

		if ( $done < 1 && AdminUiBuilder::UI_DEFAULT === ( $settings['ui'] ?? '' ) ) {
			$patch = array(
				'layout'          => 'default',
				'menu_horizontal' => 'horizontal' === ( $settings['menu_type'] ?? '' ),
				'menu_mode'       => (string) ( $settings['menu_mode'] ?? 'default' ),
				'submenu_style'   => (string) ( $settings['submenu_style'] ?? 'default' ),
			);
		}

		// The menu's styles were the site's; every theme starts from them.
		if ( $done < 2 ) {
			$patch['menu_styles'] = ThemeSchema::menu_styles( $settings );
		}

		$site = get_option( self::DESKTOP_OPTION );
		$own  = get_option( self::DESKTOP_THEMES_OPTION );
		$site = is_array( $site ) ? $site : array();
		$own  = is_array( $own ) ? $own : array();

		foreach ( ThemeRepository::all() as $theme ) {
			$id   = (int) $theme['id'];
			$mine = $patch;

			if ( $done < 1 ) {
				$desktop         = isset( $own[ $id ] ) && is_array( $own[ $id ] ) ? $own[ $id ] : $site;
				$mine['desktop'] = $desktop;
				$mine['mode']    = empty( $desktop['enabled'] ) ? 'classic' : 'desktop';
			}

			// Presets now colour WordPress's own menu: a theme on it keeps WordPress's colours.
			$data = $theme['published'] ?? $theme['draft'];
			if ( $done < 3 && in_array( $mine['layout'] ?? ( $data['layout'] ?? '' ), ThemeSchema::WP_LAYOUTS, true ) ) {
				$mine['color_preset'] = AdminUiBuilder::PRESET_WORDPRESS;
			}

			if ( $mine ) {
				ThemeRepository::rewrite( $id, $mine );
			}
		}
	}
}
