<?php
/**
 * Vite manifest reader.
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
 * Resolves a built entry from Vite's shared manifest, keyed by source path.
 * Never "first chunk with isEntry": that changes as entries are added.
 */
class ViteManifest {

	/** Manifest written by the build, relative to the plugin root. */
	const PATH = '/assets/admin/.vite/manifest.json';

	/**
	 * Decoded manifest per class, or false once a read has failed.
	 *
	 * @var array<string, array|false>
	 */
	private static $manifests = array();

	/**
	 * Plugin root PATH is relative to; Pro's subclass points at its own plugin.
	 *
	 * @return string
	 */
	protected static function root() {
		return PXLBSADMINIFY_PATH;
	}

	/**
	 * Public URL every built file sits under.
	 *
	 * @return string
	 */
	public static function base_url() {
		return PXLBSADMINIFY_ASSETS . 'admin/';
	}

	/**
	 * One entry's built JS file and CSS files, collected from its imported chunks too.
	 *
	 * @param string $source Entry source path as given to Vite, e.g.
	 *                       'dev/admin/modules/demo/index.tsx'.
	 * @return array{js:string,css:string[]}|null Null when the build is missing.
	 */
	public static function entry( $source ) {
		$manifest = static::manifest();
		if ( ! $manifest ) {
			return null;
		}

		$chunk = isset( $manifest[ $source ] ) ? $manifest[ $source ] : null;
		if ( empty( $chunk['file'] ) ) {
			return null;
		}

		$seen = array();

		return array(
			'js'  => $chunk['file'],
			'css' => self::collect_css( $manifest, $source, $seen ),
		);
	}

	/**
	 * Enqueue every stylesheet an entry needs.
	 *
	 * @param string                        $handle Base style handle.
	 * @param array{js:string,css:string[]} $entry  Result of entry().
	 * @return void
	 */
	public static function enqueue_styles( $handle, array $entry ) {
		$base = static::base_url();

		foreach ( $entry['css'] as $i => $file ) {
			// Filenames carry the build hash, so no ?ver query is needed.
			wp_enqueue_style( $i ? $handle . '-' . $i : $handle, $base . $file, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the filename carries the build hash.
		}
	}

	/**
	 * The chunks a built entry imports, directly or through other chunks — what
	 * the browser would otherwise discover one round trip at a time.
	 *
	 * @param string $file Built entry file, relative to base_url().
	 * @return string[] Chunk files, relative to base_url().
	 */
	public static function imported_files( $file ) {
		$manifest = static::manifest();
		if ( ! $manifest ) {
			return array();
		}

		foreach ( $manifest as $key => $chunk ) {
			if ( isset( $chunk['file'] ) && $chunk['file'] === $file ) {
				$seen = array();
				self::walk_imports( $manifest, $key, $seen );
				unset( $seen[ $key ] );

				return array_values(
					array_filter(
						array_map(
							function ( $import ) use ( $manifest ) {
								return isset( $manifest[ $import ]['file'] ) ? $manifest[ $import ]['file'] : '';
							},
							array_keys( $seen )
						)
					)
				);
			}
		}

		return array();
	}

	/**
	 * Mark a chunk and everything it imports in `$seen`.
	 *
	 * @param array  $manifest Decoded manifest.
	 * @param string $key      Chunk key.
	 * @param array  $seen     Keys walked so far.
	 * @return void
	 */
	private static function walk_imports( array $manifest, $key, array &$seen ) {
		if ( isset( $seen[ $key ] ) || empty( $manifest[ $key ] ) ) {
			return;
		}
		$seen[ $key ] = true;

		foreach ( (array) ( isset( $manifest[ $key ]['imports'] ) ? $manifest[ $key ]['imports'] : array() ) as $import ) {
			self::walk_imports( $manifest, $import, $seen );
		}
	}

	/**
	 * Every stylesheet reachable from a chunk, itself and its imports.
	 *
	 * @param array    $manifest Decoded manifest.
	 * @param string   $key      Chunk key.
	 * @param string[] $seen     Keys already walked, guarding against cycles.
	 * @return string[]
	 */
	private static function collect_css( array $manifest, $key, array &$seen ) {
		if ( isset( $seen[ $key ] ) || empty( $manifest[ $key ] ) ) {
			return array();
		}
		$seen[ $key ] = true;

		$chunk = $manifest[ $key ];
		$css   = ! empty( $chunk['css'] ) ? array_values( (array) $chunk['css'] ) : array();

		foreach ( (array) ( isset( $chunk['imports'] ) ? $chunk['imports'] : array() ) as $import ) {
			$css = array_merge( $css, self::collect_css( $manifest, $import, $seen ) );
		}

		return array_values( array_unique( $css ) );
	}

	/**
	 * Read and cache the manifest for this request.
	 *
	 * @return array|false
	 */
	protected static function manifest() {
		$cached = &self::$manifests[ static::class ];
		if ( null !== $cached ) {
			return $cached;
		}

		// The build writes the same manifest as a PHP array: included, it comes
		// from opcache instead of being decoded on every request.
		$php = static::root() . preg_replace( '/\.json$/', '.php', static::PATH );
		if ( file_exists( $php ) ) {
			$included = include $php;
			$cached   = is_array( $included ) ? $included : false;
			return $cached;
		}

		$path = static::root() . static::PATH;
		if ( ! file_exists( $path ) ) {
			$cached = false;
			return false;
		}

		$decoded = json_decode( (string) file_get_contents( $path ), true );
		$cached  = is_array( $decoded ) ? $decoded : false;

		return $cached;
	}
}
