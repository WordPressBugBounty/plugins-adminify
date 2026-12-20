<?php
/**
 * Secrets kept in the database, encrypted.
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
 * AES-256-GCM sealing with per-purpose keys derived from the plugin's own master key.
 * Not WordPress salts, which get rotated; define `PXLBSADMINIFY_SECRET_KEY` to keep the key out of the DB.
 */
final class Secret {

	/** Where the master key is kept when no constant names one. */
	const MASTER = 'pxlbsadminify_secret';

	/**
	 * @return bool Whether this server can seal.
	 */
	public static function available(): bool {
		return function_exists( 'openssl_encrypt' ) && in_array( 'aes-256-gcm', array_map( 'strtolower', (array) openssl_get_cipher_methods() ), true );
	}

	/**
	 * A key for one purpose, from this plugin's master key.
	 *
	 * @param string $purpose What the secrets it seals are, e.g. 'adminify-google-analytics'.
	 * @return string 32 bytes.
	 */
	public static function key( string $purpose ): string {
		return hash_hmac( 'sha256', $purpose, self::master(), true );
	}

	/**
	 * The key secrets were sealed with before the master key existed; unseal() re-seals on read.
	 *
	 * @param string $purpose What the secrets it seals are.
	 * @return string 32 bytes.
	 */
	public static function legacy_key( string $purpose ): string {
		return hash( 'sha256', wp_salt( 'secure_auth' ) . '|' . $purpose, true );
	}

	/**
	 * Open a secret, whichever key it was sealed with.
	 *
	 * @param string $sealed  From seal().
	 * @param string $purpose What the secret is for.
	 * @param string $legacy  An older key to try, where the caller had one of its own.
	 * @return array{plain: string, legacy: bool} The secret, and whether it
	 *         came from the older key, so the caller should re-seal it.
	 */
	public static function unseal( string $sealed, string $purpose, string $legacy = '' ): array {
		$plain = self::open( $sealed, self::key( $purpose ) );

		if ( '' !== $plain ) {
			return array(
				'plain'  => $plain,
				'legacy' => false,
			);
		}

		foreach ( array( $legacy, self::legacy_key( $purpose ) ) as $older ) {
			if ( '' === $older ) {
				continue;
			}

			$plain = self::open( $sealed, $older );

			if ( '' !== $plain ) {
				return array(
					'plain'  => $plain,
					'legacy' => true,
				);
			}
		}

		return array(
			'plain'  => '',
			'legacy' => false,
		);
	}

	/**
	 * The master key: a constant when wp-config names one, otherwise 32
	 * random bytes made once and kept for the network.
	 *
	 * @return string 32 bytes.
	 */
	private static function master(): string {
		if ( defined( 'PXLBSADMINIFY_SECRET_KEY' ) && '' !== (string) PXLBSADMINIFY_SECRET_KEY ) {
			return hash( 'sha256', (string) PXLBSADMINIFY_SECRET_KEY, true );
		}

		$stored = (string) get_site_option( self::MASTER, '' );
		$raw    = '' !== $stored ? base64_decode( $stored, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary key, stored as text.

		if ( is_string( $raw ) && 32 === strlen( $raw ) ) {
			return $raw;
		}

		$raw = random_bytes( 32 );
		update_site_option( self::MASTER, base64_encode( $raw ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- see above.

		return $raw;
	}

	/**
	 * @param string $plain The secret.
	 * @param string $key   32 bytes.
	 * @return string Sealed, or '' when it cannot be.
	 */
	public static function seal( string $plain, string $key ): string {
		if ( ! self::available() ) {
			return '';
		}
		$nonce  = random_bytes( 12 );
		$tag    = '';
		$sealed = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag );

		return false === $sealed ? '' : base64_encode( $nonce . $tag . $sealed ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary ciphertext, stored as text.
	}

	/**
	 * @param string $sealed From seal().
	 * @param string $key    The key it was sealed with.
	 * @return string The secret, or '' when it cannot be opened.
	 */
	public static function open( string $sealed, string $key ): string {
		$raw = '' !== $sealed && self::available() ? base64_decode( $sealed, true ) : false; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- see seal().
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );

		return false === $plain ? '' : $plain;
	}
}
