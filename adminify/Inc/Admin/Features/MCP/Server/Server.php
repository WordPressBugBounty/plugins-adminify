<?php
/**
 * MCP Streamable-HTTP transport and JSON-RPC dispatch, one request/response per message.
 * Auth (OAuth bearer token or API key) is enforced here on every request.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Server
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Server;

use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;
use PXLBSAdminify\Inc\Admin\Features\MCP\LogStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\TokenStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\Prompts;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\Registry as ToolRegistry;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\Resources;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * MCP server.
 */
class Server
{
	/** MCP protocol revision advertised at initialize. */
	const PROTOCOL_VERSION = '2025-11-25';

	/** Requests per window, per connection (per client IP for failed sign-ins). */
	const RATE_LIMIT_MAX = 60;
	const RATE_LIMIT_WINDOW = 60;

	/** @var string Auth fingerprint for the current request. */
	private $auth_fingerprint = '';

	/** @var string The signed-in connection's access level (Settings::ACCESS_LEVELS). */
	private $access_level = 'read';

	/** @var string The signed-in connection: Settings::API_KEY_CONNECTION or 'oauth:<client_id>'. */
	private $connection = '';

	/**
	 * REST callback for the MCP endpoint.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function handle($request)
	{
		$method = strtoupper($request->get_method());

		if ('OPTIONS' === $method) {
			return $this->cors_response();
		}

		$origin_error = $this->validate_origin($request);
		if ($origin_error) {
			return $origin_error;
		}

		// Every method needs auth.
		$auth = $this->validate_auth($request);

		// Each connection has its own limit; failed sign-ins count against the IP, to slow guessing.
		$rate_error = $this->check_rate_limit(true === $auth ? $this->auth_fingerprint : '');
		if ($rate_error) {
			return $rate_error;
		}
		if (true !== $auth) {
			return $auth; // WP_REST_Response 401
		}

		if ('DELETE' === $method) {
			return $this->handle_delete($request);
		}
		if ('GET' === $method) {
			// Streamable HTTP: the client POSTs messages. A bare GET has nothing
			// to stream in this transport.
			return $this->error_response(405, -32600, 'Use POST for MCP messages.', null, ['Allow' => 'POST, DELETE, OPTIONS']);
		}
		if ('POST' !== $method) {
			return new \WP_REST_Response(['error' => 'Method not allowed'], 405);
		}

		return $this->handle_post($request);
	}

	// POST dispatch

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	private function handle_post($request)
	{
		$body = $request->get_json_params();
		if (!is_array($body)) {
			$body = json_decode((string) $request->get_body(), true);
		}

		if (!is_array($body) || !isset($body['jsonrpc']) || '2.0' !== $body['jsonrpc']) {
			return $this->error_response(400, -32600, 'Invalid JSON-RPC request.', null);
		}

		$rpc_method = isset($body['method']) ? (string) $body['method'] : '';
		$params     = isset($body['params']) && is_array($body['params']) ? $body['params'] : [];
		$id         = $body['id'] ?? null;

		// Every method except initialize requires a valid, credential-bound session.
		if ('initialize' !== $rpc_method) {
			$session_error = $this->gate_session($request);
			if ($session_error) {
				return $session_error;
			}
		}

		$result = $this->process_method($rpc_method, $params, $id);

		// Notifications (no id) → 202 no body.
		if (null === $id && 'initialize' !== $rpc_method) {
			return new \WP_REST_Response(null, 202);
		}

		$headers = [];

		// A successful initialize opens a session.
		if ('initialize' === $rpc_method && isset($result['result'])) {
			$session_id = bin2hex(random_bytes(16));
			SessionStore::create_session($session_id, $this->auth_fingerprint);
			$headers['Mcp-Session-Id'] = $session_id;
		}

		return $this->json_response($result, 200, $headers);
	}

	/**
	 * The JSON-RPC method switch.
	 *
	 * @param string $method
	 * @param array  $params
	 * @param mixed  $id
	 * @return array<string,mixed>
	 */
	private function process_method(string $method, array $params, $id): array
	{
		switch ($method) {
			case 'initialize':
				return $this->wrap($id, [
					'protocolVersion' => self::PROTOCOL_VERSION,
					'serverInfo'      => [
						'name'    => 'Adminify MCP',
						'version' => defined('PXLBSADMINIFY_VER') ? PXLBSADMINIFY_VER : '5.0.0',
					],
					'capabilities'    => ['tools' => new \stdClass(), 'resources' => new \stdClass(), 'prompts' => new \stdClass()],
				]);

			case 'notifications/initialized':
			case 'initialized':
				return []; // notification, caller returns 202

			case 'tools/list':
				return $this->wrap($id, ['tools' => ToolRegistry::list_tools($this->access_level)]);

			case 'tools/call':
				return $this->handle_tool_call($id, $params);

			case 'ping':
				return $this->wrap($id, new \stdClass());

			case 'resources/list':
				return $this->wrap($id, ['resources' => Resources::list()]);

			case 'resources/read':
				$contents = Resources::read((string) ($params['uri'] ?? ''), $this->access_level);
				return null === $contents
					? $this->rpc_error($id, -32002, 'Resource not found.')
					: $this->wrap($id, ['contents' => $contents]);

			case 'prompts/list':
				return $this->wrap($id, ['prompts' => Prompts::list()]);

			case 'prompts/get':
				$prompt = Prompts::get((string) ($params['name'] ?? ''), (array) ($params['arguments'] ?? []));
				return null === $prompt ? $this->rpc_error($id, -32602, 'Unknown prompt.') : $this->wrap($id, $prompt);

			default:
				return $this->rpc_error($id, -32601, 'Method not found: ' . $method);
		}
	}

