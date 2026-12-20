<?php
/**
 * The site's AI provider keys, kept in one place.
 *
 * @package PXLBSAdminify\Inc\Admin\ApiKeys
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\ApiKeys;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Secret;
use WP_Error;

/**
 * One API key per provider, set on Settings › API Keys and shared by every AI feature.
 * Keys are sealed in the database and never sent back to the browser beyond their last four characters.
 */
final class ApiKeys {

	/** provider => sealed key. */
	const OPTION = 'pxlbsadminify_api_keys';

	/** Where the AI Assistant kept them before. */
	const LEGACY_OPTION = 'jltwp_adminify_ai_assistant';

	/** @var array<string, string>|null */
	private static $sealed = null;

	/**
	 * Every provider a key can be added for; `uses` is 'text' (assistant, alt text) and/or 'image'.
	 *
	 * @return array<string, array{label: string, keys_url: string, uses: string[]}>
	 */
	public static function providers(): array {
		return array(
			'anthropic'  => array(
				'label'    => 'Claude',
				'keys_url' => 'https://console.anthropic.com/settings/keys',
				'uses'     => array( 'text' ),
			),
			'openai'     => array(
				'label'    => 'OpenAI',
				'keys_url' => 'https://platform.openai.com/api-keys',
				'uses'     => array( 'text', 'image' ),
			),
			'google'     => array(
				'label'    => 'Google Gemini',
				'keys_url' => 'https://aistudio.google.com/apikey',
				'uses'     => array( 'text', 'image' ),
			),
			'deepseek'   => array(
				'label'    => 'DeepSeek',
				'keys_url' => 'https://platform.deepseek.com/api_keys',
				'uses'     => array( 'text' ),
			),
			'xai'        => array(
				'label'    => 'xAI Grok',
				'keys_url' => 'https://console.x.ai',
				'uses'     => array( 'text', 'image' ),
			),
			// One key for many providers' models, through one OpenAI-style API.
			'openrouter' => array(
				'label'    => 'OpenRouter',
				'keys_url' => 'https://openrouter.ai/keys', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- a link to the provider's key page.
				'uses'     => array( 'text', 'image' ),
			),
		);
	}

	/**
	 * A provider's key, for server-side use only.
	 *
	 * @param string $provider Provider id.
	 * @return string '' when there is none.
	 */
	public static function get( string $provider ): string {
		$sealed = self::sealed();

		return isset( $sealed[ $provider ] ) ? self::open( $sealed[ $provider ] ) : '';
	}

	/**
	 * @param string $provider Provider id.
	 * @return bool
	 */
	public static function has( string $provider ): bool {
		return '' !== self::get( $provider );
	}

	/**
	 * The providers that have a key, optionally only those good for one use.
	 *
	 * @param string $use '' for any, else 'text' or 'image'.
	 * @return array<string, string> Provider => label.
	 */
	public static function configured( string $use = '' ): array {
		$out = array();
		foreach ( self::providers() as $id => $meta ) {
			if ( ( '' === $use || in_array( $use, $meta['uses'], true ) ) && self::has( $id ) ) {
				$out[ $id ] = $meta['label'];
			}
		}

		return $out;
	}

	/**
	 * Store, replace or ('' ) remove a provider's key.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      The key; '' removes it.
	 * @return true|WP_Error
	 */
	public static function set( string $provider, string $key ) {
		if ( ! isset( self::providers()[ $provider ] ) ) {
			return new WP_Error( 'pxlbsadminify_api_keys_provider', __( 'Unknown provider.', 'adminify' ), array( 'status' => 400 ) );
		}

		$sealed = self::sealed();
		if ( '' === $key ) {
			unset( $sealed[ $provider ] );
		} else {
			$cipher = self::seal( $key );
			if ( is_wp_error( $cipher ) ) {
				return $cipher;
			}
			$sealed[ $provider ] = $cipher;
		}

		self::$sealed = $sealed;
		update_option( self::OPTION, $sealed, false );

		return true;
	}

	/**
	 * The last four characters, so a key can be told apart without showing it.
	 *
	 * @param string $provider Provider id.
	 * @return string
	 */
	public static function hint( string $provider ): string {
		$key = self::get( $provider );

		return strlen( $key ) > 8 ? substr( $key, -4 ) : '';
	}

