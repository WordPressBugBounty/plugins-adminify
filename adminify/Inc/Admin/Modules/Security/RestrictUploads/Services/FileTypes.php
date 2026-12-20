<?php
/**
 * The file types Restrict Upload Types offers, one extension each.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\RestrictUploads\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\RestrictUploads\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress's allowed types split into single extensions and grouped, plus types WordPress does not know.
 */
class FileTypes {

	/**
	 * Types WordPress does not allow on its own: extension => [stored mime, mimes WordPress may read from the content].
	 * ICO is listed because core reads a real one as image/vnd.microsoft.icon and refuses it.
	 */
	const EXTRA = array(
		'ico'   => array( 'image/x-icon', array( 'image/vnd.microsoft.icon', 'image/x-icon' ) ),
		'json'  => array( 'application/json', array( 'application/json', 'text/plain' ) ),
		'woff'  => array( 'font/woff', array( 'font/woff', 'application/font-woff' ) ),
		'woff2' => array( 'font/woff2', array( 'font/woff2' ) ),
		'ttf'   => array( 'font/ttf', array( 'font/ttf', 'font/sfnt', 'application/font-sfnt', 'application/x-font-ttf' ) ),
		'otf'   => array( 'font/otf', array( 'font/otf', 'font/sfnt', 'application/vnd.ms-opentype', 'application/x-font-otf' ) ),
	);

	/** The types WordPress documents as accepted: ticked until changed. */
	const DEFAULTS = array(
		'jpg',
		'jpeg',
		'png',
		'gif',
		'ico',
		'webp',
		'avif',
		'heic',
		'pdf',
		'doc',
		'docx',
		'ppt',
		'pptx',
		'pps',
		'ppsx',
		'odt',
		'xls',
		'xlsx',
		'psd',
		'mp3',
		'm4a',
		'ogg',
		'wav',
		'mp4',
		'm4v',
		'mov',
		'wmv',
		'avi',
		'mpg',
		'ogv',
		'3gp',
		'3g2',
	);

	/** Left to the SVG Upload module, which cleans SVGs and picks who may upload them: never listed, never removed. */
	const ELSEWHERE = array( 'svg', 'svgz' );

	/** Group => heading, in the order the panel lists them. */
	const GROUPS = array(
		'image'       => 'Images',
		'video'       => 'Video',
		'audio'       => 'Audio',
		'document'    => 'Documents',
		'spreadsheet' => 'Spreadsheets',
		'interactive' => 'Presentations',
		'text'        => 'Text',
		'code'        => 'Code & data',
		'font'        => 'Fonts',
		'archive'     => 'Archives',
		'other'       => 'Other',
	);

	/**
	 * Every offered extension => mime, from WordPress's allowed list (with other plugins' additions) and EXTRA.
	 *
	 * @param array<string, string> $allowed Allowed key => mime, keys like `jpg|jpeg|jpe`.
	 * @return array<string, string>
	 */
	public static function all( array $allowed ): array {
		$types = array();
		foreach ( $allowed as $key => $mime ) {
			foreach ( array_diff( explode( '|', strtolower( (string) $key ) ), self::ELSEWHERE ) as $ext ) {
				$types[ $ext ] = (string) $mime;
			}
		}
		foreach ( self::EXTRA as $ext => $mimes ) {
			$types += array( $ext => $mimes[0] );
		}

		return $types;
	}

	/**
	 * The panel's list: `{slug, label, group, default}`, grouped in GROUPS order.
	 *
	 * @param array<string, string> $types Extension => mime.
	 * @return array<int, array{slug: string, label: string, group: string, default: bool}>
	 */
	public static function options( array $types ): array {
		$by_group = array_fill_keys( array_keys( self::GROUPS ), array() );
		foreach ( $types as $ext => $mime ) {
			$by_group[ self::group( $ext, $mime ) ][] = array(
				'slug'    => $ext,
				'label'   => '.' . $ext,
				'group'   => self::GROUPS[ self::group( $ext, $mime ) ],
				'default' => in_array( $ext, self::DEFAULTS, true ),
			);
		}

		return array_merge( ...array_values( $by_group ) );
	}

