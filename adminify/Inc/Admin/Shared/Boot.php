<?php
/**
 * Common localized boot data.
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
use PXLBSAdminify\Inc\Helpers\NavigationHelper;

/**
 * The fields every React entry gets localized; the PHP half of `AdminifyBoot` in client.ts.
 * Entry-specific fields go in that entry's own boot array, never here.
 */
class Boot {

	/**
	 * Core boot payload, shared by every entry.
	 *
	 * @return array
	 */
	public static function common() {
		$user = wp_get_current_user();

		return array(
			'restUrl'      => esc_url_raw( rest_url() ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'version'      => defined( 'PXLBSADMINIFY_VER' ) ? PXLBSADMINIFY_VER : '5.0.0',
			// Same answer the modules gate on — see Shared\Pro.
			'isPro'        => Pro::is_active(),
			'userName'     => $user->display_name ? $user->display_name : $user->user_login,
			'siteName'     => get_bloginfo( 'name' ),
			'adminUrl'     => admin_url(),
			// Adminify's settings screen; entries add a hash route (#/white-label/core).
			'settingsPage' => NavigationHelper::settings_url(),
			// Plugin asset root — entries load the brand lockup from it.
			'assetsUrl'    => PXLBSADMINIFY_ASSETS,
			// The page header's logo: white label aware, and which plan.
			'branding'     => self::branding(),
			'isAgency'     => WhiteLabel::is_agency(),
		);
	}

	/**
	 * The header logos and name: empty unless rebranded on agency.
	 *
	 * @return array{name: string, logo: string, logoDark: string}
	 */
	public static function branding(): array {
		$light_logo = (array) WhiteLabel::adminify( 'light_logo', array() );
		$dark_logo  = (array) WhiteLabel::adminify( 'dark_logo', array() );

		return array(
			'name'     => (string) WhiteLabel::adminify( 'plugin_name', '' ),
			'logo'     => ! empty( $light_logo['url'] ) ? esc_url_raw( $light_logo['url'] ) : '',
			'logoDark' => ! empty( $dark_logo['url'] ) ? esc_url_raw( $dark_logo['url'] ) : '',
		);
	}

	/**
	 * Print an entry's module script tag and its boot global.
	 * No ?ver on the src: it must match the lazy chunks' import path, or React loads twice.
	 *
	 * @param string $global Global name, e.g. 'PXLBSAdminifyDemo'.
	 * @param array  $data   Boot payload.
	 * @param string $src    Full URL of the built entry.
	 * @param bool   $script Print the script tag too; false when the caller prints it later.
	 * @return void
	 */
	public static function print_entry( $global, array $data, $src, $script = true ) {
		self::print_translations();

		// Fetch every chunk the entry imports alongside it, instead of one
		// round trip later when the entry has been parsed.
		$base = ViteManifest::base_url();
		if ( 0 === strpos( $src, $base ) ) {
			foreach ( ViteManifest::imported_files( substr( $src, strlen( $base ) ) ) as $file ) {
				printf( '<link rel="modulepreload" href="%s">' . "\n", esc_url( $base . $file ) );
			}
		}

		wp_print_inline_script_tag( 'window.' . esc_js( $global ) . ' = ' . wp_json_encode( $data ) . ';' );
		if ( ! $script ) {
			return;
		}
		wp_print_script_tag(
			array(
				'type' => 'module',
				'src'  => esc_url_raw( $src ),
			)
		);
	}

	/**
	 * wp.i18n, and the React strings of the loaded `adminify` translation, once a page.
	 *
	 * @return void
	 */
	private static function print_translations() {
		static $printed = false;
		if ( $printed ) {
			return;
		}
		$printed = true;

		wp_print_scripts( array( 'wp-i18n' ) );
		$data = self::js_locale_data();
		if ( $data ) {
			// Raw UTF-8 is a third the size of \u escapes; "/" is still escaped, so no </script> breaks out.
			wp_print_inline_script_tag( 'wp.i18n.setLocaleData(' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) . ', "adminify");' );
		}
	}

	/**
	 * The React strings of the loaded `adminify` .mo, as wp.i18n's locale data; null in English.
	 * One .mo per language serves PHP and React, so the lazy chunks need no JSON files of their own.
	 *
	 * @return array|null
	 */
	public static function js_locale_data() {
		$translations = get_translations_for_domain( 'adminify' );
		// Magic properties on WP 6.5+: empty() and ?? on them would always read "unset".
		$entries = (array) $translations->entries;
		$headers = (array) $translations->headers;
		if ( ! $entries ) {
			return null;
		}

		$wanted = array();
		// Pro adds its own list: Freemius strips Pro/ from the free zip.
		foreach ( apply_filters( 'pxlbsadminify_i18n_js_strings_files', array( PXLBSADMINIFY_PATH . 'languages/js-strings.php' ) ) as $file ) {
			if ( is_readable( $file ) ) {
				$wanted += array_flip( (array) include $file );
			}
		}
		if ( ! $wanted ) {
			return null;
		}
		$data = array(
			'' => array(
				'domain'       => 'adminify',
				'lang'         => determine_locale(),
				'plural_forms' => (string) ( $headers['Plural-Forms'] ?? 'nplurals=2; plural=n != 1;' ),
			),
		);
		foreach ( $entries as $entry ) {
			// WP 6.5+ keeps a plural's original as "singular\0plural".
			$key = explode( "\0", (string) $entry->key() )[0];
			if ( ! isset( $wanted[ $key ] ) || ! array_filter( $entry->translations, 'strlen' ) ) {
				continue;
			}
			// entries merges the loaded files last-wins; translate() follows PHP's first-wins order.
			$data[ $key ] = count( $entry->translations ) > 1
				? $entry->translations
				: array( $translations->translate( explode( "\0", (string) $entry->singular )[0], (string) $entry->context ) );
		}
		return count( $data ) > 1 ? $data : null;
	}
}
