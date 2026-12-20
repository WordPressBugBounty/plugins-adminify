<?php
/**
 * Google Fonts, kept on this site.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches Google Fonts stylesheets and their font files into uploads/adminify/google-fonts/.
 * Only fonts.googleapis.com and fonts.gstatic.com are fetched; any other host is refused.
 */
final class GoogleFonts {

	/** Under uploads/adminify/ (Uploads). */
	const FOLDER = 'google-fonts';

	/** Where v4, and v5 before it had a folder of its own, kept them: under uploads/. */
	const LEGACY = 'adminify-google-fonts';

	/** Google serves woff2 to a modern browser. */
	const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/112.0.0.0 Safari/537.36';

	/**
	 * Whether an address is a Google Fonts stylesheet.
	 *
	 * @param string $url Address, with or without its scheme.
	 * @return bool
	 */
	public static function is_stylesheet( string $url ): bool {
		return (bool) preg_match( '#^(?:https?:)?//fonts\.googleapis\.com/css2?\?#i', html_entity_decode( $url ) );
	}

	/**
	 * A body from Google's font servers.
	 *
	 * @param string $url A fonts.googleapis.com or fonts.gstatic.com address.
	 * @return string The body, or '' when it could not be fetched (or the host is another).
	 */
	public static function fetch( string $url ): string {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( ! in_array( $host, array( 'fonts.googleapis.com', 'fonts.gstatic.com' ), true ) ) {
			return '';
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'user-agent' => self::USER_AGENT,
				'timeout'    => 30,
			)
		);

		return is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ? '' : (string) wp_remote_retrieve_body( $response );
	}

	/**
	 * Save each font file a stylesheet points at, and point it at the copies.
	 *
	 * @param string $css    A Google Fonts stylesheet.
	 * @param string $folder Its folder under google-fonts/.
	 * @param string $prefix What the saved files' names start with.
	 * @return string The stylesheet, pointing at this site.
	 */
	public static function localize( string $css, string $folder, string $prefix ): string {
		$dir = self::dir() . '/' . $folder;
		if ( ! wp_mkdir_p( $dir ) ) {
			return $css;
		}

		preg_match_all( '/url\(([^)]+)\)/i', $css, $matches );
		foreach ( array_unique( $matches[1] ) as $remote ) {
			$remote = trim( $remote, '"\'' );
			if ( false === strpos( $remote, 'fonts.gstatic.com' ) ) {
				continue;
			}

			$extension = pathinfo( (string) wp_parse_url( $remote, PHP_URL_PATH ), PATHINFO_EXTENSION ) ?: 'woff2';
			$name      = $prefix . '-' . substr( md5( $remote ), 0, 8 ) . '.' . $extension;

			if ( ! file_exists( $dir . '/' . $name ) ) {
				$data = self::fetch( $remote );
				if ( '' === $data ) {
					continue;
				}
				file_put_contents( $dir . '/' . $name, $data ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}

			$css = str_replace( $remote, self::url() . '/' . $folder . '/' . $name, $css );
		}

		return $css;
	}

	/**
	 * The folder, made when missing. Fonts kept where older versions kept
	 * them are moved here the first time, and their stylesheets rewritten.
	 *
	 * @return string
	 */
	public static function dir(): string {
		$legacy = wp_get_upload_dir()['basedir'] . '/' . self::LEGACY;
		$moving = is_dir( $legacy );
		$dir    = Uploads::dir( self::FOLDER, self::LEGACY );

		// Moved just now: its stylesheets still point at the fonts where they were.
		if ( $moving && ! is_dir( $legacy ) ) {
			$from = preg_replace( '#^https?:#', '', Uploads::legacy_url( self::LEGACY ) );
			$to   = preg_replace( '#^https?:#', '', Uploads::url( self::FOLDER ) );
			foreach ( (array) glob( $dir . '/*/*.css' ) as $css ) {
				// phpcs:ignore WordPress.WP.AlternativeFunctions -- the plugin's own small stylesheets.
				file_put_contents( (string) $css, str_replace( $from, $to, (string) file_get_contents( (string) $css ) ) );
			}
		}

		return $dir;
	}

	/** @return string */
	public static function url(): string {
		return Uploads::url( self::FOLDER );
	}
}
