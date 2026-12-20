<?php
/**
 * The site's setup: Settings › System Info's cards, and the admin footer's readings.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Ip;

/**
 * Server and WordPress readings. A tick marks a value that meets Adminify's
 * minimum, a cross one that misses it.
 */
class SystemInfo {

	/**
	 * The four cards Settings › System Info shows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function report(): array {
		return array(
			$this->section( 'WordPress Environment', $this->wordpress() ),
			$this->section( 'Server Requirements', $this->server() ),
			$this->section( 'PHP Extensions', $this->extensions() ),
			$this->plugins(),
		);
	}

	/**
	 * The server's IP address, or '' when the server does not say.
	 *
	 * @return string
	 */
	public function ip_address(): string {
		return Ip::server();
	}

	/**
	 * Memory this request peaked at against PHP's limit. Limit and percent are null when unlimited.
	 *
	 * @return array{limit: int|null, used: int, percent: int|null}
	 */
	public function memory(): array {
		$raw   = (string) ini_get( 'memory_limit' );
		$limit = '-1' === $raw || '' === $raw ? null : wp_convert_hr_to_bytes( $raw );
		$used  = memory_get_peak_usage( true );

		return array(
			'limit'   => $limit,
			'used'    => $used,
			'percent' => $limit ? (int) round( $used / $limit * 100 ) : null,
		);
	}

	/**
	 * WordPress Environment card.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function wordpress(): array {
		$uploads = wp_upload_dir();

		return array(
			$this->field( 'Home URL', home_url() ),
			$this->field( 'Site URL', site_url() ),
			$this->field( 'WP Version', get_bloginfo( 'version' ), version_compare( get_bloginfo( 'version' ), '6.2', '>=' ) ),
			$this->field( 'WP Multisite', is_multisite() ? 'Enabled' : 'Disabled' ),
			$this->field( 'WP Memory Limit', WP_MEMORY_LIMIT, $this->at_least( WP_MEMORY_LIMIT, 64 * MB_IN_BYTES ) ),
			$this->field( 'WP Path', ABSPATH ),
			$this->field( 'Writable Uploads Folder', wp_is_writable( $uploads['basedir'] ) ? 'Writable' : 'Not Writable', wp_is_writable( $uploads['basedir'] ) ),
			$this->field( 'WP Debug Mode', defined( 'WP_DEBUG' ) && WP_DEBUG ? 'Enabled' : 'Disabled' ),
			$this->field( 'Language', get_locale() ),
		);
	}

	/**
	 * Server Requirements card.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function server(): array {
		global $wpdb;

		$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$memory   = (string) ini_get( 'memory_limit' );
		$time     = (int) ini_get( 'max_execution_time' );
		$vars     = (int) ini_get( 'max_input_vars' );
		$upload   = wp_max_upload_size();

		return array(
			$this->field( 'Server Info', '' !== $software ? $software : 'Unknown' ),
			$this->field( 'PHP Version', PHP_VERSION, version_compare( PHP_VERSION, '7.4', '>=' ) ),
			$this->field( 'PHP Memory Limit', $memory, '-1' === $memory || $this->at_least( $memory, 128 * MB_IN_BYTES ) ),
			$this->field( 'PHP Post Max Size', (string) ini_get( 'post_max_size' ), $this->at_least( (string) ini_get( 'post_max_size' ), 8 * MB_IN_BYTES ) ),
			// 0 means no limit.
			$this->field( 'PHP Time Limit', (string) $time, 0 === $time || $time >= 30 ),
			$this->field( 'PHP Max Input Vars', (string) $vars, $vars >= 1000 ),
			$this->field( 'MySQL Version', (string) $wpdb->db_version(), version_compare( (string) $wpdb->db_version(), '5.6', '>=' ) ),
			$this->field( 'Max Upload Size', size_format( $upload ), $upload >= 2 * MB_IN_BYTES ),
		);
	}

	/**
	 * PHP Extensions card.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function extensions(): array {
		$rows   = array(
			'cURL'        => function_exists( 'curl_version' ),
			'fsockopen'   => function_exists( 'fsockopen' ),
			'SOAP Client' => class_exists( 'SoapClient' ),
			'Suhosin'     => extension_loaded( 'suhosin' ),
		);
		$fields = array();
		foreach ( $rows as $label => $on ) {
			$fields[] = $this->field( $label, $on ? 'Supported' : 'Not Installed', $on );
		}
		return $fields;
	}

	/**
	 * Active plugins, network-activated ones included.
	 *
	 * @return array<string, mixed>
	 */
	private function plugins(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$fields = array();
		foreach ( get_plugins() as $file => $plugin ) {
			if ( in_array( $file, $active, true ) ) {
				$author   = wp_strip_all_tags( $plugin['Author'] );
				$fields[] = $this->field(
					$plugin['Name'],
					sprintf( 'by %s – v%s', $author, $plugin['Version'] ),
					null,
					/* translators: 1: plugin author, 2: plugin version. */
					sprintf( __( 'by %1$s – v%2$s', 'adminify' ), $author, $plugin['Version'] )
				);
			}
		}

		return $this->section(
			sprintf( 'Active Plugins (%d)', count( $fields ) ),
			$fields,
			/* translators: %d: number of active plugins. */
			sprintf( __( 'Active Plugins (%d)', 'adminify' ), count( $fields ) )
		);
	}

