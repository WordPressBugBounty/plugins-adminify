<?php
/**
 * Cleaning an uploaded SVG before it is saved.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use enshrined\svgSanitize\Sanitizer;

/**
 * Strips scripts, event handlers, javascript: links and external references from an SVG.
 * Anything that cannot be read as an SVG is refused.
 */
final class Svg {

	/**
	 * Clean the SVG in one $_FILES entry, in place.
	 *
	 * @param array $file   One $_FILES entry (name, tmp_name, …).
	 * @param bool  $minify Also strip comments and whitespace.
	 * @return array The entry, with 'error' set when it was refused.
	 */
	public static function clean_upload( array $file, bool $minify = false ): array {
		$contents = (string) file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temp file.

		$sanitizer = self::sanitizer( $minify );
		$clean     = false !== stripos( $contents, '<svg' ) ? $sanitizer->sanitize( $contents ) : false;

		if ( ! $clean ) {
			$file['error'] = __( 'This SVG could not be read or sanitized.', 'adminify' );
			return $file;
		}

		file_put_contents( $file['tmp_name'], $clean ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- local temp file.

		return $file;
	}

	/**
	 * Whether an SVG has nothing the sanitizer would remove, for paths that can refuse a file but not change it.
	 *
	 * @param string $contents The SVG.
	 * @return bool
	 */
	public static function is_clean( string $contents ): bool {
		if ( false === stripos( $contents, '<svg' ) ) {
			return false;
		}

		$sanitizer = self::sanitizer();
		return false !== $sanitizer->sanitize( $contents ) && ! $sanitizer->getXmlIssues();
	}

	/**
	 * The sanitizer, set up the same way for every path.
	 *
	 * @param bool $minify Also strip comments and whitespace.
	 * @return Sanitizer
	 */
	private static function sanitizer( bool $minify = false ): Sanitizer {
		$sanitizer = new Sanitizer();
		$sanitizer->removeRemoteReferences( true );
		$sanitizer->minify( $minify );
		return $sanitizer;
	}

	/**
	 * An SVG's size, from its width and height or else its viewBox.
	 *
	 * @param string $path The file.
	 * @return array{0:int,1:int}|null Width and height; null when it says neither.
	 */
	public static function size( string $path ): ?array {
		$contents = is_readable( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
		if ( ! preg_match( '/<svg\b[^>]*>/i', $contents, $tag ) ) {
			return null;
		}

		$attr = static function ( string $name ) use ( $tag ) {
			return preg_match( '/\s' . $name . '\s*=\s*["\']([^"\']*)["\']/i', $tag[0], $match ) ? trim( $match[1] ) : '';
		};

		// Only plain numbers (or px): "100%" or "10em" say nothing about pixels.
		$width  = preg_match( '/^[\d.]+(px)?$/', $attr( 'width' ) ) ? (float) $attr( 'width' ) : 0;
		$height = preg_match( '/^[\d.]+(px)?$/', $attr( 'height' ) ) ? (float) $attr( 'height' ) : 0;

		if ( ! $width || ! $height ) {
			$box = preg_split( '/[\s,]+/', $attr( 'viewBox' ) );
			if ( is_array( $box ) && 4 === count( $box ) && (float) $box[2] > 0 && (float) $box[3] > 0 ) {
				$width  = (float) $box[2];
				$height = (float) $box[3];
			}
		}

		return $width && $height ? array( (int) round( $width ), (int) round( $height ) ) : null;
	}
}
