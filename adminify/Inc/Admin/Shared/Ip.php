<?php
/**
 * Where a request came from, and whether that is one of the addresses asked about.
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
 * The connecting address, and matching it against exact IPs or CIDR ranges (IPv4 and IPv6).
 * Uses `REMOTE_ADDR` unless told otherwise, since forwarded headers are caller-controlled.
 */
final class Ip {

	/** The headers a proxy may name the visitor in. */
	const FORWARDED = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' );

	/**
	 * Who may speak for a visitor: a proxy on the same machine or network, and Cloudflare.
	 * Any other proxy is added with the `pxlbsadminify_trusted_proxies` filter.
	 */
	const LOCAL = array(
		'127.0.0.0/8',
		'10.0.0.0/8',
		'172.16.0.0/12',
		'192.168.0.0/16',
		'::1/128',
		'fc00::/7',
	);

	/** Cloudflare's edge (cloudflare.com/ips): the only sender of CF-Connecting-IP that is believed. */
	const CLOUDFLARE = array(
		'173.245.48.0/20',
		'103.21.244.0/22',
		'103.22.200.0/22',
		'103.31.4.0/22',
		'141.101.64.0/18',
		'108.162.192.0/18',
		'190.93.240.0/20',
		'188.114.96.0/20',
		'197.234.240.0/22',
		'198.41.128.0/17',
		'162.158.0.0/15',
		'104.16.0.0/13',
		'104.24.0.0/14',
		'172.64.0.0/13',
		'131.0.72.0/22',
		'2400:cb00::/32',
		'2606:4700::/32',
		'2803:f800::/32',
		'2405:b500::/32',
		'2405:8100::/32',
		'2a06:98c0::/29',
		'2c0f:f248::/32',
	);

	/**
	 * The address this request came from.
	 *
	 * @param bool $behind_proxy Whether the site sits behind a proxy that
	 *                           rewrites the forwarded-for headers.
	 * @return string The address, or '' when there is none to trust.
	 */
	public static function current( bool $behind_proxy = false ): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.

		$remote = self::bare( $remote );

		/**
		 * Filter the addresses and CIDR ranges whose forwarded headers are believed.
		 *
		 * @since 5.0.0
		 *
		 * @param string[] $proxies Private and loopback ranges, and Cloudflare's.
		 */
		$proxies = (array) apply_filters( 'pxlbsadminify_trusted_proxies', array_merge( self::LOCAL, self::CLOUDFLARE ) );