	/**
	 * Whether a php.ini size such as "256M" is at least so many bytes.
	 *
	 * @param string $size  Size as php.ini writes it.
	 * @param int    $bytes Minimum.
	 * @return bool
	 */
	private function at_least( string $size, int $bytes ): bool {
		return wp_convert_hr_to_bytes( $size ) >= $bytes;
	}

	/**
	 * The screen's words for a label or value; the copied report keeps the English.
	 *
	 * @param string $english Label or value.
	 * @return string
	 */
	private function shown( string $english ): string {
		$words = array(
			'WordPress Environment'   => __( 'WordPress Environment', 'adminify' ),
			'Server Requirements'     => __( 'Server Requirements', 'adminify' ),
			'PHP Extensions'          => __( 'PHP Extensions', 'adminify' ),
			'Home URL'                => __( 'Home URL', 'adminify' ),
			'Site URL'                => __( 'Site URL', 'adminify' ),
			'WP Version'              => __( 'WP Version', 'adminify' ),
			'WP Multisite'            => __( 'WP Multisite', 'adminify' ),
			'WP Memory Limit'         => __( 'WP Memory Limit', 'adminify' ),
			'WP Path'                 => __( 'WP Path', 'adminify' ),
			'Writable Uploads Folder' => __( 'Writable Uploads Folder', 'adminify' ),
			'WP Debug Mode'           => __( 'WP Debug Mode', 'adminify' ),
			'Language'                => __( 'Language', 'adminify' ),
			'Server Info'             => __( 'Server Info', 'adminify' ),
			'PHP Version'             => __( 'PHP Version', 'adminify' ),
			'PHP Memory Limit'        => __( 'PHP Memory Limit', 'adminify' ),
			'PHP Post Max Size'       => __( 'PHP Post Max Size', 'adminify' ),
			'PHP Time Limit'          => __( 'PHP Time Limit', 'adminify' ),
			'PHP Max Input Vars'      => __( 'PHP Max Input Vars', 'adminify' ),
			'MySQL Version'           => __( 'MySQL Version', 'adminify' ),
			'Max Upload Size'         => __( 'Max Upload Size', 'adminify' ),
			'SOAP Client'             => __( 'SOAP Client', 'adminify' ),
			'Enabled'                 => _x( 'Enabled', 'system info value', 'adminify' ),
			'Disabled'                => _x( 'Disabled', 'system info value', 'adminify' ),
			'Writable'                => __( 'Writable', 'adminify' ),
			'Not Writable'            => __( 'Not Writable', 'adminify' ),
			'Unknown'                 => __( 'Unknown', 'adminify' ),
			'Supported'               => __( 'Supported', 'adminify' ),
			'Not Installed'           => __( 'Not Installed', 'adminify' ),
		);
		return $words[ $english ] ?? $english;
	}

	/**
	 * One row: English for the support report, `shown_*` for the screen.
	 *
	 * @param string      $label Row label.
	 * @param string      $value Row value.
	 * @param bool|null   $ok    Meets the minimum; null when there is none.
	 * @param string|null $shown Value on screen; defaults to shown( $value ).
	 * @return array<string, mixed>
	 */
	private function field( string $label, string $value, $ok = null, ?string $shown = null ): array {
		return array(
			'label'       => $label,
			'value'       => $value,
			'ok'          => $ok,
			'shown_label' => $this->shown( $label ),
			'shown_value' => $shown ?? $this->shown( $value ),
		);
	}

	/**
	 * One card.
	 *
	 * @param string                           $label  Card title.
	 * @param array<int, array<string, mixed>> $fields Rows.
	 * @param string|null                      $shown  Title on screen; defaults to shown( $label ).
	 * @return array<string, mixed>
	 */
	private function section( string $label, array $fields, ?string $shown = null ): array {
		return array(
			'label'       => $label,
			'shown_label' => $shown ?? $this->shown( $label ),
			'fields'      => $fields,
		);
	}
}
