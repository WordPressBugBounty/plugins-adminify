<?php
/**
 * PKCE (RFC 7636) verification — S256 only.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\OAuth
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\OAuth;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * PKCE helper.
 */
class PKCE
{
	/**
	 * Verify a code_verifier against the stored S256 code_challenge.
	 *
	 * Recomputes BASE64URL(SHA256(verifier)) and compares in constant time.
	 *
	 * @param string $code_verifier  The verifier presented at the token endpoint.
	 * @param string $code_challenge The challenge stored at authorize time.
	 * @return bool
	 */
	public static function verify(string $code_verifier, string $code_challenge): bool
	{
		if ('' === $code_verifier || '' === $code_challenge) {
			return false;
		}

		$computed = self::challenge($code_verifier);
		return hash_equals($code_challenge, $computed);
	}

	/**
	 * Compute the S256 challenge for a verifier: BASE64URL(SHA256(verifier)),
	 * unpadded.
	 *
	 * @param string $code_verifier
	 * @return string
	 */
	public static function challenge(string $code_verifier): string
	{
		return rtrim(strtr(base64_encode(hash('sha256', $code_verifier, true)), '+/', '-_'), '=');
	}
}
