<?php
/**
 * The shared icon picker, PHP half.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings as WhiteLabel;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * One icon picker and one stored value format, for PHP screens and React alike.
 * The value is v4's string format; parse() here and parseIcon() in iconValue.ts must agree.
 */
class IconPicker {

	/** The Vite entry PHP screens load. */
	const ENTRY = 'dev/admin/icon-picker/main.tsx';

	/** Style handle for the Simple Line Icons font. */
	const FONT_HANDLE = 'pxlbsadminify-simple-line-icons';

	/** Libraries a field can offer — the picker's tabs. */
	const SOURCES = array( 'dashicons', 'simple-line-icons', 'custom' );

	/** Whether the entry is already queued for this request. */
	private static $enqueued = false;

	/**
	 * Print an icon field: a hidden input (posts without JS) and the picker's mount point.
	 *
	 * @param string $name  Input name.
	 * @param string $value Stored value.
	 * @param array  $args {
	 *     @type string   $id      Input id. Defaults to a sanitized $name.
	 *     @type string[] $sources Libraries to offer. Defaults to all of them.
	 * }
	 * @return void
	 */
	public static function field( $name, $value, array $args = array() ) {
		$id      = ! empty( $args['id'] ) ? $args['id'] : sanitize_html_class( $name );
		$sources = ! empty( $args['sources'] ) ? array_intersect( (array) $args['sources'], self::SOURCES ) : self::SOURCES;

		self::enqueue();

		printf(
			'<input type="hidden" id="%1$s" name="%2$s" value="%3$s" /><div class="adminify-icon-field-mount" data-adminify-icon-picker data-input="%1$s" data-sources="%4$s"></div>',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $value ),
			esc_attr( implode( ',', $sources ) )
		);
	}

	/**
	 * Queue the picker's script, styles and the icon fonts.
	 * Safe from a render callback: late styles print in the footer.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( self::$enqueued ) {
			return;
		}

		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}
		self::$enqueued = true;

		self::enqueue_fonts();
		ViteManifest::enqueue_styles( 'pxlbsadminify-icon-picker', $entry );

		$src  = ViteManifest::base_url() . $entry['js'];
		$boot = Boot::common() + array( 'iconPickerLogo' => self::logo_url() );

		add_action(
			'admin_print_footer_scripts',
			function () use ( $src, $boot ) {
				Boot::print_entry( 'PXLBSAdminifyIconPicker', $boot, $src );
			}
		);
	}

	/**
	 * The mark shown before the picker's title.
	 * White label wins: its menu icon, or no mark at all, so the Adminify logo never shows through.
	 *
	 * @return string URL, or '' for no logo.
	 */
	public static function logo_url() {
		$menu_icon = (array) WhiteLabel::adminify( 'menu_icon', array() );
		if ( ! empty( $menu_icon['url'] ) ) {
			return esc_url_raw( $menu_icon['url'] );
		}

		if ( '' !== (string) WhiteLabel::adminify( 'plugin_name', '' ) ) {
			return '';
		}

		return PXLBSADMINIFY_ASSETS_IMAGE . 'mini-logo.svg';
	}

	/**
	 * The Adminify logo with its name, for light and dark grounds.
	 * A white-labelled plugin gets the mark and the site's name instead.
	 *
	 * @return array<string, string> `light` and `dark` URLs, or none.
	 */
	public static function wordmark() {
		if ( PXLBSADMINIFY_ASSETS_IMAGE . 'mini-logo.svg' !== self::logo_url() ) {
			return array();
		}

		return array(
			'light' => PXLBSADMINIFY_ASSETS_IMAGE . 'logo.svg',
			'dark'  => PXLBSADMINIFY_ASSETS_IMAGE . 'light-logo.svg',
		);
	}

	/**
	 * The fonts a stored value can need: Dashicons ship with wp-admin, Simple
	 * Line Icons are ours. Any screen that renders an icon value calls this.
	 *
	 * @return void
	 */
	public static function enqueue_fonts() {
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			self::FONT_HANDLE,
			PXLBSADMINIFY_ASSETS . 'vendors/simple-line-icons/css/simple-line-icons' . Utils::assets_ext( '.css' ),
			array(),
			PXLBSADMINIFY_VER
		);
	}

	/**
	 * Break a stored value into what it is.
	 *
	 * @param string $value Stored value.
	 * @return array{kind:string,class?:string,id?:int,url?:string}
	 *               kind 'none', 'class' (with class) or 'image' (with id, url).
	 */
	public static function parse( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return array( 'kind' => 'none' );
		}

		$comma = strpos( $value, ',' );
		if ( $comma > 0 ) {
			$url = trim( substr( $value, $comma + 1 ) );
			if ( preg_match( '#^https?://#i', $url ) ) {
				return array(
					'kind' => 'image',
					'id'   => (int) substr( $value, 0, $comma ),
					'url'  => $url,
				);
			}
		}

		return array(
			'kind'  => 'class',
			'class' => $value,
		);
	}

	/**
	 * The icon as markup, for list tables, previews and front-end output.
	 *
	 * @param string $value Stored value.
	 * @param int    $size  Pixel size.
	 * @return string Escaped HTML, or '' for no icon.
	 */
	public static function html( $value, $size = 20 ) {
		$icon = self::parse( $value );

		if ( 'image' === $icon['kind'] ) {
			return sprintf(
				'<img src="%1$s" alt="" width="%2$d" height="%2$d" style="object-fit:contain" />',
				esc_url( $icon['url'] ),
				(int) $size
			);
		}

		if ( 'class' === $icon['kind'] ) {
			return sprintf(
				'<i class="%1$s" aria-hidden="true" style="font-size:%2$dpx;width:%2$dpx;height:%2$dpx;line-height:%2$dpx"></i>',
				esc_attr( $icon['class'] ),
				(int) $size
			);
		}

		return '';
	}

	/**
	 * The icon as add_menu_page() takes it: a Dashicon class, an image URL, or 'none'.
	 *
	 * @param string $value Stored value.
	 * @return string
	 */
	public static function menu_icon( $value ) {
		$icon = self::parse( $value );

		if ( 'image' === $icon['kind'] ) {
			return $icon['url'];
		}

		if ( 'class' === $icon['kind'] && preg_match( '/\bdashicons-[a-z0-9-]+/', $icon['class'], $match ) ) {
			return $match[0];
		}

		return 'none';
	}
}
