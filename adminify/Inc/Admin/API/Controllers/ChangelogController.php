<?php
/**
 * Changelog REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * GET /adminify/v2/changelog
 */
class ChangelogController extends BaseController {

	/** Prefixes readme.txt uses, mapped to the kinds the panel renders. */
	const KIND_MAP = array(
		'added'    => 'added',
		'improved' => 'improved',
		'updated'  => 'improved',
		'fixed'    => 'fixed',
		'removed'  => 'removed',
		'security' => 'security',
	);

	/** Order the groups appear in within a release. */
	const KIND_ORDER = array( 'added', 'improved', 'fixed', 'removed', 'security' );

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/changelog',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_changelog' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);
	}

	/**
	 * Parse readme.txt's Changelog into releases for the "What's New" panel.
	 * Lines are grouped by prefix (Added, Improved, Fixed, Security); Updated folds into Improved.
	 *
	 * @return \WP_REST_Response
	 */
	public function get_changelog() {
		$path = PXLBSADMINIFY_PATH . '/readme.txt';
		if ( ! file_exists( $path ) ) {
			return $this->respond( array() );
		}

		$releases = $this->parse_releases( $this->changelog_section( (string) file_get_contents( $path ) ) );

		// Flatten each release's groups into an ordered list; flag the newest.
		foreach ( $releases as $i => &$release ) {
			$groups = array();
			foreach ( self::KIND_ORDER as $kind ) {
				if ( ! empty( $release['groups'][ $kind ] ) ) {
					$groups[] = array(
						'kind'  => $kind,
						'items' => $release['groups'][ $kind ],
					);
				}
			}
			$release['groups'] = $groups;
			$release['latest'] = ( 0 === $i );
		}
		unset( $release );

		return $this->respond( $releases );
	}

	/** Slice readme.txt down to its Changelog section. */
	private function changelog_section( string $text ): string {
		$start = strpos( $text, '== Changelog ==' );
		if ( false === $start ) {
			return $text;
		}

		$text = substr( $text, $start );
		// Stop at the next top-level section, if the changelog isn't last.
		$next = strpos( $text, "\n== ", 5 );

		return false !== $next ? substr( $text, 0, $next ) : $text;
	}

	/**
	 * Walk the section line by line, collecting one entry per release.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function parse_releases( string $text ): array {
		$releases = array();
		$current  = null;

		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}

			// Version header: `= Adminify - 4.2.21 (15-07-2026) =`.
			if ( preg_match( '/^=\s*(?:Adminify\s*-\s*)?([0-9][0-9.]*)\s*\(([^)]+)\)\s*=$/', $line, $m ) ) {
				if ( $current ) {
					$releases[] = $current;
				}
				$current = array(
					'version' => $m[1],
					'date'    => $this->format_changelog_date( $m[2] ),
					'ago'     => $this->relative_changelog_time( $m[2] ),
					'groups'  => array(),
				);
				continue;
			}

			if ( ! $current ) {
				continue;
			}

			$entry = ltrim( $line, "* \t" );
			if ( '' === $entry || '=' === $entry[0] ) {
				continue;
			}

			$kind = 'improved';
			if ( preg_match( '/^(Added|Improved|Updated|Fixed|Removed|Security)\s*:\s*(.*)$/i', $entry, $mm ) ) {
				$kind  = self::KIND_MAP[ strtolower( $mm[1] ) ];
				$entry = trim( $mm[2] );
			}

			$current['groups'][ $kind ][] = $entry;
		}

		if ( $current ) {
			$releases[] = $current;
		}

		return $releases;
	}

	/**
	 * Turn a `DD-MM-YYYY` changelog date into a timestamp.
	 *
	 * @return int|null
	 */
	private function parse_changelog_date( string $raw ) {
		$raw   = trim( $raw );
		$parts = preg_split( '/[-\/.]/', $raw );
		if ( 3 === count( $parts ) && 4 === strlen( $parts[2] ) ) {
			return mktime( 0, 0, 0, (int) $parts[1], (int) $parts[0], (int) $parts[2] );
		}

		$ts = strtotime( $raw );
		return $ts ?: null;
	}

	/** Localized `M j, Y`, or the raw string when it can't be parsed. */
	private function format_changelog_date( string $raw ): string {
		$ts = $this->parse_changelog_date( $raw );
		return $ts ? date_i18n( 'M j, Y', $ts ) : $raw;
	}

	/** "2 days ago", or empty when the date can't be parsed. */
	private function relative_changelog_time( string $raw ): string {
		$ts = $this->parse_changelog_date( $raw );
		if ( ! $ts ) {
			return '';
		}

		/* translators: %s: human-readable time difference, e.g. "2 days". */
		return sprintf( __( '%s ago', 'adminify' ), human_time_diff( $ts, current_time( 'timestamp' ) ) );
	}
}
