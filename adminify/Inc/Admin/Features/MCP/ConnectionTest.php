<?php
/**
 * The panel's "Test connection": what stops an AI client connecting, found from the site's side.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Each check answers pass, warn or fail, with what to do about it.
 */
class ConnectionTest
{
	/** The probe route: answers only whether an Authorization header reached PHP. */
	const PROBE = '/probe';

	/** @return array<int,array{id:string,label:string,status:string,message:string}> */
	public static function run(): array
	{
		$checks = [self::enabled(), self::https(), self::reachable(), self::permalinks()];
		if (!Settings::is_enabled()) {
			return $checks; // Off, the endpoint answers nothing worth testing.
		}

		$endpoint = self::loopback('POST', rest_url(MCP::REST_NAMESPACE . '/mcp'), [
			'Authorization' => 'Bearer adminify-connection-test',
			'Content-Type'  => 'application/json',
			'Accept'        => 'application/json, text/event-stream',
		], '{"jsonrpc":"2.0","id":1,"method":"ping"}');

		// The site cannot call itself: the other loopback checks would only repeat that.
		if (is_wp_error($endpoint)) {
			$checks[] = self::check('endpoint', __('MCP address', 'adminify'), 'warn', sprintf(
				/* translators: %s: the error WordPress returned. */
				__('This server could not call its own MCP address (%s), so it was not tested. Clients may still reach it from outside.', 'adminify'),
				$endpoint->get_error_message()
			));
			return $checks;
		}

		$checks[] = self::endpoint($endpoint);
		$checks[] = self::authorization();
		$checks[] = self::discovery();
		return $checks;
	}

	private static function enabled(): array
	{
		return Settings::is_enabled()
			? self::check('enabled', __('MCP server', 'adminify'), 'pass', __('On.', 'adminify'))
			: self::check('enabled', __('MCP server', 'adminify'), 'fail', __('Off: switch it on above, or no client can connect.', 'adminify'));
	}

	private static function https(): array
	{
		return 'https' === wp_parse_url(home_url(), PHP_URL_SCHEME)
			? self::check('https', 'HTTPS', 'pass', __('The site is served over HTTPS.', 'adminify'))
			: self::check('https', 'HTTPS', 'warn', __('The site is not on HTTPS. Claude and ChatGPT connectors need HTTPS; local clients with the API key do not.', 'adminify'));
	}

	private static function reachable(): array
	{
		$host  = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		$local = 'localhost' === $host || preg_match('/\.(local|test|localhost|invalid)$/', $host) || preg_match('/^(127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $host);

		return $local
			? self::check('public', __('Public address', 'adminify'), 'warn', sprintf(
				/* translators: %s: the site's host name. */
				__('%s is only reachable on this network: claude.ai and chatgpt.com cannot connect. Use Claude Desktop, Claude Code or Cursor with the API key, or a tunnel.', 'adminify'),
				$host
			))
			: self::check('public', __('Public address', 'adminify'), 'pass', sprintf(
				/* translators: %s: the site's host name. */
				__('%s looks public.', 'adminify'),
				$host
			));
	}

	private static function permalinks(): array
	{
		return '' !== (string) get_option('permalink_structure')
			? self::check('permalinks', __('Permalinks', 'adminify'), 'pass', __('Pretty permalinks: /wp-json/ addresses and OAuth discovery work.', 'adminify'))
			: self::check('permalinks', __('Permalinks', 'adminify'), 'warn', sprintf(
				/* translators: %s: the MCP server URL. */
				__('Plain permalinks: /wp-json/... addresses show the home page, and OAuth discovery cannot work. Use the MCP Server URL above exactly as shown (%s) with the API key, or choose any other structure in Settings > Permalinks.', 'adminify'),
				rest_url(MCP::REST_NAMESPACE . '/mcp')
			));
	}

	/** @param array|\WP_Error $response */
	private static function endpoint($response): array
	{
		$code = (int) wp_remote_retrieve_response_code($response);
		$type = (string) wp_remote_retrieve_header($response, 'content-type');

		if (404 === $code) {
			return self::check('endpoint', __('MCP address', 'adminify'), 'fail', __('The MCP address answers 404: the REST API is switched off or blocked by a plugin or the server.', 'adminify'));
		}
		if (false === stripos($type, 'json')) {
			return self::check('endpoint', __('MCP address', 'adminify'), 'fail', sprintf(
				/* translators: 1: HTTP status code, 2: the MCP server URL. */
				__('The MCP address answers with a web page (HTTP %1$d), not JSON: a firewall, cache or security plugin stands in front of it. Allow %2$s through.', 'adminify'),
				$code,
				rest_url(MCP::REST_NAMESPACE . '/mcp')
			));
		}
		return 401 === $code
			? self::check('endpoint', __('MCP address', 'adminify'), 'pass', __('Answers, and asks for a sign-in as it should.', 'adminify'))
			: self::check('endpoint', __('MCP address', 'adminify'), 'warn', sprintf(
				/* translators: %d: HTTP status code. */
				__('Answers JSON, but with HTTP %d where 401 was expected.', 'adminify'),
				$code
			));
	}

	private static function authorization(): array
	{
		$response = self::loopback('GET', rest_url(MCP::REST_NAMESPACE . self::PROBE), ['Authorization' => 'Bearer adminify-connection-test']);
		$seen     = !is_wp_error($response) && !empty(json_decode((string) wp_remote_retrieve_body($response), true)['authorization']);

		return $seen
			? self::check('authorization', __('Authorization header', 'adminify'), 'pass', __('Reaches WordPress.', 'adminify'))
			: self::check('authorization', __('Authorization header', 'adminify'), 'fail', sprintf(
				/* translators: 1: an Apache directive, 2: a header name. */
				__('The server drops the Authorization header, so OAuth and Bearer keys fail. On Apache add %1$s to .htaccess, or send the key in the %2$s header.', 'adminify'),
				'SetEnvIf Authorization "(.*)" HTTP_AUTHORIZATION=$1',
				'X-Adminify-MCP-API-Key'
			));
	}

	private static function discovery(): array
	{
		$response = self::loopback('GET', home_url('/.well-known/oauth-authorization-server'));
		$issuer   = !is_wp_error($response) ? (json_decode((string) wp_remote_retrieve_body($response), true)['issuer'] ?? '') : '';

		return '' !== $issuer
			? self::check('discovery', __('OAuth discovery', 'adminify'), 'pass', __('Clients can find the sign-in.', 'adminify'))
			: self::check('discovery', __('OAuth discovery', 'adminify'), 'fail', __('The /.well-known/oauth-authorization-server address does not answer: re-save Settings > Permalinks. Clients can still use the API key.', 'adminify'));
	}

	/** @return array|\WP_Error */
	private static function loopback(string $method, string $url, array $headers = [], string $body = '')
	{
		return wp_remote_request($url, [
			'method'      => $method,
			'headers'     => $headers,
			'body'        => '' !== $body ? $body : null,
			'timeout'     => 10,
			'redirection' => 0,
			// As Site Health's loopback check: a site's own certificate is often self-signed.
			'sslverify'   => (bool) apply_filters('https_local_ssl_verify', false),
		]);
	}

	private static function check(string $id, string $label, string $status, string $message): array
	{
		return ['id' => $id, 'label' => $label, 'status' => $status, 'message' => $message];
	}
}
