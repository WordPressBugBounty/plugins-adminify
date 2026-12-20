<?php
/**
 * Signing in to Google as a service account.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;

/**
 * A Google service account's key, and the hour-long access tokens it buys via a signed JWT.
 * Shared by Analytics and the Drive backup.
 */
final class ServiceAccount {

	/** Where a signed assertion is swapped for a token. */
	const TOKEN_URL = 'https://oauth2.googleapis.com/token';

	/**
	 * Read a key file, and say so when it is not one.
	 *
	 * @param string $json The key file's contents.
	 * @return array{client_email: string, private_key: string}|WP_Error
	 */
	public static function read( string $json ) {
		$key = json_decode( $json, true );

		if ( ! is_array( $key ) || 'service_account' !== ( $key['type'] ?? '' ) || empty( $key['client_email'] ) || empty( $key['private_key'] ) ) {
			return new WP_Error(
				'pxlbsadminify_service_account',
				__( 'This is not a service account’s JSON key. In Google Cloud, open the service account › Keys › Add key › JSON.', 'adminify' ),
				array( 'status' => 400 )
			);
		}

		if ( ! openssl_pkey_get_private( (string) $key['private_key'] ) ) {
			return new WP_Error( 'pxlbsadminify_service_account', __( 'The key’s private key could not be read.', 'adminify' ), array( 'status' => 400 ) );
		}

		return array(
			'client_email' => sanitize_email( (string) $key['client_email'] ),
			'private_key'  => (string) $key['private_key'],
		);
	}

	/**
	 * An access token for one scope: the kept one, or a new one.
	 *
	 * @param array<string, mixed> $key     The key, as read() gives it.
	 * @param string               $scope   What the token may do.
	 * @param string               $purpose What it is for, so one feature's token is not another's.
	 * @return string|WP_Error
	 */
	public static function token( array $key, string $scope, string $purpose ) {
		$cipher = Secret::key( $purpose );
		$name   = self::name( $scope, $purpose );
		$kept   = Secret::open( (string) get_transient( $name ), $cipher );

		if ( '' !== $kept ) {
			return $kept;
		}

		$reply = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => self::assertion( $key, $scope ),
				),
			)
		);

		if ( is_wp_error( $reply ) ) {
			return $reply;
		}

		$said = json_decode( (string) wp_remote_retrieve_body( $reply ), true );

		if ( ! is_array( $said ) || empty( $said['access_token'] ) ) {
			return new WP_Error(
				'pxlbsadminify_service_account_token',
				isset( $said['error_description'] )
					? (string) $said['error_description']
					: __( 'Google did not give an access token for this key.', 'adminify' ),
				array( 'status' => 502 )
			);
		}

		$token = (string) $said['access_token'];

		// Kept until shortly before it ends, sealed like any other secret.
		set_transient( $name, Secret::seal( $token, $cipher ), max( 60, (int) ( $said['expires_in'] ?? 3600 ) - 120 ) );

		return $token;
	}

	/**
	 * Throw away the kept token, because the key behind it changed.
	 *
	 * @param string $scope   What the token was for.
	 * @param string $purpose Whose it was.
	 * @return void
	 */
	public static function forget( string $scope, string $purpose ): void {
		delete_transient( self::name( $scope, $purpose ) );
	}

	/**
	 * Where one feature's token for one scope is kept.
	 *
	 * @param string $scope   What the token may do.
	 * @param string $purpose Whose it is.
	 * @return string
	 */
	private static function name( string $scope, string $purpose ): string {
		return 'pxlbsadminify_token_' . substr( md5( $purpose . '|' . $scope ), 0, 20 );
	}

	/**
	 * The signed request for a token: a JWT, RS256, from the key.
	 *
	 * @param array<string, mixed> $key   The key.
	 * @param string               $scope What the token may do.
	 * @return string
	 */
	public static function assertion( array $key, string $scope ): string {
		$now    = time();
		$encode = static fn ( $data ) => rtrim(
			strtr( base64_encode( is_string( $data ) ? $data : (string) wp_json_encode( $data ) ), '+/', '-_' ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- base64url, as JWT is written.
			'='
		);

		$unsigned = $encode(
			array(
				'alg' => 'RS256',
				'typ' => 'JWT',
			)
		) . '.' . $encode(
			array(
				'iss'   => $key['client_email'],
				'scope' => $scope,
				'aud'   => self::TOKEN_URL,
				'iat'   => $now,
				'exp'   => $now + HOUR_IN_SECONDS,
			)
		);

		$signature = '';
		openssl_sign( $unsigned, $signature, (string) $key['private_key'], OPENSSL_ALGO_SHA256 );

		return $unsigned . '.' . $encode( $signature );
	}
}
