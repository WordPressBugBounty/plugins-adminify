<?php
/**
 * Redirects — the redirects, and the 404s seen, in tables of their own.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\Redirects\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\Redirects\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The redirects table (source, match type, target, code, status, hits) and the 404 log table.
 * A 404 seen again is counted, not added; source_hash is lower-cased, so case is checked on the row.
 */
final class Store {

	/** The tables' version: a higher one runs dbDelta() again. */
	const VERSION = '1';

	/** Where the version installed is kept. */
	const VERSION_OPTION = 'pxlbsadminify_redirects_db';

	/** The active pattern rules, kept for each request. */
	const PATTERNS = 'pxlbsadminify_redirect_patterns';

	/** Kinds of match. */
	const MATCHES = array( 'exact', 'contains', 'starts', 'ends', 'regex' );

	/** Kinds of answer. */
	const CODES = array( 301, 302, 307, 410, 451 );

	/** Answers that send nowhere. */
	const GONE = array( 410, 451 );

	/**
	 * @return string
	 */
	public static function table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pxlbsadminify_redirects';
	}

	/**
	 * @return string
	 */
	public static function log_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'pxlbsadminify_404_log';
	}

	/**
	 * Make or update the tables, once per version.
	 *
	 * @return void
	 */
	public static function install(): void {
		if ( get_option( self::VERSION_OPTION ) === self::VERSION ) {
			return;
		}

		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		$log     = self::log_table();

		dbDelta(
			"CREATE TABLE {$table} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				source varchar(2048) NOT NULL DEFAULT '',
				source_hash char(32) NOT NULL DEFAULT '',
				match_type varchar(10) NOT NULL DEFAULT 'exact',
				target text NOT NULL,
				code smallint(5) unsigned NOT NULL DEFAULT 301,
				status varchar(10) NOT NULL DEFAULT 'active',
				hits bigint(20) unsigned NOT NULL DEFAULT 0,
				last_hit bigint(20) unsigned NOT NULL DEFAULT 0,
				created bigint(20) unsigned NOT NULL DEFAULT 0,
				note varchar(255) NOT NULL DEFAULT '',
				PRIMARY KEY  (id),
				KEY source_hash (source_hash),
				KEY status (status)
			) {$charset};
			CREATE TABLE {$log} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				uri varchar(2048) NOT NULL DEFAULT '',
				uri_hash char(32) NOT NULL DEFAULT '',
				hits bigint(20) unsigned NOT NULL DEFAULT 0,
				referer varchar(2048) NOT NULL DEFAULT '',
				user_agent varchar(255) NOT NULL DEFAULT '',
				first_seen bigint(20) unsigned NOT NULL DEFAULT 0,
				last_seen bigint(20) unsigned NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY uri_hash (uri_hash),
				KEY last_seen (last_seen)
			) {$charset};"
		);
		update_option( self::VERSION_OPTION, self::VERSION );
	}

	/**
	 * A source as matched: case folded unless asked not to, without a
	 * trailing slash.
	 *
	 * @param string $source         A source.
	 * @param bool   $case_sensitive Keep its case.
	 * @return string
	 */
	public static function fold( string $source, bool $case_sensitive = false ): string {
		$source = '/' . ltrim( $source, '/' );
		$source = '/' === $source ? $source : untrailingslashit( $source );

		return $case_sensitive ? $source : strtolower( $source );
	}

	/**
	 * Redirects: one page, with how many each status has.
	 *
	 * @param string $status '', active or inactive.
	 * @param string $search Words in the source, target or note.
	 * @param int    $page   Page.
	 * @param int    $per    Per page.
	 * @return array{rows: array<int, array<string, mixed>>, total: int, counts: array<string, int>}
	 */
	public static function list( string $status, string $search, int $page, int $per ): array {
		global $wpdb;
		$table  = self::table();
		$status = in_array( $status, array( 'active', 'inactive' ), true ) ? $status : '';
		$like   = '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%';
		$offset = ( max( 1, $page ) - 1 ) * $per;

		// An empty status or search leaves its filter off.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the module's own table.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR source LIKE %s OR target LIKE %s OR note LIKE %s )", $table, $status, $status, $like, $like, $like, $like ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR source LIKE %s OR target LIKE %s OR note LIKE %s ) ORDER BY id DESC LIMIT %d OFFSET %d", $table, $status, $status, $like, $like, $like, $like, $per, $offset ),
			ARRAY_A
		);
		$counts = array(
			'all'      => 0,
			'active'   => 0,
			'inactive' => 0,
		);
		foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT status, COUNT(*) AS n FROM %i GROUP BY status", $table ), ARRAY_A ) as $row ) {
			$counts[ $row['status'] ] = (int) $row['n'];
			$counts['all']           += (int) $row['n'];
		}
		// phpcs:enable

		return array(
			'rows'   => (array) $rows,
			'total'  => $total,
			'counts' => $counts,
		);
	}

	/**
	 * @param int $id Id.
	 * @return array<string, mixed>|null
	 */
	public static function get( int $id ): ?array {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM %i WHERE id = %d", $table, $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.

		return $row ? $row : null;
	}

	/**
	 * Save a redirect: new without an id.
	 *
	 * @param array<string, mixed> $data Cleaned fields.
	 * @param int                  $id   Id, 0 for new.
	 * @return int The id.
	 */
	public static function save( array $data, int $id = 0 ): int {
		global $wpdb;
		$data['source_hash'] = md5( self::fold( (string) $data['source'] ) );
		if ( $id ) {
			$wpdb->update( self::table(), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
		} else {
			$data['created'] = time();
			$wpdb->insert( self::table(), $data ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
			$id = (int) $wpdb->insert_id;
		}
		self::forget_patterns();

		return $id;
	}

	/**
	 * @param int[]  $ids    Ids.
	 * @param string $status active or inactive.
	 * @return void
	 */
	public static function set_status( array $ids, string $status ): void {
		global $wpdb;
		$table = self::table();
		$ids   = array_map( 'intval', $ids );
		if ( $ids ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- the module's own table; one %d an id, built here.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET status = %s WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table, $status ), $ids ) ) );
		}
		self::forget_patterns();
	}

	/**
	 * @param int[] $ids Ids.
	 * @return void
	 */
	public static function delete( array $ids ): void {
		global $wpdb;
		$table = self::table();
		$ids   = array_map( 'intval', $ids );
		if ( $ids ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- the module's own table; one %d an id, built here.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $table ), $ids ) ) );
		}
		self::forget_patterns();
	}

	/**
	 * The active exact redirect for an address, if there is one.
	 *
	 * @param string $path           The address asked for, relative to the site.
	 * @param bool   $case_sensitive Match case.
	 * @return array<string, mixed>|null
	 */
	public static function exact( string $path, bool $case_sensitive ): ?array {
		global $wpdb;
		$table = self::table();
		$rows  = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one indexed lookup a request.
			$wpdb->prepare( "SELECT * FROM %i WHERE source_hash = %s AND match_type = 'exact' AND status = 'active' ORDER BY id DESC", $table, md5( self::fold( $path ) ) ),
			ARRAY_A
		);
		foreach ( $rows as $row ) {
			if ( ! $case_sensitive || self::fold( (string) $row['source'], true ) === self::fold( $path, true ) ) {
				return $row;
			}
		}

		return null;
	}

	/**
	 * The active rules that are not exact — few, read once and kept.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function patterns(): array {
		$kept = get_option( self::PATTERNS );
		if ( is_array( $kept ) ) {
			return $kept;
		}

		global $wpdb;
		$table = self::table();
		$rows  = (array) $wpdb->get_results( $wpdb->prepare( "SELECT id, source, match_type, target, code FROM %i WHERE status = 'active' AND match_type <> 'exact' ORDER BY id ASC", $table ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
		update_option( self::PATTERNS, $rows, false );

		return $rows;
	}

	/**
	 * Read the pattern rules again on the next request.
	 *
	 * @return void
	 */
	public static function forget_patterns(): void {
		delete_option( self::PATTERNS );
	}

	/**
	 * Count a redirect's use.
	 *
	 * @param int $id Id.
	 * @return void
	 */
	public static function hit( int $id ): void {
		global $wpdb;
		$table = self::table();
		$wpdb->query( $wpdb->prepare( "UPDATE %i SET hits = hits + 1, last_hit = %d WHERE id = %d", $table, time(), $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
	}

	/**
	 * Note a 404: added, or counted again.
	 *
	 * @param string $uri        The address asked for.
	 * @param string $referer    Where from.
	 * @param string $user_agent Who asked.
	 * @param int    $limit      Most rows kept; 0 for no limit.
	 * @return void
	 */
	public static function log_404( string $uri, string $referer, string $user_agent, int $limit ): void {
		global $wpdb;
		$log = self::log_table();
		$now = time();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
		$wpdb->query( $wpdb->prepare( "INSERT INTO %i (uri, uri_hash, hits, referer, user_agent, first_seen, last_seen) VALUES (%s, %s, 1, %s, %s, %d, %d) ON DUPLICATE KEY UPDATE hits = hits + 1, referer = VALUES(referer), user_agent = VALUES(user_agent), last_seen = VALUES(last_seen)", $log, substr( $uri, 0, 2048 ), md5( $uri ), substr( $referer, 0, 2048 ), substr( $user_agent, 0, 255 ), $now, $now ) );

		// A limit saved as 0 ("all") before there was a ceiling gets the ceiling.
		$limit = $limit > 0 ? min( $limit, 100000 ) : 100000;

		// Now and then, keep only the most recently seen.
		if ( 0 === wp_rand( 0, 19 ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
			$cut = (int) $wpdb->get_var( $wpdb->prepare( "SELECT last_seen FROM %i ORDER BY last_seen DESC LIMIT 1 OFFSET %d", $log, $limit ) );
			if ( $cut ) {
				$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE last_seen <= %d", $log, $cut ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the module's own table.
			}
		}
	}

	/**
	 * 404s: one page.
	 *
	 * @param string $search  Words in the address.
	 * @param string $orderby hits or recent.
	 * @param int    $page    Page.
	 * @param int    $per     Per page.
	 * @return array{rows: array<int, array<string, mixed>>, total: int}
	 */
	public static function list_404( string $search, string $orderby, int $page, int $per ): array {
		global $wpdb;
		$log    = self::log_table();
		$like   = '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%';
		$offset = ( max( 1, $page ) - 1 ) * $per;

		// An empty search leaves its filter off.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- the module's own table.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %s = '' OR uri LIKE %s )", $log, $like, $like ) );
		$rows  = 'hits' === $orderby
			? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR uri LIKE %s ) ORDER BY hits DESC, last_seen DESC LIMIT %d OFFSET %d", $log, $like, $like, $per, $offset ), ARRAY_A )
			: $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR uri LIKE %s ) ORDER BY last_seen DESC LIMIT %d OFFSET %d", $log, $like, $like, $per, $offset ), ARRAY_A );
		// phpcs:enable

		return array(
			'rows'  => (array) $rows,
			'total' => $total,
		);
	}

	/**
	 * Forget some 404s, or all of them.
	 *
	 * @param int[]|null $ids Ids; null for all.
	 * @return void
	 */
	public static function delete_404( ?array $ids ): void {
		global $wpdb;
		$log = self::log_table();
		if ( null === $ids ) {
			$wpdb->query( $wpdb->prepare( "TRUNCATE TABLE %i", $log ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- the module's own table, emptied.
			return;
		}
		$ids = array_map( 'intval', $ids );
		if ( $ids ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- the module's own table; one %d an id, built here.
			$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE id IN (' . implode( ',', array_fill( 0, count( $ids ), '%d' ) ) . ')', array_merge( array( $log ), $ids ) ) );
		}
	}
}
