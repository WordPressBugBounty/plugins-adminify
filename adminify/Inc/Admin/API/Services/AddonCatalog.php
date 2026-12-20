<?php
/**
 * The add-ons Adminify offers, and what can be done with them.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;
use WP_Error;

/**
 * The trusted add-on catalogue: what exists, what is installed, and where it may install from.
 * Files and URLs come from here, never the request, so a browser slug can't reach the upgrader.
 */
class AddonCatalog {

	/** Latest wordpress.org versions, cached for half a day. */
	const TRANSIENT = 'pxlbsadminify_addon_versions';

	/** Bundled catalogue, beside this class. */
	const SOURCE = __DIR__ . '/addons.json';

	/** Request-level cache of the parsed file. */
	private static $catalogue = null;

	/**
	 * The catalogue, keyed by slug, with each entry's download URL resolved.
	 * Local only: never asks wordpress.org, so the list renders at once.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$catalogue ) {
			return self::$catalogue;
		}

		$rows = is_readable( self::SOURCE ) ? wp_json_file_decode( self::SOURCE, array( 'associative' => true ) ) : array();
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return self::$catalogue = array();
		}

		$catalogue = array();

		foreach ( $rows as $row ) {
			if ( empty( $row['slug'] ) || empty( $row['download_link'] ) ) {
				continue;
			}

			$slug = (string) $row['slug'];

			if ( ! self::is_wporg( $row ) ) {
				// Anything hosted by us must state its version: the download URL carries it.
				if ( ! isset( $row['version'] ) ) {
					continue;
				}
				$row['download_link'] = add_query_arg( 'version', $row['version'], $row['download_link'] );
			}

			$catalogue[ $slug ] = $row;
		}

		return self::$catalogue = $catalogue;
	}

	/**
	 * Latest version of each add-on: hosted ones from the file, wordpress.org ones from its API.
	 * Slow on a cache miss (one remote request per add-on), so only the background versions route calls it.
	 *
	 * @return array<string, string> slug => latest version; a failed lookup is left out.
	 */
	public static function latest_versions(): array {
		$wporg = get_transient( self::TRANSIENT );

		if ( ! is_array( $wporg ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

			$wporg  = array();
			$failed = false;

			foreach ( self::all() as $slug => $addon ) {
				if ( ! self::is_wporg( $addon ) ) {
					continue;
				}

				$info = plugins_api( 'plugin_information', array( 'slug' => $slug ) );
				if ( is_wp_error( $info ) ) {
					$failed = true;
					continue;
				}

				$wporg[ $slug ] = (string) $info->version;
			}

			// Half a day; an hour when a lookup failed, so it is retried soon.
			set_transient( self::TRANSIENT, $wporg, $failed ? HOUR_IN_SECONDS : DAY_IN_SECONDS / 2 );
		}

		$versions = array();
		foreach ( self::all() as $slug => $addon ) {
			if ( isset( $wporg[ $slug ] ) ) {
				$versions[ $slug ] = $wporg[ $slug ];
			} elseif ( isset( $addon['version'] ) ) {
				$versions[ $slug ] = (string) $addon['version'];
			}
		}

		return $versions;
	}

	/**
	 * Whether the add-on installs from wordpress.org.
	 *
	 * @param array<string, mixed> $row Catalogue row.
	 */
	private static function is_wporg( array $row ): bool {
		return str_contains( (string) $row['download_link'], 'downloads.wordpress.org' );
	}

	/**
	 * The catalogue with each add-on's status folded in.
	 *
	 * @return array<string, array<string, mixed>> status: not-installed|installed|activated
	 */
	public static function with_status(): array {
		$addons    = self::all();
		$installed = self::installed_files();
		$active    = (array) get_option( 'active_plugins', array() );

		foreach ( $addons as $slug => $addon ) {
			$file = isset( $installed[ $slug ] ) ? $installed[ $slug ] : '';

			if ( '' === $file ) {
				$addons[ $slug ]['status'] = 'not-installed';
				continue;
			}

			$addons[ $slug ]['status'] = in_array( $file, $active, true ) ? 'activated' : 'installed';
		}

		return $addons;
	}

	/**
	 * Catalogue slugs that are installed and active. Reads the file, not the
	 * cached catalogue, so it never asks wordpress.org.
	 *
	 * @return string[]
	 */
	public static function active_slugs(): array {
		$rows      = is_readable( self::SOURCE ) ? wp_json_file_decode( self::SOURCE, array( 'associative' => true ) ) : array();
		$installed = self::installed_files();
		$active    = array();

		foreach ( (array) $rows as $row ) {
			$slug = (string) ( $row['slug'] ?? '' );

			if ( isset( $installed[ $slug ] ) && Utils::is_plugin_active( $installed[ $slug ] ) ) {
				$active[] = $slug;
			}
		}

		return $active;
	}

	/**
	 * Plugin folder => plugin file, matched on the exact folder name.
	 *
	 * @return array<string, string>
	 */
	public static function installed_files(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$files = array();

		foreach ( array_keys( get_plugins() ) as $file ) {
			$files[ dirname( $file ) ] = $file;
		}

		return $files;
	}

	/**
	 * Install and activate add-ons, skipping active ones and only activating installed ones.
	 * The caller's capabilities are already checked; this validates the slugs.
	 *
	 * @param array<int, string> $slugs Requested add-on slugs.
	 * @return array<string, string> slug => what happened to it.
	 */
	public static function install( array $slugs ): array {
		$addons  = self::with_status();
		$results = array();

		foreach ( $slugs as $slug ) {
			$slug = sanitize_key( (string) $slug );

			if ( '' === $slug || ! isset( $addons[ $slug ] ) ) {
				$results[ $slug ] = 'invalid';
				continue;
			}

			if ( 'activated' === $addons[ $slug ]['status'] ) {
				$results[ $slug ] = 'already-active';
				continue;
			}

			if ( 'installed' === $addons[ $slug ]['status'] ) {
				$activated        = self::activate( $slug );
				$results[ $slug ] = is_wp_error( $activated ) ? $activated->get_error_message() : 'activated';
				continue;
			}

			$installed        = self::install_from_catalogue( $slug );
			$results[ $slug ] = is_wp_error( $installed ) ? $installed->get_error_message() : 'installed';
		}

		return $results;
	}

	/**
	 * Activate an installed add-on.
	 *
	 * @param string $slug Add-on slug, already known to the catalogue.
	 * @return true|WP_Error
	 */
	public static function activate( string $slug ) {
		$installed = self::installed_files();

		if ( ! isset( $installed[ $slug ] ) ) {
			return new WP_Error( 'not_installed', __( 'Add-on is not installed.', 'adminify' ), array( 'status' => 404 ) );
		}

		if ( Utils::is_plugin_active( $installed[ $slug ] ) ) {
			return true;
		}

		$activated = activate_plugin( $installed[ $slug ] );

		return is_wp_error( $activated ) ? $activated : true;
	}

	/**
	 * Deactivate an add-on, leaving it installed.
	 *
	 * @param string $slug Add-on slug.
	 * @return true|WP_Error
	 */
	public static function deactivate( string $slug ) {
		if ( ! isset( self::all()[ $slug ] ) ) {
			return new WP_Error( 'invalid_slug', __( 'Invalid add-on.', 'adminify' ), array( 'status' => 400 ) );
		}

		$installed = self::installed_files();

		if ( ! isset( $installed[ $slug ] ) ) {
			return new WP_Error( 'not_installed', __( 'Add-on is not installed.', 'adminify' ), array( 'status' => 404 ) );
		}

		if ( Utils::is_plugin_active( $installed[ $slug ] ) ) {
			deactivate_plugins( $installed[ $slug ] );
		}

		return true;
	}

	/**
	 * Download and activate an add-on from its catalogue URL.
	 *
	 * @param string $slug Add-on slug, already known to the catalogue.
	 * @return true|WP_Error
	 */
	private static function install_from_catalogue( string $slug ) {
		$source = self::all()[ $slug ]['download_link'] ?? '';

		if ( '' === $source ) {
			return new WP_Error( 'no_source', __( 'This add-on has no download source.', 'adminify' ), array( 'status' => 400 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

		$upgrader = new \Plugin_Upgrader( new \WP_Upgrader_Skin() );
		$result   = $upgrader->install( $source );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( empty( $result ) || empty( $upgrader->result['destination_name'] ) ) {
			return new WP_Error( 'install_failed', __( 'The add-on could not be installed.', 'adminify' ), array( 'status' => 500 ) );
		}

		// Activate what was actually unpacked, rather than assuming the folder
		// matches the slug.
		$folder    = (string) $upgrader->result['destination_name'];
		$installed = get_plugins( '/' . $folder );

		if ( empty( $installed ) ) {
			return new WP_Error( 'install_failed', __( 'The add-on could not be installed.', 'adminify' ), array( 'status' => 500 ) );
		}

		$activated = activate_plugin( $folder . '/' . key( $installed ) );

		return is_wp_error( $activated ) ? $activated : true;
	}

	/**
	 * Forget the cached wordpress.org versions; only for "check for updates".
	 */
	public static function flush(): void {
		delete_transient( self::TRANSIENT );
	}
}