	private function rpc_error($id, int $code, string $message): array
	{
		return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
	}

	/**
	 * tools/call → run the tool, wrap the result envelope.
	 *
	 * @param mixed $id
	 * @param array $params
	 * @return array<string,mixed>
	 */
	private function handle_tool_call($id, array $params): array
	{
		$name  = isset($params['name']) ? (string) $params['name'] : '';
		$args  = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];
		$start = microtime(true);

		try {
			// Held for approval only when the connection could make the call at all.
			if (!ToolRegistry::refusal($name, $args, $this->access_level) && ToolRegistry::needs_approval($name)) {
				$request = ApprovalStore::create($name, $args, get_current_user_id(), $this->access_level, $this->connection);
				$result  = Envelope::success(
					'Nothing has changed yet: this waits for an admin to approve it in wp-admin (Adminify > MCP > Activity > Approvals). Call mcp_check_approval with id ' . $request['id'] . ' to see the outcome.',
					['pending_approval' => true, 'approval_id' => $request['id']]
				);
			} else {
				$result = ToolRegistry::execute($name, $args, $this->access_level);
			}

			if (Envelope::is_envelope($result)) {
				$envelope = $result;
			} else {
				$envelope = [
					'content' => [[
						'type' => 'text',
						'text' => is_string($result) ? $result : (string) wp_json_encode($result, JSON_PRETTY_PRINT),
					]],
				];
			}
			$status = (!empty($envelope['isError'])) ? 'error' : 'success';
		} catch (\Throwable $e) {
			$envelope = [
				'content' => [['type' => 'text', 'text' => 'Error: ' . $e->getMessage()]],
				'isError' => true,
			];
			$status = 'error';
		}

		$this->log_tool_call($name, $args, $status, round((microtime(true) - $start) * 1000, 1));

