<?php
/**
 * OAuth 2.1 authorization server (auth code + PKCE, refresh token) served at the site root.
 * Discovery metadata is always served; the other endpoints need the MCP server enabled.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\OAuth
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\OAuth;

use PXLBSAdminify\Inc\Admin\Features\MCP\MCP;
use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;
use PXLBSAdminify\Inc\Admin\Features\MCP\LogStore;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * OAuth endpoint dispatcher + handlers.
 */
class Server
{
	/** The single scope advertised and issued. */
	const SCOPE = 'mcp:full';

	/** Set once a valid code or refresh token was presented; only then is an error logged (anyone can cause the rest). */
	private $credentialed = false;

	/**
	 * Route one OAuth action to its handler.
	 *
	 * @param string $action authorize|token|register|metadata|protected_resource
	 */
	public function dispatch(string $action): void
	{
		if (in_array($action, ['token', 'register', 'metadata', 'protected_resource'], true)) {
			header('Access-Control-Allow-Origin: *');
			header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
			header('Access-Control-Allow-Headers: Content-Type, Authorization');
			if ('OPTIONS' === $this->method()) {
				status_header(204);
				exit;
			}
		}

		switch ($action) {
			case 'metadata':
				$this->metadata();
				break;
			case 'protected_resource':
				$this->protected_resource();
				break;
			case 'authorize':
				$this->authorize();
				break;
			case 'token':
				$this->token();
				break;
			case 'register':
				$this->register();
				break;
			default:
				status_header(404);
				exit;
		}
	}

	// Discovery

	private function metadata(): void
	{
		$base  = untrailingslashit(home_url());
		$paths = MCP::oauth_rewrite_paths();

		$this->json_out([
			'issuer'                                => $base,
			'authorization_endpoint'                => $base . '/' . ltrim($paths['authorize'], '/'),
			'token_endpoint'                        => $base . '/' . ltrim($paths['token'], '/'),
			'registration_endpoint'                 => $base . '/' . ltrim($paths['register'], '/'),
			'response_types_supported'              => ['code'],
			'grant_types_supported'                 => ['authorization_code', 'refresh_token'],
			'token_endpoint_auth_methods_supported' => ['none', 'client_secret_post'],
			'code_challenge_methods_supported'      => ['S256'],
			'scopes_supported'                      => [self::SCOPE],
			'service_documentation'                 => 'https://wpadminify.com/docs/mcp/',
		], 200, 'public, max-age=3600');
	}

	private function protected_resource(): void
	{
		$this->json_out([
			'resource'               => rest_url(MCP::REST_NAMESPACE),
			'authorization_servers'  => [untrailingslashit(home_url())],
			'bearer_methods_supported' => ['header'],
			'scopes_supported'       => [self::SCOPE],
		], 200, 'public, max-age=3600');
	}

	// Authorize

	private function authorize(): void
	{
		if ('POST' === $this->method()) {
			$this->authorize_post();
			return;
		}
		$this->authorize_get();
	}

