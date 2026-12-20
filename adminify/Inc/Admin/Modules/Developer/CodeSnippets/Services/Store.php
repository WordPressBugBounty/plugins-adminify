<?php
/**
 * Where a snippet's code is kept: a file of its own, not the database.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Uploads;

/**
 * Stores each snippet's code as `<id>.php` in uploads/adminify/snippets/, never in the database.
 * Files have an ABSPATH guard and a .htaccess deny, and are written atomically via rename.
 */
final class Store {

	/** Under uploads/adminify/. */
	const FOLDER = 'snippets';

	/** Opens every PHP snippet's file; the code follows on the next line. */
	const PHP_HEAD = "<?php if ( ! defined( 'ABSPATH' ) ) { return; } /* Adminify code snippet. Edit it in wp-admin, under Code Snippets. */\n";

	/** Opens every other snippet's file; the code follows straight after. */
	const TEXT_HEAD = "<?php if ( ! defined( 'ABSPATH' ) ) { return; } /* Adminify code snippet. Edit it in wp-admin, under Code Snippets. */ ?>";

	/**
	 * This site's folder.
	 *
	 * @return string No trailing slash.
	 */
	public static function dir(): string {
		static $dirs = array();
		// Per site: a request can switch between the sites of a network.
		$site = get_current_blog_id();
		if ( ! isset( $dirs[ $site ] ) ) {
			$dirs[ $site ] = Uploads::dir( self::FOLDER );
			// The code is refused to a browser; a snippet's .css or .js file is not.
			if ( '' !== $dirs[ $site ] ) {
				Uploads::protect( $dirs[ $site ], 'php' );
			}
		}

		return $dirs[ $site ];
	}

	/**
	 * A snippet's file.
	 *
	 * @param string $id Snippet id.
	 * @return string
	 */
	public static function path( string $id ): string {
		return self::dir() . '/' . sanitize_key( $id ) . '.php';
	}

	/**
	 * Whether a path is one of this site's snippet files.
	 *
	 * @param string $file A path, as PHP reports it in an error.
	 * @return string The snippet's id, or ''.
	 */
	public static function id_of( string $file ): string {
		$dir = self::dir() . '/';

		return 0 === strpos( wp_normalize_path( $file ), wp_normalize_path( $dir ) ) ? basename( $file, '.php' ) : '';
	}

	/**
	 * The line of a snippet's own code that a line of its file is.
	 *
	 * @param string $type The snippet's type.
	 * @param int    $line A line of its file.
	 * @return int
	 */
	public static function line( string $type, int $line ): int {
		return max( 0, 'php' === $type ? $line - 1 : $line );
	}

	/**
	 * Whether the folder is there, guarded, to be written to.
	 *
	 * @return bool Whether it can be written to.
	 */
	public static function ready(): bool {
		$dir = self::dir();

		return '' !== $dir && wp_is_writable( $dir );
	}

	/**
	 * A snippet's code, as typed.
	 *
	 * @param string $id Snippet id.
	 * @return string|null Null when it has no file.
	 */
	public static function read( string $id ): ?string {
		$path = self::path( $id );
		if ( ! is_readable( $path ) ) {
			return null;
		}

		$file = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file of the site's own.
		foreach ( array( self::PHP_HEAD, self::TEXT_HEAD ) as $head ) {
			if ( 0 === strpos( $file, $head ) ) {
				return (string) substr( $file, strlen( $head ) );
			}
		}

		return $file;
	}

	/**
	 * Write a snippet's code to its file.
	 *
	 * @param string $id   Snippet id.
	 * @param string $type php, html, css or js.
	 * @param string $code The code, tidied (Validator::tidy()).
	 * @return bool
	 */
	public static function write( string $id, string $type, string $code ): bool {
		if ( '' === sanitize_key( $id ) || ! self::ready() ) {
			return false;
		}
		$file = self::file( $type, $code );

		// Unchanged — a list saved whole — is left as it is.
		return self::snapshot( $id ) === $file || self::put( self::path( $id ), $file );
	}

