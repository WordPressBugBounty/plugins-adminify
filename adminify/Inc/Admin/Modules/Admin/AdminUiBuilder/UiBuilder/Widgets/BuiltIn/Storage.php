<?php
/**
 * How much room the site takes: its folders and its database.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Folder sizes, measured by WP-Cron and kept for twelve hours, since walking every file is too slow.
 * The walk never follows links and stops at TIME_BUDGET or MAX_FILES, marking the size as a minimum.
 */
final class Storage {

	/** The kept sizes. */
	const CACHE = 'pxlbsadminify_storage_sizes';

	/** The database's size, kept an hour: SHOW TABLE STATUS is slow with many tables. */
	const DATABASE_CACHE = 'pxlbsadminify_storage_database';

	/** The WP-Cron event that measures them. */
	const EVENT = 'pxlbsadminify_measure_storage';

	/** Seconds one measuring may take, every folder together. */
	const TIME_BUDGET = 20;

	/** Files one folder's walk counts at most. */
	const MAX_FILES = 200000;

	/**
	 * @return void
	 */
	public static function hooks(): void {
		add_action( self::EVENT, array( self::class, 'measure' ) );
	}

	/**
	 * The kept sizes, or null — and a measuring queued — while there are none.
	 *
	 * @return array{folders: array<string, array{0: int, 1: bool}>, measured: int}|null
	 */
	public static function sizes(): ?array {
		$sizes = get_transient( self::CACHE );
		if ( is_array( $sizes ) ) {
			return $sizes;
		}
		if ( ! wp_next_scheduled( self::EVENT ) ) {
			wp_schedule_single_event( time(), self::EVENT );
		}

		return null;
	}

	/**
	 * The folders, by what to call them.
	 *
	 * @return array<string, string>
	 */
	public static function folders(): array {
		$uploads = wp_get_upload_dir();

		return array(
			'uploads'     => (string) $uploads['basedir'],
			'plugins'     => WP_PLUGIN_DIR,
			'themes'      => get_theme_root(),
			'wp-admin'    => ABSPATH . 'wp-admin',
			'wp-includes' => ABSPATH . WPINC,
		);
	}

	/**
	 * Measure every folder, and keep the sizes. Runs on WP-Cron.
	 *
	 * @return void
	 */
	public static function measure(): void {
		$until   = microtime( true ) + self::TIME_BUDGET;
		$folders = array();
		foreach ( self::folders() as $name => $path ) {
			$folders[ $name ] = self::size( $path, $until );
		}

		set_transient(
			self::CACHE,
			array(
				'folders'  => $folders,
				'measured' => time(),
			),
			12 * HOUR_IN_SECONDS
		);
	}

	/**
	 * The database tables of this site, together; measured at most once an hour.
	 *
	 * @return int Bytes.
	 */
	public static function database(): int {
		$kept = get_transient( self::DATABASE_CACHE );
		if ( false !== $kept ) {
			return (int) $kept;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- table sizes; kept in a transient below.
		$tables = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' ), ARRAY_A );
		$bytes  = 0;
		foreach ( (array) $tables as $table ) {
			$bytes += (int) $table['Data_length'] + (int) $table['Index_length'];
		}
		set_transient( self::DATABASE_CACHE, $bytes, HOUR_IN_SECONDS );

		return $bytes;
	}

	/**
	 * One folder's size.
	 *
	 * @param string $path  The folder.
	 * @param float  $until When to stop.
	 * @return array{0: int, 1: bool} Bytes, and whether every file was counted.
	 */
	private static function size( string $path, float $until ): array {
		if ( ! is_dir( $path ) || microtime( true ) >= $until ) {
			return array( 0, false );
		}

		$bytes = 0;
		$files = 0;
		try {
			$walk = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ),
				\RecursiveIteratorIterator::LEAVES_ONLY,
				\RecursiveIteratorIterator::CATCH_GET_CHILD
			);
			foreach ( $walk as $file ) {
				if ( $file->isLink() ) {
					continue;
				}
				$bytes += (int) $file->getSize();
				if ( ++$files >= self::MAX_FILES || ( 0 === $files % 500 && microtime( true ) >= $until ) ) {
					return array( $bytes, false );
				}
			}
		} catch ( \Throwable $e ) {
			return array( $bytes, false );
		}

		return array( $bytes, true );
	}
}