		return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $envelope];
	}

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	private function handle_delete($request)
	{
		$session_id = (string) $request->get_header('mcp-session-id');
		if ('' !== $session_id) {
			SessionStore::delete_session($session_id);
		}
		return new \WP_REST_Response(null, 204);
	}

	// Auth

	/**
	 * @param \WP_REST_Request $request
	 * @return true|\WP_REST_Response  true when authenticated.
	 */
	private function validate_auth($request)
	{
		if (!Settings::is_enabled()) {
			return $this->auth_challenge();
		}

		$authorization = (string) $request->get_header('authorization');
		$api_key_hdr   = (string) $request->get_header('x-adminify-mcp-api-key');

		// 1. Bearer → OAuth access token.
		if (0 === stripos($authorization, 'bearer ')) {
			$bearer = trim(substr($authorization, 7));
			$token  = TokenStore::validate_token($bearer);
			/**
			 * Filter whether a token's user may still use it (e.g. an account switched off).
			 *
			 * @since 5.0.0
			 *
			 * @param bool $allowed Default true.
			 * @param int  $user_id The token's user.
			 */
			if ($token && !apply_filters('pxlbsadminify_mcp_token_user_allowed', true, (int) $token['user_id'])) {
				return $this->auth_challenge();
			}
			// A token is only as good as its user's right to connect is today.
			if ($token && !\PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\Server::may_connect((int) $token['user_id'])) {
				return $this->auth_challenge();
			}
			if ($token) {
				wp_set_current_user((int) $token['user_id']);
				$this->auth_fingerprint = hash('sha256', 'oauth:' . $token['client_id'] . ':' . $token['user_id']);
				$this->connection       = 'oauth:' . $token['client_id'];
				$this->access_level     = Settings::access_level($this->connection);
				return true;
			}
			// 2. Fall back to treating the same value as a static API key.
			if ($this->match_api_key($bearer)) {
				return true;
			}
		}

		// 3. Dedicated API-key header.
		if ('' !== $api_key_hdr && $this->match_api_key($api_key_hdr)) {
			return true;
		}

		return $this->auth_challenge();
	}

	/** Constant-time API-key check; acts as the key's own user while they may still connect. */
	private function match_api_key(string $candidate): bool
	{
		$user_id = Settings::api_key_user($candidate);
		if (!$user_id || !\PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\Server::may_connect($user_id)) {
			return false;
		}
		wp_set_current_user($user_id);
		$this->auth_fingerprint = hash('sha256', 'apikey:' . $candidate);
		$this->connection       = Settings::API_KEY_CONNECTION;
		$this->access_level     = Settings::access_level($this->connection);
		return true;
	}

	private function auth_challenge(): \WP_REST_Response
	{
		$resource = $this->resource_metadata_url();
		return $this->error_response(401, -32600, 'Authentication required.', null, [
			'WWW-Authenticate' => 'Bearer resource_metadata="' . esc_url_raw($resource) . '"',
		]);
	}

	private function resource_metadata_url(): string
	{
		/**
		 * The RFC 9728 resource-metadata URL advertised on 401.
		 *
		 * @param string $url
		 */
		return apply_filters('pxlbsadminify_mcp_resource_metadata_url', home_url('/.well-known/oauth-protected-resource'));
	}

	// Session gating

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|null  null when the session is valid.
	 */
	private function gate_session($request)
	{
		$session_id = (string) $request->get_header('mcp-session-id');
		if ('' === $session_id) {
			return $this->error_response(400, -32600, 'Missing Mcp-Session-Id. Please initialize first.', null);
		}
		if (!$this->valid_session_format($session_id)) {
			return $this->error_response(400, -32600, 'Malformed Mcp-Session-Id.', null);
		}
		if (!SessionStore::touch_session($session_id)) {
			return $this->error_response(404, -32600, 'Session not found or expired. Please re-initialize.', null);
		}
		$stored_fp = SessionStore::get_fingerprint($session_id);
		if (!empty($stored_fp) && !hash_equals($stored_fp, $this->auth_fingerprint)) {
			return $this->error_response(403, -32600, 'Session credentials mismatch.', null);
		}
		return null;
	}

	private function valid_session_format(string $id): bool
	{
		return (bool) preg_match('/^[\x21-\x7E]+$/', $id);
	}

	// Origin + rate limiting

	/**
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response|null
	 */
	private function validate_origin($request)
	{
		$origin = (string) $request->get_header('origin');
		if ('' === $origin) {
			return null; // non-browser client
		}
		$host = wp_parse_url($origin, PHP_URL_HOST);
		if (!$host) {
			return $this->error_response(400, -32600, 'Invalid Origin header.', null);
		}
		$site_host = wp_parse_url(home_url(), PHP_URL_HOST);
		$allowed   = apply_filters('pxlbsadminify_mcp_allowed_origins', [
			$site_host, 'localhost', '127.0.0.1', '::1',
			'claude.ai', 'www.claude.ai', 'anthropic.com', 'www.anthropic.com',
		]);
		if (!in_array(strtolower($host), array_map('strtolower', $allowed), true)) {
			return $this->error_response(403, -32600, 'Origin not allowed.', null);
		}
		return null;
	}

	/**
	 * @param string $fingerprint The signed-in connection's; '' to count against the client IP.
	 * @return \WP_REST_Response|null
	 */
	private function check_rate_limit(string $fingerprint)
	{
		$ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		$key = 'pxlbsadminify_mcp_rate_' . md5('' !== $fingerprint ? 'conn:' . $fingerprint : 'ip:' . $ip);
		$hits = (int) get_transient($key);
		if ($hits >= self::RATE_LIMIT_MAX) {
			return $this->error_response(429, -32600, 'Rate limit exceeded.', null);
		}
		set_transient($key, $hits + 1, self::RATE_LIMIT_WINDOW);
		return null;
	}

	// Response helpers

	private function wrap($id, $result): array
	{
		return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
	}

	/**
	 * @param array<string,mixed> $data
	 * @param array<string,string> $headers
	 */
	private function json_response(array $data, int $status, array $headers = []): \WP_REST_Response
	{
		$response = new \WP_REST_Response($data, $status);
		$response->header('Content-Type', 'application/json');
		$response->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
		$response->header('Pragma', 'no-cache');
		$response->header('Access-Control-Allow-Origin', '*');
		$response->header('Access-Control-Expose-Headers', 'Mcp-Session-Id');
		foreach ($headers as $name => $value) {
			$response->header($name, $value);
		}
		return $response;
	}

	/**
	 * @param array<string,string> $headers
	 */
	private function error_response(int $http, int $rpc_code, string $message, $id, array $headers = []): \WP_REST_Response
	{
		return $this->json_response([
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => ['code' => $rpc_code, 'message' => $message],
		], $http, $headers);
	}

	private function cors_response(): \WP_REST_Response
	{
		$response = new \WP_REST_Response(null, 204);
		$response->header('Access-Control-Allow-Origin', '*');
		$response->header('Access-Control-Allow-Methods', 'GET, POST, DELETE, OPTIONS');
		$response->header('Access-Control-Allow-Headers', 'Content-Type, Accept, Authorization, Mcp-Session-Id, X-Adminify-MCP-API-Key');
		$response->header('Access-Control-Max-Age', '86400');
		return $response;
	}

	/**
	 * Log a tool call: name + argument keys only, never values.
	 *
	 * @param array $args
	 */
	private function log_tool_call(string $name, array $args, string $status, float $latency_ms): void
	{
		LogStore::log(
			'MCP Server',
			'tools/call:' . $name,
			['tool' => $name, 'arg_keys' => array_keys($args)],
			['status' => $status, 'latency_ms' => $latency_ms],
			$status
		);

		/**
		 * Fires after every MCP tool call.
		 *
		 * @param string $name   Tool name.
		 * @param string $status success|error.
		 */
		do_action('pxlbsadminify_mcp_tool_called', $name, $status);
	}
}