	/**
	 * Ask the provider whether it takes a key: its model list, which costs
	 * nothing and answers 401 to a bad key.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      The key to try.
	 * @return true|WP_Error
	 */
	public static function test( string $provider, string $key ) {
		$headers = array();
		switch ( $provider ) {
			case 'anthropic':
				$url     = 'https://api.anthropic.com/v1/models'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				$headers = array(
					'x-api-key'         => $key,
					'anthropic-version' => '2023-06-01',
				);
				break;
			case 'google':
				$url     = 'https://generativelanguage.googleapis.com/v1beta/models'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				$headers = array( 'x-goog-api-key' => $key );
				break;
			case 'deepseek':
				$url = 'https://api.deepseek.com/models'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				break;
			case 'xai':
				$url = 'https://api.x.ai/v1/models'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				break;
			case 'openai':
				$url = 'https://api.openai.com/v1/models'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				break;
			case 'openrouter':
				// Its model list is public; this answers 401 to a bad key.
				$url = 'https://openrouter.ai/api/v1/key'; // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				break;
			default:
				return new WP_Error( 'pxlbsadminify_api_keys_provider', __( 'Unknown provider.', 'adminify' ), array( 'status' => 400 ) );
		}
		if ( ! $headers ) {
			$headers = array( 'Authorization' => 'Bearer ' . $key );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => $headers,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 === $code ) {
			return true;
		}

		$body    = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$message = is_array( $body ) && isset( $body['error']['message'] ) ? (string) $body['error']['message'] : '';

		return new WP_Error(
			'pxlbsadminify_api_keys_rejected',
			'' !== $message
				? $message
				/* translators: %d: HTTP status code. */
				: sprintf( __( 'The provider turned the key down (HTTP %d).', 'adminify' ), $code ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Seal a secret. Refuses to store plain text: a server without OpenSSL
	 * gets an error, not a key kept in the clear.
	 *
	 * @param string $plain The secret.
	 * @return string|WP_Error
	 */
	public static function seal( string $plain ) {
		$sealed = Secret::seal( $plain, Secret::key( self::PURPOSE ) );
		if ( '' === $sealed ) {
			return new WP_Error( 'pxlbsadminify_api_keys_seal', __( 'This server cannot encrypt, so the key cannot be stored safely.', 'adminify' ), array( 'status' => 500 ) );
		}

		return 'enc2:' . $sealed;
	}

	/**
	 * Open what seal() made — and the older CBC format, read-only.
	 *
	 * @param string $stored Sealed.
	 * @return string '' when it cannot be opened.
	 */
	public static function open( string $stored ): string {
		if ( 0 === strpos( $stored, 'enc2:' ) ) {
			return Secret::unseal( substr( $stored, 5 ), self::PURPOSE, self::crypto_key() )['plain'];
		}
		if ( 0 === strpos( $stored, 'enc:' ) && function_exists( 'openssl_decrypt' ) ) {
			$raw = base64_decode( substr( $stored, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- binary ciphertext, stored as text.
			if ( false === $raw || strlen( $raw ) < 17 ) {
				return '';
			}
			$plain = openssl_decrypt( substr( $raw, 16 ), 'aes-256-cbc', self::crypto_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 16 ) );

			return false === $plain ? '' : $plain;
		}

		return '';
	}

	/**
	 * The keys as stored, moving them over from the AI Assistant's option on
	 * first read.
	 *
	 * @return array<string, string>
	 */
	private static function sealed(): array {
		if ( null !== self::$sealed ) {
			return self::$sealed;
		}

		$stored = get_option( self::OPTION, null );
		if ( is_array( $stored ) ) {
			self::$sealed = array_filter( $stored, 'is_string' );

			return self::$sealed;
		}

		$legacy = (array) get_option( self::LEGACY_OPTION, array() );
		$sealed = isset( $legacy['api_keys'] ) && is_array( $legacy['api_keys'] ) ? array_filter( $legacy['api_keys'], 'is_string' ) : array();
		// The first version kept one key, for the provider then chosen.
		if ( ! empty( $legacy['api_key'] ) && is_string( $legacy['api_key'] ) ) {
			$provider = ! empty( $legacy['provider'] ) ? (string) $legacy['provider'] : 'anthropic';
			$sealed  += array( $provider => $legacy['api_key'] );
		}
		$sealed = array_intersect_key( $sealed, self::providers() );

		self::$sealed = $sealed;
		update_option( self::OPTION, $sealed, false );

		return $sealed;
	}

	/**
	 * The keys were sealed with this before they moved here, so it stays:
	 * a key moved over opens as it is.
	 *
	 * @return string 32 bytes.
	 */
	/** What these secrets are, for the key that seals them. */
	const PURPOSE = 'adminify-ai-assistant';

	/**
	 * The key these secrets were sealed with before the plugin kept a master
	 * key of its own. Read-only: unseal() takes it, seal() no longer uses it.
	 *
	 * @return string 32 bytes.
	 */
	private static function crypto_key(): string {
		$salt  = defined( 'AUTH_KEY' ) ? AUTH_KEY : '';
		$salt .= defined( 'AUTH_SALT' ) ? AUTH_SALT : '';
		if ( '' === $salt ) {
			$salt = wp_salt( 'auth' );
		}

		return hash( 'sha256', 'adminify-ai-assistant' . $salt, true );
	}
}
