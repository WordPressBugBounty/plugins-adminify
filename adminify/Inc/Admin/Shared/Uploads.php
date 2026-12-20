<?php
/**
 * The plugin's own folder under uploads.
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
 * Every file Adminify writes lives under uploads/adminify/<name>/, which hosts keep writable.
 * A legacy uploads/<legacy> folder is moved here the first time it is asked for.
 */
final class Uploads {

	/** The plugin's folder under uploads. */
	const ROOT = 'adminify';

	/**
	 * A folder of the plugin's, made if it is not there.
	 *
	 * @param string $name   Under uploads/adminify/: 'snippets', 'ai/history'.
	 * @param string $legacy Where it was, under uploads/, to move it from.
	 * @return string The path, no trailing slash; '' when uploads cannot be used.
	 */
	public static function dir( string $name, string $legacy = '' ): string {
		$uploads = wp_get_upload_dir();
		if ( ! empty( $uploads['error'] ) || empty( $uploads['basedir'] ) ) {
			return '';
		}

		$base = untrailingslashit( $uploads['basedir'] );
		$root = $base . '/' . self::ROOT;
		$dir  = $root . '/' . trim( $name, '/' );

		if ( '' !== $legacy && is_dir( $base . '/' . $legacy ) && ! file_exists( $dir ) && wp_mkdir_p( dirname( $dir ) ) ) {
			@rename( $base . '/' . $legacy, $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.rename_rename -- a folder of the plugin's own, moved once; left where it was if it cannot be.
			// The folder it was in, when that is now empty (uploads/adminify-ai).
			if ( false !== strpos( trim( $legacy, '/' ), '/' ) ) {
				@rmdir( dirname( $base . '/' . $legacy ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- only ever removes an empty folder.
			}
		}

		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		// No listing of the plugin's folder, whatever the server does with folders.
		if ( ! file_exists( $root . '/index.php' ) ) {
			@file_put_contents( $root . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}

		return $dir;
	}

	/**
	 * A folder's address.
	 *
	 * @param string $name Under uploads/adminify/.
	 * @return string No trailing slash.
	 */
	public static function url( string $name ): string {
		return set_url_scheme( untrailingslashit( wp_get_upload_dir()['baseurl'] ) . '/' . self::ROOT . '/' . trim( $name, '/' ) );
	}

	/**
	 * Where a legacy folder was: its address, for what wrote it into a file.
	 *
	 * @param string $legacy Under uploads/.
	 * @return string No trailing slash.
	 */
	public static function legacy_url( string $legacy ): string {
		return set_url_scheme( untrailingslashit( wp_get_upload_dir()['baseurl'] ) . '/' . trim( $legacy, '/' ) );
	}

	/**
	 * Keep a browser out of a folder: its .php files (`php`), or everything
	 * in it (`all`). An index.php either way, for servers that list folders.
	 *
	 * @param string $dir  A folder from dir().
	 * @param string $deny 'php' or 'all'.
	 * @return void
	 */
	public static function protect( string $dir, string $deny = 'all' ): void {
		// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- small guard files in the plugin's own folder.
		if ( ! file_exists( $dir . '/index.php' ) ) {
			@file_put_contents( $dir . '/index.php', "<?php\n// Silence is golden.\n" );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			$rules = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n";
			@file_put_contents( $dir . '/.htaccess', 'php' === $deny ? "<FilesMatch \"\\.php$\">\n" . $rules . "</FilesMatch>\n" : $rules );
		}
		// phpcs:enable
	}

	/**
	 * Delete a folder and all in it. A symlink is unlinked, never followed, so nothing outside is touched.
	 *
	 * @param string $dir Absolute path.
	 * @return void
	 */
	public static function remove( string $dir ): void {
		if ( is_link( $dir ) || ! is_dir( $dir ) ) {
			wp_delete_file( $dir );
			return;
		}

		$items = @scandir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- false is the answer.
		if ( false === $items ) {
			return;
		}

		foreach ( array_diff( $items, array( '.', '..' ) ) as $item ) {
			self::remove( $dir . '/' . $item );
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- empty now; left if it is not.
	}
}