		// Anybody can send these headers: they count only when a proxy sent the request.
		if ( $behind_proxy && self::listed( $remote, $proxies ) ) {
			$from = '';

			// Cloudflare's own header, from Cloudflare only: any other proxy passes on whatever a visitor wrote in it.
			if ( self::listed( $remote, self::CLOUDFLARE ) ) {
				$from = self::header( 'HTTP_CF_CONNECTING_IP' );
			}

			// A chain, each proxy adding who it heard from: the last one that is not a proxy
			// itself is the visitor. What stands before it is the visitor's word.
			if ( '' === $from && ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				$said = array_reverse( explode( ',', (string) wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.

				foreach ( $said as $hop ) {
					$hop = self::bare( (string) $hop );
					if ( ! self::valid( $hop ) ) {
						break;
					}
					$from = $hop;
					if ( ! self::listed( $hop, $proxies ) ) {
						break;
					}
				}
			}

			// A proxy that names the visitor in this header alone.
			if ( '' === $from ) {
				$from = self::header( 'HTTP_X_REAL_IP' );
			}

			if ( '' !== $from ) {
				$remote = $from;
			}
		}

		return self::valid( $remote ) ? $remote : '';
	}

	/**
	 * One address out of a header, or '' when it holds none.
	 *
	 * @param string $name The $_SERVER key.
	 * @return string
	 */
	private static function header( string $name ): string {
		$value = isset( $_SERVER[ $name ] ) ? self::bare( (string) wp_unslash( $_SERVER[ $name ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated here.

		return self::valid( $value ) ? $value : '';
	}

	/**
	 * An address as written by a proxy, without what some add to it: a port, or IPv4 inside IPv6.
	 *
	 * @param string $address e.g. `203.0.113.9:5123`, `[2001:db8::1]:443`, `::ffff:10.0.0.5`.
	 * @return string
	 */
	private static function bare( string $address ): string {
		$address = trim( $address );

		if ( preg_match( '/^\[([0-9a-f:.]+)\](?::\d+)?$/i', $address, $match ) ) {
			$address = $match[1];
		} elseif ( preg_match( '/^(\d{1,3}(?:\.\d{1,3}){3}):\d+$/', $address, $match ) ) {
			$address = $match[1];
		}

		return 0 === stripos( $address, '::ffff:' ) && false !== strpos( $address, '.' ) ? substr( $address, 7 ) : $address;
	}

	/**
	 * Whether an address is one of the ones listed.
	 *
	 * @param string             $ip    The address.
	 * @param array<int, string> $rules Addresses and CIDR ranges.
	 * @return bool
	 */
	public static function listed( string $ip, array $rules ): bool {
		foreach ( $rules as $rule ) {
			if ( self::matches( $ip, (string) $rule ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an address is this rule: the same address, or inside its range.
	 *
	 * @param string $ip   The address.
	 * @param string $rule An address, or a CIDR range.
	 * @return bool
	 */
	public static function matches( string $ip, string $rule ): bool {
		$ip   = trim( $ip );
		$rule = trim( $rule );

		if ( '' === $ip || '' === $rule ) {
			return false;
		}

		if ( false === strpos( $rule, '/' ) ) {
			$one = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a bad address is the answer here, not a warning.
			$two = @inet_pton( $rule ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- same.

			return false !== $one && false !== $two && $one === $two;
		}

		list( $network, $bits ) = array_pad( explode( '/', $rule, 2 ), 2, '' );

		$address = @inet_pton( $ip ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- same.
		$range   = @inet_pton( trim( $network ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- same.

		// Different lengths are IPv4 against IPv6, which never match.
		if ( false === $address || false === $range || strlen( $address ) !== strlen( $range ) ) {
			return false;
		}

		$bits = trim( (string) $bits );

		if ( '' === $bits || ! ctype_digit( $bits ) || (int) $bits > strlen( $range ) * 8 ) {
			return false;
		}

		$bits = (int) $bits;

		$whole = intdiv( $bits, 8 );
		$spare = $bits % 8;

		if ( $whole > 0 && 0 !== strncmp( $address, $range, $whole ) ) {
			return false;
		}

		if ( 0 === $spare ) {
			return true;
		}

		$mask = 0xFF << ( 8 - $spare ) & 0xFF;

		return ( ord( $address[ $whole ] ) & $mask ) === ( ord( $range[ $whole ] ) & $mask );
	}

	/**
	 * The server's own address, or '' when the server does not say.
	 *
	 * @return string
	 */
	public static function server(): string {
		foreach ( array( 'SERVER_ADDR', 'LOCAL_ADDR' ) as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				return sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			}
		}
		return '';
	}

	/**
	 * The lines of a list, as addresses — blank lines and anything after a
	 * `#` dropped, so a list can be annotated.
	 *
	 * @param string $list One rule a line.
	 * @return array<int, string>
	 */
	public static function rules( string $list ): array {
		$out = array();

		foreach ( preg_split( '/\R/', $list ) as $line ) {
			$line = trim( (string) preg_replace( '/#.*$/', '', (string) $line ) );

			if ( '' !== $line ) {
				$out[] = $line;
			}
		}

		return $out;
	}

	/**
	 * Whether a line is an address or a range this can act on.
	 *
	 * @param string $rule The line.
	 * @return bool
	 */
	public static function is_rule( string $rule ): bool {
		$rule = trim( $rule );

		if ( false === strpos( $rule, '/' ) ) {
			return self::valid( $rule );
		}

		list( $network, $bits ) = array_pad( explode( '/', $rule, 2 ), 2, '' );
		$network                = trim( $network );
		$bits                   = trim( $bits );

		if ( ! self::valid( $network ) || '' === $bits || ! ctype_digit( $bits ) ) {
			return false;
		}

		$most = false === strpos( $network, ':' ) ? 32 : 128;

		return (int) $bits >= 0 && (int) $bits <= $most;
	}

	/**
	 * @param string $ip The address.
	 * @return bool
	 */
	private static function valid( string $ip ): bool {
		return '' !== $ip && false !== filter_var( $ip, FILTER_VALIDATE_IP );
	}
}