	/**
	 * What a snippet's file holds.
	 *
	 * @param string $type php, html, css or js.
	 * @param string $code The code.
	 * @return string
	 */
	public static function file( string $type, string $code ): string {
		return ( 'php' === $type ? self::PHP_HEAD : self::TEXT_HEAD ) . $code;
	}

	/**
	 * @param string $id Snippet id.
	 * @return void
	 */
	public static function delete( string $id ): void {
		$path = self::path( $id );
		if ( file_exists( $path ) ) {
			wp_delete_file( $path );
			self::forget( $path );
		}
	}

	/**
	 * A snippet's file as it is, to put back with restore().
	 *
	 * @param string $id Snippet id.
	 * @return string|null Null when it has none.
	 */
	public static function snapshot( string $id ): ?string {
		$path = self::path( $id );

		return is_readable( $path ) ? (string) file_get_contents( $path ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file of the site's own.
	}

	/**
	 * Put a snippet's file back as snapshot() found it — or away, when it had none.
	 *
	 * @param string      $id       Snippet id.
	 * @param string|null $snapshot From snapshot().
	 * @return void
	 */
	public static function restore( string $id, ?string $snapshot ): void {
		if ( null === $snapshot ) {
			self::delete( $id );
		} else {
			self::put( self::path( $id ), $snapshot );
		}
	}

	/**
	 * Move the code of a list's snippets out to their files, and the files of
	 * snippets no longer in it away.
	 *
	 * @param array<int, array<string, mixed>> $list     Cleaned snippets, each with `code`.
	 * @param array<int, array<string, mixed>> $previous The list as it was stored.
	 * @return array<int, array<string, mixed>> The list to store: no code, unless its file could not be written.
	 */
	public static function keep( array $list, array $previous ): array {
		$ids = array();
		foreach ( $list as $at => $snippet ) {
			$ids[] = (string) $snippet['id'];
			if ( ! array_key_exists( 'code', $snippet ) ) {
				continue;
			}
			// Written, it leaves the database. Not written, it stays where it
			// was rather than be lost: the screen says the folder is the trouble.
			if ( self::write( (string) $snippet['id'], (string) $snippet['type'], (string) $snippet['code'] ) ) {
				unset( $list[ $at ]['code'] );
			}
		}

		foreach ( $previous as $snippet ) {
			$id = is_array( $snippet ) ? (string) ( $snippet['id'] ?? '' ) : '';
			if ( '' !== $id && ! in_array( $id, $ids, true ) ) {
				self::delete( $id );
			}
		}

		return array_values( $list );
	}

	/**
	 * Write a file whole: to a temporary file beside it, renamed over it.
	 *
	 * @param string $path     Where.
	 * @param string $contents What.
	 * @return bool
	 */
	private static function put( string $path, string $contents ): bool {
		// phpcs:disable WordPress.WP.AlternativeFunctions -- local files of the site's own, written atomically: WP_Filesystem has no rename-over.
		$temp = dirname( $path ) . '/.' . basename( $path ) . '.' . wp_generate_password( 6, false ) . '.tmp';
		if ( false === @file_put_contents( $temp, $contents ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- the false return is the answer; a warning would break the REST response.
			return false;
		}
		@chmod( $temp, 0644 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! @rename( $temp, $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			wp_delete_file( $temp );
			return false;
		}
		// phpcs:enable WordPress.WP.AlternativeFunctions
		self::forget( $path );

		return true;
	}

	/**
	 * Make PHP read a file it just changed, not the copy OPcache kept.
	 *
	 * @param string $path A file.
	 * @return void
	 */
	private static function forget( string $path ): void {
		if ( function_exists( 'opcache_invalidate' ) ) {
			@opcache_invalidate( $path, true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- restrict_api makes it warn; then it is simply not done.
		}
		clearstatcache( true, $path );
	}
}
