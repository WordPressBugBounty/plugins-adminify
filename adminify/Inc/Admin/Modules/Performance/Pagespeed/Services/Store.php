<?php
/**
 * The history of PageSpeed reports.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reports in the Google PageSpeed add-on's own table, so its history carries over as it is.
 * The add-on stored Google's whole answer; those rows are condensed when read.
 */
final class Store {

	/** The table's version: a higher one runs dbDelta() again. */
	const VERSION = '1';

	/** Where the version installed is kept. */
	const VERSION_OPTION = 'pxlbsadminify_pagespeed_db';

	/** The devices a page is tested on; each has a score_ and a data_ column. */
	const STRATEGIES = array( 'mobile', 'desktop' );

	/** The url column's length. */
	const URL_LENGTH = 255;

	/**
	 * @return string The table, with this site's prefix.
	 */
	public static function table(): string {
		global $wpdb;

		return $wpdb->prefix . 'adminify_page_speed';
	}

	/**
	 * Make the table, once per version. One the add-on made is left as it is.
	 *
	 * @return void
	 */
	public static function install(): void {
		if ( get_option( self::VERSION_OPTION ) === self::VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				url varchar(255) NOT NULL,
				score_desktop varchar(3) NOT NULL,
				score_mobile varchar(3) NOT NULL,
				data_desktop mediumtext NOT NULL,
				data_mobile mediumtext NOT NULL,
				screenshot mediumtext NOT NULL,
				time datetime NOT NULL,
				PRIMARY KEY  (id)
			) {$charset};"
		);

		update_option( self::VERSION_OPTION, self::VERSION );
	}

	/**
	 * @return int How many reports there are.
	 */
	public static function total(): int {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', self::table() ) );
	}

	/**
	 * One page of reports, newest first, without their results.
	 *
	 * @param int $page     Page, from 1.
	 * @param int $per_page Reports on a page.
	 * @return array<int, array<string, mixed>>
	 */
	public static function page( int $page, int $per_page ): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, url, score_desktop, score_mobile, screenshot, time FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', self::table(), $per_page, ( max( 1, $page ) - 1 ) * $per_page ), ARRAY_A );

		return array_map( array( self::class, 'shape' ), (array) $rows );
	}

	/**
	 * One report with both devices' results; null for a device not tested.
	 *
	 * @param int $id A report.
	 * @return array<string, mixed>|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', self::table(), $id ), ARRAY_A );

		if ( ! $row ) {
			return null;
		}

		$report = self::shape( $row );
		foreach ( self::STRATEGIES as $strategy ) {
			$report[ $strategy ] = self::result( (string) $row[ 'data_' . $strategy ] );
		}

		return $report;
	}

	/**
	 * @param int $id A report.
	 * @return string|null The address it is for.
	 */
	public static function url( int $id ): ?string {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		return $wpdb->get_var( $wpdb->prepare( 'SELECT url FROM %i WHERE id = %d', self::table(), $id ) );
	}

	/**
	 * Keep one device's result.
	 *
	 * @param string               $url      The page tested.
	 * @param string               $strategy One of STRATEGIES.
	 * @param array<string, mixed> $result   From Insight::run().
	 * @param int                  $id       The report to fill in; 0 starts one.
	 * @return int The report's id; 0 when it could not be saved.
	 */
	public static function save( string $url, string $strategy, array $result, int $id = 0 ): int {
		global $wpdb;

		$screenshot = (string) $result['screenshot'];

		$row = array(
			'score_' . $strategy => (string) ( $result['scores']['performance'] ?? '' ),
			'data_' . $strategy  => wp_json_encode( $result ),
		);

		// The history shows the desktop picture, and the mobile one until there is one.
		if ( '' !== $screenshot && ( ! $id || 'desktop' === $strategy ) ) {
			$row['screenshot'] = $screenshot;
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		if ( $id ) {
			return false === $wpdb->update( self::table(), $row, array( 'id' => $id ) ) ? 0 : $id;
		}

		$row += array(
			'url'           => $url,
			'score_desktop' => '',
			'score_mobile'  => '',
			'data_desktop'  => '',
			'data_mobile'   => '',
			'screenshot'    => '',
			'time'          => current_time( 'mysql' ),
		);

		return $wpdb->insert( self::table(), $row ) ? (int) $wpdb->insert_id : 0;
		// phpcs:enable
	}

	/**
	 * @param int $id A report.
	 * @return bool Whether it was there.
	 */
	public static function delete( int $id ): bool {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the plugin's own table.
		return (bool) $wpdb->delete( self::table(), array( 'id' => $id ), array( '%d' ) );
	}

	/**
	 * A row as the screen lists it.
	 *
	 * @param array<string, mixed> $row From the table.
	 * @return array<string, mixed>
	 */
	private static function shape( array $row ): array {
		// The site's own format, with a full month name cut short: "Dec", not "December".
		$date = preg_replace( '/(?<!\\\\)F/', 'M', (string) get_option( 'date_format' ) );

		return array(
			'id'            => (int) $row['id'],
			'url'           => (string) $row['url'],
			'screenshot'    => (string) $row['screenshot'],
			'score_mobile'  => '' === $row['score_mobile'] ? null : (int) $row['score_mobile'],
			'score_desktop' => '' === $row['score_desktop'] ? null : (int) $row['score_desktop'],
			'time'          => mysql2date( $date . ' ' . get_option( 'time_format' ), (string) $row['time'] ),
		);
	}

	/**
	 * A stored result; one of the add-on's is condensed first.
	 *
	 * @param string $json A data_ column.
	 * @return array<string, mixed>|null
	 */
	private static function result( string $json ): ?array {
		$stored = json_decode( $json );

		if ( isset( $stored->lighthouseResult ) ) {
			return Report::shape( $stored );
		}

		// One kept before categories were has too little left to show: it is offered a new test.
		return isset( $stored->categories ) ? json_decode( $json, true ) : null;
	}
}
