<?php
/**
 * What the runtime reads of a theme.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;

/**
 * Flattens a theme's published data into one row on publish, so admin requests just read it.
 * Layouts and presets pass through as saved; Admin UI Builder decides which this site may use.
 */
final class Compiler {

	/** Bumped when the compiled shape changes; rows from an older one are rebuilt. */
	const VERSION = 15;

	/** Object-cache group of everything UI Builder caches. */
	const CACHE_GROUP = 'pxlbsadminify_ui_builder';

	/**
	 * Compile a theme. Pure, apart from the registry and the licence.
	 *
	 * @param array<string, mixed> $theme A theme in ThemeRepository's shape, with `published` set.
	 * @return array<string, mixed>
	 */
	public static function compile( array $theme ): array {
		$id        = (int) ( $theme['id'] ?? 0 );
		$published = ThemeSchema::sanitize( $theme['published'] ?? array() );
		$bar       = $published['frames']['admin_bar'];
		$types     = array();
		$dashboard = self::nodes( $published['frames']['dashboard']['children'], $types );

		$compiled = array(
			'compiler'        => self::VERSION,
			'id'              => $id,
			'version'         => (int) ( $theme['version'] ?? 0 ),
			// Classic: wp-admin with a layout. Desktop: a desktop of windows,
			// drawn from `desktop` (Pro's DesktopMode\Settings reads both).
			'mode'            => $published['mode'],
			'desktop'         => $published['desktop'],
			// Menu styles keep the module's own keys: its WordPress UI reads them as they are,
			// and a shell gets them as variables (Runtime\Shell::menu_css()).
			'settings'        => self::chrome( $published ) + $published['menu_styles'] + array(
				'color_preset'    => $published['color_preset'],
				'wp_scheme'       => $published['wp_scheme'],
				'custom_colors'   => $published['custom_colors'],
				'custom_radius'   => $published['custom_radius'],
				'logo_type'       => $published['logo']['type'],
				'logo_image'      => array(
					'id'  => $published['logo']['id'],
					'url' => $published['logo']['url'],
				),
				'logo_text'       => $published['logo']['text'],
				// The whole logo, light and dark (ThemeSchema::logo_modes()).
				'logo'            => $published['logo'],
				// Applied by the Pro half (AdminUiBuilderPro::scrollbar_css()); 6px without it.
				'scrollbar_width' => $published['scrollbar_width'],
				// Applied by the Pro half (AdminUiBuilderPro::background_css()).
				'background'      => $published['background'],
			),
			'chrome'          => $published['chrome'],
			'admin_bar'       => array(
				'hide'  => self::hidden( $bar['items'], 'id' ),
				'order' => array_column( $bar['items'], 'id' ),
				'style' => $bar['style'],
			),
			'menu'            => array(
				'hide'  => self::hidden( $published['frames']['admin_menu']['items'], 'slug' ),
				'order' => array_column( $published['frames']['admin_menu']['items'], 'slug' ),
			),
			'dashboard'       => $dashboard ? $dashboard : null,
			'dashboard_title' => $published['dashboard_title'],
			'widget_types'    => array_keys( $types ),
		);

		/**
		 * Filter a theme's compiled row, as it is built on publish.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, mixed> $compiled The compiled row; see the Compiler class docblock.
		 * @param int                  $theme_id Theme id.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/compiled_theme', $compiled, $id );
	}

	/**
	 * Which of Admin UI Builder's two UIs a layout is, and what it needs: WordPress's menu
	 * restyled (ThemeSchema::WP_LAYOUTS) with its modes, or one of the shells.
	 *
	 * @param array<string, mixed> $published The sanitised theme.
	 * @return array<string, string>
	 */
	private static function chrome( array $published ): array {
		// One interface or the other. A desktop is the whole of it: the layout
		// the theme was left on in Admin is not drawn in its windows, or around them.
		$desktop = 'desktop' === $published['mode'];

		if ( ! $desktop && ! in_array( $published['layout'], ThemeSchema::WP_LAYOUTS, true ) ) {
			return array(
				'ui'              => AdminUiBuilder::UI_ADMINIFY,
				'layout'          => $published['layout'],
				// A row under the bar; only Pro draws it (AdminUiBuilderPro::menu_row_boot()).
				'menu_horizontal' => $published['menu_horizontal'],
				'submenu_style'   => $published['submenu_style'],
				'submenu_link'    => $published['submenu_link'],
				'profile_card'    => $published['profile_card'],
			);
		}

		return array(
			'ui'            => AdminUiBuilder::UI_DEFAULT,
			'menu_type'     => ! $desktop && $published['menu_horizontal'] ? 'horizontal' : 'vertical',
			'menu_mode'     => $desktop ? 'default' : $published['menu_mode'],
			'submenu_style' => $desktop ? 'default' : $published['submenu_style'],
			'submenu_link'  => ! $desktop && $published['submenu_link'],
		);
	}

	/**
	 * Compile a theme and store the row with it.
	 *
	 * @param array<string, mixed> $theme A theme in ThemeRepository's shape, with `published` set.
	 * @return array<string, mixed> The compiled row.
	 */
	public static function store( array $theme ): array {
		$compiled = self::compile( $theme );
		$id       = (int) $theme['id'];

		update_post_meta( $id, ThemeRepository::META_COMPILED, wp_slash( $compiled ) );

		// This publish's entry, should one exist, and the one it replaces.
		wp_cache_delete( self::key( $id, (int) $theme['version'] ), self::CACHE_GROUP );
		wp_cache_delete( self::key( $id, (int) $theme['version'] - 1 ), self::CACHE_GROUP );

		return $compiled;
	}

	/**
	 * A theme's compiled row. Built and stored once when it is missing, or
	 * was built by an older compiler or from an older publish.
	 *
	 * @param int $id Theme id.
	 * @return array<string, mixed>|null Null when the theme is gone or was never published.
	 */
	public static function for_theme( int $id ): ?array {
		$version  = (int) get_post_meta( $id, ThemeRepository::META_VERSION, true );
		$key      = self::key( $id, $version );
		$compiled = wp_cache_get( $key, self::CACHE_GROUP );

		if ( self::fresh( $compiled, $version ) ) {
			return $compiled;
		}

		$compiled = get_post_meta( $id, ThemeRepository::META_COMPILED, true );

		if ( ! self::fresh( $compiled, $version ) ) {
			$theme = ThemeRepository::find( $id );
			if ( ! $theme || null === $theme['published'] ) {
				return null;
			}

			$compiled = self::store( $theme );
		}

		wp_cache_set( $key, $compiled, self::CACHE_GROUP );

		return $compiled;
	}

	/**
	 * Drop a theme's object-cache entry.
	 * Also hooked to `delete_post`, which still has the version the entry is named by.
	 *
	 * @param int $id Theme id.
	 * @return void
	 */
	public static function forget( $id ): void {
		$id = (int) $id;

		if ( ThemeRepository::POST_TYPE === get_post_type( $id ) ) {
			wp_cache_delete( self::key( $id, (int) get_post_meta( $id, ThemeRepository::META_VERSION, true ) ), self::CACHE_GROUP );
		}
	}

	/**
	 * Whether a row can be used as it is.
	 *
	 * @param mixed $compiled What storage returned.
	 * @param int   $version  The theme's current version.
	 * @return bool
	 */
	private static function fresh( $compiled, int $version ): bool {
		return is_array( $compiled )
			&& isset( $compiled['compiler'], $compiled['version'] )
			&& self::VERSION === (int) $compiled['compiler']
			&& $version === (int) $compiled['version'];
	}

	/**
	 * @param int $id      Theme id.
	 * @param int $version Theme version.
	 * @return string
	 */
	private static function key( int $id, int $version ): string {
		return 'theme:' . $id . ':' . $version;
	}

	/**
	 * The names of the rules that hide.
	 *
	 * @param array<int, array<string, mixed>> $items Rules, as FrameSchema keeps them.
	 * @param string                           $key   'id' or 'slug'.
	 * @return string[]
	 */
	private static function hidden( array $items, string $key ): array {
		$names = array();
		foreach ( $items as $item ) {
			if ( ! empty( $item['hidden'] ) ) {
				$names[] = (string) $item[ $key ];
			}
		}

		return $names;
	}

	/**
	 * The nodes that can be shown: not hidden, registered, and not a Pro
	 * widget on a site without Pro.
	 *
	 * @param array<int, array<string, mixed>> $nodes Nodes, as FrameSchema keeps them.
	 * @param array<string, true>              $types Types kept so far, as keys.
	 * @return array<int, array<string, mixed>>
	 */
	private static function nodes( array $nodes, array &$types ): array {
		$out = array();

		foreach ( $nodes as $node ) {
			$widget = Registry::instance()->get( (string) $node['type'] );

			if ( ! $widget || $node['hidden'] || ( $widget['pro'] && ! Pro::is_active() ) ) {
				continue;
			}

			$types[ $node['type'] ] = true;

			$out[] = array(
				'id'         => $node['id'],
				'type'       => $node['type'],
				'span'       => $node['span'],
				'rows'       => $node['rows'] ?? 1,
				'tablet'     => $node['tablet'] ?? 0,
				'settings'   => $node['settings'],
				'visibility' => $node['visibility'],
				'style'      => $node['style'],
				'meta'       => $node['meta'],
				'children'   => self::nodes( $node['children'], $types ),
			);
		}

		return $out;
	}
}