	/**
	 * Single extensions, from a list that may still hold WordPress keys like `jpg|jpeg|jpe` (saved before 5.0.0 split them).
	 *
	 * @param mixed $value Stored or incoming list.
	 * @return string[]
	 */
	public static function split( $value ): array {
		$exts = array();
		foreach ( array_filter( (array) $value, 'is_scalar' ) as $key ) {
			foreach ( explode( '|', strtolower( (string) $key ) ) as $ext ) {
				$exts[] = trim( $ext, '. ' );
			}
		}

		return array_values( array_unique( array_filter( $exts ) ) );
	}

	/**
	 * Allowed key => mime keeping only the chosen extensions (and ELSEWHERE's, if allowed), with chosen EXTRA types added.
	 *
	 * @param array<string, string> $mimes  Allowed key => mime.
	 * @param string[]              $chosen Extensions.
	 * @return array<string, string>
	 */
	public static function keep( array $mimes, array $chosen ): array {
		$kept = array();
		foreach ( $mimes as $key => $mime ) {
			$exts = array_intersect( explode( '|', (string) $key ), array_merge( $chosen, self::ELSEWHERE ) );
			if ( $exts ) {
				$kept[ implode( '|', $exts ) ] = $mime;
			}
		}

		return $kept + self::extra_mimes( $chosen );
	}

	/**
	 * Chosen EXTRA types as key => mime.
	 *
	 * @param string[] $chosen Extensions.
	 * @return array<string, string>
	 */
	public static function extra_mimes( array $chosen ): array {
		$mimes = array();
		foreach ( array_intersect( array_keys( self::EXTRA ), $chosen ) as $ext ) {
			$mimes[ $ext ] = self::EXTRA[ $ext ][0];
		}

		return $mimes;
	}

	/**
	 * Accept a chosen EXTRA type that WordPress refused only because it reads the content under another mime name.
	 *
	 * @param array        $data      ext, type and proper_filename WordPress decided.
	 * @param string       $filename  The file's name.
	 * @param string|false $real_mime Mime type read from the file's content.
	 * @param string[]     $chosen    Extensions.
	 * @return array
	 */
	public static function check( array $data, $filename, $real_mime, array $chosen ): array {
		$ext = strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( ! empty( $data['type'] ) || ! $real_mime || ! isset( self::EXTRA[ $ext ] ) || ! in_array( $ext, $chosen, true ) ) {
			return $data;
		}
		if ( ! in_array( $real_mime, self::EXTRA[ $ext ][1], true ) ) {
			return $data;
		}

		return array(
			'ext'             => $ext,
			'type'            => self::EXTRA[ $ext ][0],
			'proper_filename' => false,
		);
	}

	/**
	 * An extension's group: WordPress's own where it has one, else read from the mime type.
	 *
	 * @param string $ext  Extension.
	 * @param string $mime Mime type.
	 * @return string A GROUPS key.
	 */
	private static function group( string $ext, string $mime ): string {
		if ( 0 === strpos( $mime, 'font/' ) ) {
			return 'font';
		}
		if ( 'json' === $ext ) {
			return 'code';
		}

		$type = wp_ext2type( $ext );
		if ( $type && isset( self::GROUPS[ $type ] ) ) {
			return $type;
		}

		foreach ( array(
			'image/'       => 'image',
			'video/'       => 'video',
			'audio/'       => 'audio',
			'spreadsheet'  => 'spreadsheet',
			'excel'        => 'spreadsheet',
			'presentation' => 'interactive',
			'powerpoint'   => 'interactive',
			'word'         => 'document',
			'opendocument' => 'document',
			'onenote'      => 'document',
			'project'      => 'document',
			'text/x-c'     => 'code',
			'java'         => 'code',
			'text/'        => 'text',
			'gzip'         => 'archive',
			'compressed'   => 'archive',
		) as $needle => $group ) {
			if ( false !== strpos( $mime, $needle ) ) {
				return $group;
			}
		}

		return 'other';
	}
}
