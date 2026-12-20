<?php
/**
 * Quick Menu module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\QuickMenu
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\QuickMenu;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Shared\IconPicker;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Quick Menu: a floating wp-admin button that fans out shortcut links on hover.
 * A URL with no scheme is relative to wp-admin; unlicensed, at most FREE_LIMIT (or those it had).
 */
class QuickMenu extends BaseModule {

	/** Items a site without a licence may add. */
	const FREE_LIMIT = 4;

	/** Script and style handle. */
	const HANDLE = 'pxlbsadminify-quick-menu';

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'items' => array(
				array(
					'title'  => __( 'New Post', 'adminify' ),
					'url'    => 'post-new.php',
					'target' => '_self',
					'icon'   => 'dashicons dashicons-edit-page',
				),
				array(
					'title'  => __( 'New Page', 'adminify' ),
					'url'    => 'post-new.php?post_type=page',
					'target' => '_self',
					'icon'   => 'dashicons dashicons-welcome-add-page',
				),
				array(
					'title'  => __( 'New Media', 'adminify' ),
					'url'    => 'media-new.php',
					'target' => '_self',
					'icon'   => 'dashicons dashicons-admin-media',
				),
			),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * `items` is cleaned here: URLs as URLs, and the free limit applied.
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'items' !== $key ) {
			return null;
		}

		$items = array();
		foreach ( (array) $value as $item ) {
			if ( is_array( $item ) ) {
				$items[] = self::clean_item( $item );
			}
		}

		// Without a licence: no more than FREE_LIMIT, or than the site already kept.
		if ( ! $this->has_pro_licence() ) {
			$items = array_slice( $items, 0, max( self::FREE_LIMIT, count( (array) $this->settings()['items'] ) ) );
		}

		return $items;
	}

	/**
	 * One item, every field cleaned.
	 *
	 * @param array $item Incoming item.
	 * @return array{title: string, url: string, target: string, icon: string}
	 */
	public static function clean_item( array $item ): array {
		return array(
			'title'  => sanitize_text_field( (string) ( $item['title'] ?? '' ) ),
			'url'    => esc_url_raw( trim( (string) ( $item['url'] ?? '' ) ) ),
			'target' => '_blank' === ( $item['target'] ?? '' ) ? '_blank' : '_self',
			'icon'   => sanitize_text_field( (string) ( $item['icon'] ?? '' ) ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_footer', array( $this, 'render' ) );
	}

	/** The items that have somewhere to go. */
	private function items(): array {
		return array_values(
			array_filter(
				array_map( array( __CLASS__, 'clean_item' ), array_filter( (array) $this->settings()['items'], 'is_array' ) ),
				function ( $item ) {
					return '' !== $item['url'];
				}
			)
		);
	}

	/** The menu's script and style, on screens it prints on. */
	public function enqueue(): void {
		$items = $this->items();
		if ( ! $items ) {
			return;
		}

		$base = PXLBSADMINIFY_ASSETS . 'admin/modules/quick-menu/quick-menu';

		wp_enqueue_style( self::HANDLE, $base . Utils::assets_ext( '.css' ), array( 'dashicons' ), PXLBSADMINIFY_VER );
		wp_enqueue_script( self::HANDLE, $base . Utils::assets_ext( '.js' ), array(), PXLBSADMINIFY_VER, true );

		// Simple Line Icons is not loaded on every screen; Dashicons is.
		foreach ( $items as $item ) {
			$icon = IconPicker::parse( $item['icon'] );
			if ( 'class' === $icon['kind'] && 0 !== strpos( $icon['class'], 'dashicons' ) ) {
				IconPicker::enqueue_fonts();
				break;
			}
		}
	}

	/** The button and its items, at the end of the page. */
	public function render(): void {
		$items = $this->items();
		if ( ! $items ) {
			return;
		}

		echo '<nav id="adminify-quick-menu" class="adminify-quick-menu" aria-label="' . esc_attr__( 'Quick menu', 'adminify' ) . '">';
		echo '<button type="button" class="adminify-quick-menu__trigger" aria-expanded="false" aria-label="' . esc_attr__( 'Open quick menu', 'adminify' ) . '">';
		echo '<span class="dashicons dashicons-menu" aria-hidden="true"></span><span class="dashicons dashicons-no-alt" aria-hidden="true"></span>';
		echo '</button>';

		foreach ( $items as $item ) {
			// No scheme: a wp-admin path, as the defaults are.
			$url = preg_match( '#^([a-z][a-z0-9+.\-]*:|/|\#)#i', $item['url'] ) ? $item['url'] : admin_url( $item['url'] );

			printf(
				'<a class="adminify-quick-menu__item" href="%1$s" target="%2$s"%3$s title="%4$s" aria-label="%4$s" tabindex="-1">%5$s</a>',
				esc_url( $url ),
				esc_attr( $item['target'] ),
				'_blank' === $item['target'] ? ' rel="noopener"' : '',
				esc_attr( $item['title'] ),
				'' !== $item['icon'] ? IconPicker::html( $item['icon'], 18 ) : esc_html( mb_substr( $item['title'], 0, 1 ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- IconPicker::html() escapes.
			);
		}

		echo '</nav>';
	}
}
