<?php
/**
 * The Claude subscription: the Claude Code CLI on this server and its token.
 *
 * @package PXLBSAdminify\Inc\Admin\ApiKeys
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\ApiKeys;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ClaudeCliClient;
use WP_Error;

/**
 * The Claude subscription (CLI binary and sealed token), set up on Settings › API Keys.
 */
final class Subscription {

	/** `binary` (a path; '' = auto-detect) and `token` (sealed; '' = ambient login). */
	const OPTION = 'pxlbsadminify_claude_subscription';

	/** @var array{binary: string, token: string}|null */
	private static $stored = null;

	/**
	 * The claude binary: the stored path if it runs, else the first one found.
	 *
	 * @return string '' when there is none.
	 */
	public static function binary(): string {
		return ClaudeCliClient::detect_binary( self::stored()['binary'] );
	}

	/** @return string The setup-token, '' for the CLI's own login. */
	public static function token(): string {
		$sealed = self::stored()['token'];

		return '' !== $sealed ? ApiKeys::open( $sealed ) : '';
	}

	/** @return bool */
	public static function has_token(): bool {
		return '' !== self::token();
	}

	/**
	 * Store or ('') remove the setup-token.
	 *
	 * @param string $token The token.
	 * @return true|WP_Error
	 */
	public static function set_token( string $token ) {
		$sealed = '';
		if ( '' !== $token ) {
			$sealed = ApiKeys::seal( $token );
			if ( is_wp_error( $sealed ) ) {
				return $sealed;
			}
		}

		self::save( array( 'token' => $sealed ) + self::stored() );

		return true;
	}

	/**
	 * @return array{binary: string, token: string}
	 */
	private static function stored(): array {
		if ( null !== self::$stored ) {
			return self::$stored;
		}

		$stored = get_option( self::OPTION, null );
		if ( ! is_array( $stored ) ) {
			$legacy = (array) get_option( ApiKeys::LEGACY_OPTION, array() );
			$stored = array(
				'binary' => (string) ( $legacy['cli_binary'] ?? '' ),
				'token'  => (string) ( $legacy['cli_token'] ?? '' ),
			);
			self::save( $stored );
		}

		self::$stored = array(
			'binary' => (string) ( $stored['binary'] ?? '' ),
			'token'  => (string) ( $stored['token'] ?? '' ),
		);

		return self::$stored;
	}

	/**
	 * @param array{binary: string, token: string} $stored What to keep.
	 */
	private static function save( array $stored ): void {
		self::$stored = $stored;
		update_option( self::OPTION, $stored, false );
	}
}