	private function authorize_get(): void
	{
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth authorize params, not a form submission.
		$response_type = isset($_GET['response_type']) ? sanitize_text_field(wp_unslash($_GET['response_type'])) : '';
		$client_id     = isset($_GET['client_id']) ? sanitize_text_field(wp_unslash($_GET['client_id'])) : '';
		$redirect_uri  = isset($_GET['redirect_uri']) ? esc_url_raw(wp_unslash($_GET['redirect_uri'])) : '';
		$challenge     = isset($_GET['code_challenge']) ? sanitize_text_field(wp_unslash($_GET['code_challenge'])) : '';
		$challenge_m   = isset($_GET['code_challenge_method']) ? sanitize_text_field(wp_unslash($_GET['code_challenge_method'])) : '';
		$state         = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
		$scope         = isset($_GET['scope']) ? sanitize_text_field(wp_unslash($_GET['scope'])) : self::SCOPE;
		// phpcs:enable

		// Validate client + redirect_uri BEFORE any redirect (OAuth 2.1 §4.1.2.1).
		$client = TokenStore::get_client($client_id);
		if (!$client) {
			wp_die(esc_html__('Unknown OAuth client.', 'adminify'), '', ['response' => 400]);
		}
		if (!$this->validate_redirect_uri($redirect_uri, $client)) {
			wp_die(esc_html__('Invalid redirect URI.', 'adminify'), '', ['response' => 400]);
		}
		if ('code' !== $response_type) {
			$this->authorize_error($redirect_uri, 'unsupported_response_type', 'Only response_type=code is supported.', $state);
		}
		if ('' === $challenge || 'S256' !== $challenge_m) {
			$this->authorize_error($redirect_uri, 'invalid_request', 'PKCE with S256 is required.', $state);
		}

		if (!is_user_logged_in()) {
			// Resume the full authorize request after WP login.
			$resume = add_query_arg([
				'response_type'         => 'code',
				'client_id'             => rawurlencode($client_id),
				'redirect_uri'          => rawurlencode($redirect_uri),
				'code_challenge'        => rawurlencode($challenge),
				'code_challenge_method' => 'S256',
				'state'                 => rawurlencode($state),
				'scope'                 => rawurlencode($scope),
			], home_url('/' . ltrim(MCP::oauth_rewrite_paths()['authorize'], '/')));
			wp_safe_redirect(wp_login_url($resume));
			exit;
		}

		$this->require_connect_right();
		$user = wp_get_current_user();

		$pxlbsadminify_mcp_oauth = [
			'client_name'           => (string) $client['client_name'],
			'client_id'             => $client_id,
			'redirect_uri'          => $redirect_uri,
			'code_challenge'        => $challenge,
			'code_challenge_method' => $challenge_m,
			'state'                 => $state,
			'scope'                 => $scope,
			'user_display_name'     => $user->display_name ? $user->display_name : $user->user_login,
			'site_name'             => get_bloginfo('name'),
			'nonce'                 => wp_create_nonce('pxlbsadminify_mcp_authorize'),
			'form_action'           => home_url('/' . ltrim(MCP::oauth_rewrite_paths()['authorize'], '/')),
		];

		$this->log('oauth:authorize', ['client_id' => $client_id, 'response_type' => $response_type], [], 'success');

		include __DIR__ . '/../templates/authorize.php';
		exit;
	}

	/**
	 * Only who can write content may connect an AI client: a subscriber's account is not a way in.
	 */
	private function require_connect_right(): void
	{
		if (!self::may_connect(get_current_user_id())) {
			wp_die(esc_html__('Your account cannot connect an AI client to this site.', 'adminify'), '', ['response' => 403]);
		}
	}

	/**
	 * Whether a user may connect an AI client — asked when one is authorized, and again
	 * each time its token is used or renewed, since a role can be taken away in between.
	 */
	public static function may_connect(int $user_id): bool
	{
		/**
		 * Filter the capability a user needs to authorize an MCP client.
		 *
		 * @since 5.0.0
		 *
		 * @param string $capability Default 'edit_posts'.
		 */
		$capability = (string) apply_filters('pxlbsadminify_mcp_connect_capability', 'edit_posts');

		return $user_id > 0 && user_can($user_id, $capability);
	}

