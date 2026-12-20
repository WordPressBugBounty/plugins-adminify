<?php
/**
 * The Header & Footer Scripts add-on, as AddonAbsorber retires it.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\CodeSnippets;

/**
 * Header & Footer Scripts add-on → the Frontend tab of Code Snippets (its `frontend` setting).
 */
class HeaderFooterScripts {

	/** Plugin file, relative to the plugins folder. */
	const FILE = 'adminify-header-footer-scripts/adminify-header-footer-scripts.php';

	/** The module that replaces it. */
	const MODULE_ID = 'developer/code-snippets';

	/** Its setting that takes the add-on's data. */
	const SETTING = 'frontend';

	/** Where the add-on stored its snippets, newest key first. */
	const OPTIONS = array( 'pxlbsadminify_custom_js_css', '_wpadminify_custom_js_css' );

	/** Stored display_on => Code Snippets'. The free build's *_pro placeholders mean the same choice. */
	const DISPLAY = array(
		'full_site'        => 'full_site',
		's_posts'          => 'posts',
		'posts_pro'        => 'posts',
		's_pages'          => 'pages',
		'pages_pro'        => 'pages',
		's_categories'     => 'categories',
		'categories_pro'   => 'categories',
		's_tags'           => 'tags',
		'tags_pro'         => 'tags',
		's_custom_posts'   => 'post_types',
		'custom_posts_pro' => 'post_types',
	);

	/** Code Snippets' display_on => the stored field holding its picks. */
	const TARGET_FIELDS = array(
		'posts'      => 'custom_posts',
		'pages'      => 'custom_pages',
		'categories' => 'custom_category',
		'tags'       => 'custom_tags',
		'post_types' => 'custom_post_types',
	);

	/** Stored location => Code Snippets'. */
	const LOCATIONS = array(
		'header'             => 'header',
		'footer'             => 'footer',
		'before_content'     => 'before_content',
		'after_content'      => 'after_content',
		'content_before_pro' => 'before_content',
		'content_after_pro'  => 'after_content',
	);

	/** Stored device_type => Code Snippets'. */
	const DEVICES = array(
		'all_devices' => 'all',
		'desktop'     => 'desktop',
		'mobile'      => 'mobile',
	);

	/** Shown in the notice. */
	public static function name(): string {
		return __( 'Header & Footer Scripts', 'adminify' );
	}

	/** Where its work is done now. */
	public static function new_home(): string {
		return __( 'Code Snippets › Frontend', 'adminify' );
	}

	/**
	 * The add-on's snippets as Code Snippets' frontend snippets. Empty when
	 * it never saved any.
	 *
	 * @return array<int, array>
	 */
	public static function convert(): array {
		$options = array();
		foreach ( self::OPTIONS as $key ) {
			$options = get_option( $key, array() );
			if ( ! empty( $options['custom_scripts'] ) ) {
				break;
			}
		}

		$stored = isset( $options['custom_scripts'] ) && is_array( $options['custom_scripts'] ) ? array_values( $options['custom_scripts'] ) : array();
		$out    = array();

		foreach ( $stored as $i => $snippet ) {
			if ( ! is_array( $snippet ) ) {
				continue;
			}

			$type    = isset( $snippet['script_type'] ) && 'js' === $snippet['script_type'] ? 'js' : 'css';
			$display = self::lookup( self::DISPLAY, $snippet, 'display_on', 'full_site' );
			$field   = self::TARGET_FIELDS[ $display ] ?? '';
			$code    = 'js' === $type ? 'custom_js' : 'custom_css';

			// Trusted: this is code an admin already saved, moving house.
			$out[] = CodeSnippets::clean_frontend_snippet(
				array(
					// Snippets saved before add-on 1.1.0 had no id, and were on.
					'id'         => ! empty( $snippet['id'] ) ? (string) $snippet['id'] : 'hf' . $i,
					'title'      => isset( $snippet['title'] ) ? (string) $snippet['title'] : '',
					'active'     => ! isset( $snippet['active'] ) || ! empty( $snippet['active'] ),
					'type'       => $type,
					'code'       => isset( $snippet[ $code ] ) ? (string) $snippet[ $code ] : '',
					'location'   => self::lookup( self::LOCATIONS, $snippet, 'location', 'header' ),
					'display_on' => $display,
					'targets'    => $field && isset( $snippet[ $field ] ) ? (array) $snippet[ $field ] : array(),
					'device'     => self::lookup( self::DEVICES, $snippet, 'device_type', 'all' ),
				),
				array(),
				true
			);
		}

		return $out;
	}

	/**
	 * `$map[ $snippet[ $key ] ]`, or the default when either is missing.
	 *
	 * @param array  $map     One of the maps above.
	 * @param array  $snippet A stored snippet.
	 * @param string $key     Field to look up.
	 * @param string $default Fallback.
	 * @return string
	 */
	private static function lookup( array $map, array $snippet, string $key, string $default ): string {
		if ( ! isset( $snippet[ $key ] ) || ! is_scalar( $snippet[ $key ] ) || ! isset( $map[ $snippet[ $key ] ] ) ) {
			return $default;
		}

		return $map[ $snippet[ $key ] ];
	}
}