	private function authorize_post(): void
	{
		$nonce = isset($_POST['_wpnonce']) ? sanitize_text_field(wp_unslash($_POST['_wpnonce'])) : '';
		if (!wp_verify_nonce($nonce, 'pxlbsadminify_mcp_authorize')) {
			wp_die(esc_html__('Security check failed.', 'adminify'), '', ['response' => 403]);
		}

		$client_id    = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : '';
		$redirect_uri = isset($_POST['redirect_uri']) ? esc_url_raw(wp_unslash($_POST['redirect_uri'])) : '';
		$challenge    = isset($_POST['code_challenge']) ? sanitize_text_field(wp_unslash($_POST['code_challenge'])) : '';
		$challenge_m  = isset($_POST['code_challenge_method']) ? sanitize_text_field(wp_unslash($_POST['code_challenge_method'])) : 'S256';
		$state        = isset($_POST['state']) ? sanitize_text_field(wp_unslash($_POST['state'])) : '';
		$scope        = isset($_POST['scope']) ? sanitize_text_field(wp_unslash($_POST['scope'])) : self::SCOPE;
		$decision     = isset($_POST['authorize_action']) ? sanitize_text_field(wp_unslash($_POST['authorize_action'])) : 'deny';

		$client = TokenStore::get_client($client_id);
		if (!$client) {
			wp_die(esc_html__('Unknown OAuth client.', 'adminify'), '', ['response' => 400]);
		}
		if (!$this->validate_redirect_uri($redirect_uri, $client)) {
			wp_die(esc_html__('Invalid redirect URI.', 'adminify'), '', ['response' => 400]);
		}

		if ('allow' !== $decision && 'approve' !== $decision) {
			$this->authorize_error($redirect_uri, 'access_denied', 'The user denied the request.', $state);
		}
		if (!is_user_logged_in()) {
			wp_die(esc_html__('You must be logged in.', 'adminify'), '', ['response' => 401]);
		}
		$this->require_connect_right();

		$code = bin2hex(random_bytes(32));
		TokenStore::store_auth_code($code, [
			'user_id'               => get_current_user_id(),
			'client_id'             => $client_id,
			'redirect_uri'          => $redirect_uri,
			'code_challenge'        => $challenge,
			'code_challenge_method' => $challenge_m,
			'scope'                 => $scope,
		]);

		$this->log('oauth:authorize_grant', ['client_id' => $client_id], [], 'success');

		wp_redirect(add_query_arg(['code' => rawurlencode($code), 'state' => rawurlencode($state)], $redirect_uri)); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- OAuth redirect to the client's registered redirect_uri
		exit;
	}

	// Token

	private function token(): void
	{
		if ('POST' !== $this->method()) {
			$this->json_error(405, 'invalid_request', 'The token endpoint requires POST.');
		}

		$grant = isset($_POST['grant_type']) ? sanitize_text_field(wp_unslash($_POST['grant_type'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token

		if ('authorization_code' === $grant) {
			$this->token_authorization_code();
		} elseif ('refresh_token' === $grant) {
			$this->token_refresh();
		} else {
			$this->json_error(400, 'unsupported_grant_type', 'Unsupported grant_type.');
		}
	}

	private function token_authorization_code(): void
	{
		$code          = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token
		$redirect_uri  = isset($_POST['redirect_uri']) ? esc_url_raw(wp_unslash($_POST['redirect_uri'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token
		$client_id     = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token
		$code_verifier = isset($_POST['code_verifier']) ? sanitize_text_field(wp_unslash($_POST['code_verifier'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token
		$client_secret = isset($_POST['client_secret']) ? sanitize_text_field(wp_unslash($_POST['client_secret'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token

		if ('' === $code || '' === $redirect_uri || '' === $client_id || '' === $code_verifier) {
			$this->json_error(400, 'invalid_request', 'Missing required parameters.');
		}

		$code_data = TokenStore::consume_auth_code($code);
		if (!$code_data) {
			$this->json_error(400, 'invalid_grant', 'Authorization code is invalid or expired.');
		}
		$this->credentialed = true;
		if (!hash_equals((string) $code_data['client_id'], $client_id)) {
			$this->json_error(400, 'invalid_grant', 'client_id mismatch.');
		}
		if ($redirect_uri !== (string) $code_data['redirect_uri']) {
			$this->json_error(400, 'invalid_grant', 'redirect_uri mismatch.');
		}
		if (!PKCE::verify($code_verifier, (string) $code_data['code_challenge'])) {
			$this->json_error(400, 'invalid_grant', 'PKCE verification failed.');
		}

		$client = TokenStore::get_client($client_id);
		if ($client && 'client_secret_post' === $client['token_endpoint_auth_method']) {
			if ('' === $client_secret || empty($client['client_secret_hash'])
				|| !hash_equals((string) $client['client_secret_hash'], hash('sha256', $client_secret))) {
				$this->json_error(401, 'invalid_client', 'Client authentication failed.');
			}
		}

		$tokens = TokenStore::create_token_pair($client_id, (int) $code_data['user_id'], (string) $code_data['scope']);
		$this->log('oauth:token', ['client_id' => $client_id, 'grant_type' => 'authorization_code'], [], 'success');
		$this->json_out($tokens, 200, 'no-store');
	}

	private function token_refresh(): void
	{
		$refresh   = isset($_POST['refresh_token']) ? sanitize_text_field(wp_unslash($_POST['refresh_token'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token
		$client_id = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash($_POST['client_id'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- OAuth token endpoint, authed by code/PKCE or refresh token

		if ('' === $refresh || '' === $client_id) {
			$this->json_error(400, 'invalid_request', 'Missing required parameters.');
		}

		$data = TokenStore::consume_refresh_token($refresh);
		if (!$data) {
			$this->json_error(400, 'invalid_grant', 'Refresh token is invalid or expired.');
		}
		$this->credentialed = true;
		if (!hash_equals((string) $data['client_id'], $client_id)) {
			$this->json_error(400, 'invalid_grant', 'client_id mismatch.');
		}
		if (!self::may_connect((int) $data['user_id'])) {
			$this->json_error(400, 'invalid_grant', 'This account can no longer connect a client.');
		}

		$tokens = TokenStore::create_token_pair($client_id, (int) $data['user_id'], (string) $data['scope']);
		$this->log('oauth:token', ['client_id' => $client_id, 'grant_type' => 'refresh_token'], [], 'success');
		$this->json_out($tokens, 200, 'no-store');
	}

	// Dynamic client registration

	private function register(): void
	{
		if ('POST' !== $this->method()) {
			$this->json_error(405, 'invalid_request', 'The registration endpoint requires POST.');
		}

		// Rate limit: 10 registrations / 60s per IP.
		$ip  = $this->client_ip();
		$key = 'pxlbsadminify_mcp_reg_' . md5($ip);
		$hits = (int) get_transient($key);
		if ($hits >= 10) {
			$this->json_error(429, 'rate_limit', 'Too many registration attempts. Try again shortly.');
		}
		set_transient($key, $hits + 1, 60);

		$raw  = file_get_contents('php://input');
		$body = json_decode((string) $raw, true);
		if (!is_array($body)) {
			$this->json_error(400, 'invalid_request', 'Request body must be JSON.');
		}

		// redirect_uris are required: a client with none could redirect anywhere (auth-code phishing).
		if (empty($body['redirect_uris']) || !is_array($body['redirect_uris'])) {
			$this->json_error(400, 'invalid_redirect_uri', 'redirect_uris is required.');
		}
		foreach ($body['redirect_uris'] as $uri) {
			if (!$this->is_valid_redirect_uri((string) $uri)) {
				$this->json_error(400, 'invalid_redirect_uri', 'A redirect_uri is not allowed (HTTPS or localhost only).');
			}
		}

		$result = TokenStore::register_client($body);
		if (is_wp_error($result)) {
			$this->json_error(500, 'server_error', 'Client registration failed.');
		}

		$this->log('oauth:register', ['client_id' => $result['client_id']], [], 'success');
		$this->json_out($result, 201, 'no-store');
	}

	// redirect_uri validation

	/**
	 * @param array<string,mixed> $client
	 */
	private function validate_redirect_uri(string $redirect_uri, array $client): bool
	{
		if (!$this->is_valid_redirect_uri($redirect_uri)) {
			return false;
		}

		// Static (admin-configured) clients accept any valid URI — an admin set
		// them up deliberately.
		if (!empty($client['is_static'])) {
			return true;
		}

		// Dynamic clients must exactly match a registered URI; an empty set means deny.
		if (!empty($client['redirect_uris']) && is_array($client['redirect_uris'])) {
			return in_array($redirect_uri, $client['redirect_uris'], true);
		}
		return false;
	}

	/** Localhost (any scheme/port) or HTTPS elsewhere. */
	private function is_valid_redirect_uri(string $uri): bool
	{
		if ('' === $uri) {
			return false;
		}
		$parts = wp_parse_url($uri);
		if (empty($parts['scheme']) || empty($parts['host'])) {
			return false;
		}
		$host = strtolower($parts['host']);
		if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
			return true;
		}
		return 'https' === strtolower($parts['scheme']);
	}

	// Leaving the site its own /register, /token and /authorize

	/**
	 * Drop the OAuth rewrite rules this request is not for, so the site's own pages at those slugs work.
	 * Hooks option_rewrite_rules, never rewrite_rules_array, which would persist the removal.
	 *
	 * @param mixed $rules
	 * @return mixed
	 */
	public static function strip_unclaimed_rules($rules)
	{
		if (!is_array($rules)) {
			return $rules;
		}
		foreach (MCP::oauth_rewrite_paths() as $action => $slug) {
			$rule_key = ltrim(trim((string) $slug), '/') . '/?$';
			if (isset($rules[$rule_key]) && false !== strpos((string) $rules[$rule_key], MCP::OAUTH_QUERY_VAR . '=' . $action) && !self::claims_request($action)) {
				unset($rules[$rule_key]);
			}
		}
		return $rules;
	}

	/** Whether this request can be an MCP client calling the given endpoint. */
	private static function claims_request(string $action): bool
	{
		if (!Settings::is_enabled()) {
			return false;
		}
		if ('authorize' === $action) {
			return true;
		}
		$method = isset($_SERVER['REQUEST_METHOD'])
			? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
			: 'GET';
		if ('GET' === $method || 'HEAD' === $method) {
			return false;
		}
		// Clients register with JSON; a form post is the site's own signup form.
		if ('register' === $action && 'POST' === $method) {
			$type = isset($_SERVER['CONTENT_TYPE']) ? sanitize_text_field(wp_unslash($_SERVER['CONTENT_TYPE'])) : '';
			return wp_is_json_media_type($type);
		}
		return true;
	}

	// Helpers

	private function method(): string
	{
		return isset($_SERVER['REQUEST_METHOD'])
			? strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])))
			: 'GET';
	}

	private function client_ip(): string
	{
		// REMOTE_ADDR only by default: X-Forwarded-For is spoofable and would dodge the rate limits.
		// Sites behind a trusted proxy can opt in via this filter.
		$remote = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

		/**
		 * Trust X-Forwarded-For for MCP rate-limit keys (only enable behind a
		 * proxy you control that overwrites the header).
		 *
		 * @param bool $trust Default false.
		 */
		if (apply_filters('pxlbsadminify_mcp_trust_forwarded_for', false) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
			$parts = explode(',', sanitize_text_field(wp_unslash($_SERVER['HTTP_X_FORWARDED_FOR'])));
			$forwarded = trim($parts[0]);
			if ('' !== $forwarded) {
				return $forwarded;
			}
		}
		return $remote;
	}

	/**
	 * @param array<string,mixed> $data
	 */
	private function json_out(array $data, int $status, string $cache = 'no-store'): void
	{
		status_header($status);
		header('Content-Type: application/json');
		header('Cache-Control: ' . $cache);
		if ('no-store' === $cache) {
			header('Pragma: no-cache');
		}
		echo wp_json_encode($data);
		exit;
	}

	private function json_error(int $status, string $error, string $description): void
	{
		if ($this->credentialed) {
			$this->log('oauth:' . $error, [], ['status' => $status], 'error');
		}
		$this->json_out(['error' => $error, 'error_description' => $description], $status, 'no-store');
	}

	private function authorize_error(string $redirect_uri, string $error, string $description, string $state): void
	{
		if ('' === $redirect_uri) {
			wp_die(esc_html($description), '', ['response' => 400]);
		}
		wp_redirect(add_query_arg([ // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- OAuth redirect to the client's registered redirect_uri
			'error'             => rawurlencode($error),
			'error_description' => rawurlencode($description),
			'state'             => rawurlencode($state),
		], $redirect_uri));
		exit;
	}

	/**
	 * @param array<string,mixed> $request
	 * @param array<string,mixed> $response
	 */
	private function log(string $action, array $request, array $response, string $status): void
	{
		LogStore::log('OAuth Server', $action, $request, $response, $status);
	}
}
