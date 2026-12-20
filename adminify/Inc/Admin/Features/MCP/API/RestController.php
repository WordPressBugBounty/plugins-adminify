<?php
/**
 * Admin REST routes for the React MCP screen, gated by manage_options and nonce.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\API
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\API;

use PXLBSAdminify\Inc\Admin\Features\MCP\ConnectionTest;
use PXLBSAdminify\Inc\Admin\Features\MCP\MCP;
use PXLBSAdminify\Inc\Admin\Features\MCP\Settings;
use PXLBSAdminify\Inc\Admin\Features\MCP\LogStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\TokenStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\ApprovalStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\UndoStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\AbilityTools;
use PXLBSAdminify\Inc\Admin\Features\MCP\Tools\SiteTools;
use PXLBSAdminify\Inc\Admin\Features\MCP\Firewall\BotCatalog;
use PXLBSAdminify\Inc\Admin\Features\MCP\Firewall\FirewallStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Platform\Catalog;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * MCP admin REST controller.
 */
class RestController
{
	const NS = 'adminify-mcp/v1';

	public function register_routes(): void
	{
		register_rest_route(self::NS, '/settings', [
			[
				'methods'             => 'GET',
				'callback'            => [$this, 'get_settings'],
				'permission_callback' => [$this, 'can'],
			],
			[
				'methods'             => 'POST',
				'callback'            => [$this, 'save_settings'],
				'permission_callback' => [$this, 'can'],
			],
		]);

		register_rest_route(self::NS, '/logs', [
			'methods'             => 'GET',
			'callback'            => [$this, 'get_logs'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/firewall', [
			[
				'methods'             => 'GET',
				'callback'            => [$this, 'get_firewall'],
				'permission_callback' => [$this, 'can'],
			],
			[
				'methods'             => 'POST',
				'callback'            => [$this, 'save_firewall'],
				'permission_callback' => [$this, 'can'],
			],
		]);

		register_rest_route(self::NS, '/firewall/policy', [
			'methods'             => 'POST',
			'callback'            => [$this, 'set_firewall_policy'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/firewall/bulk', [
			'methods'             => 'POST',
			'callback'            => [$this, 'bulk_firewall'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/access', [
			'methods'             => 'POST',
			'callback'            => [$this, 'set_access_level'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/approvals', [
			'methods'             => 'GET',
			'callback'            => [$this, 'get_approvals'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/approvals/(?P<id>[a-f0-9]{32})', [
			'methods'             => 'POST',
			'callback'            => [$this, 'decide_approval'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/changes', [
			'methods'             => 'GET',
			'callback'            => [$this, 'get_changes'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/changes/(?P<token>[a-f0-9]{32})/undo', [
			'methods'             => 'POST',
			'callback'            => [$this, 'undo_change'],
			'permission_callback' => [$this, 'can'],
		]);

		register_rest_route(self::NS, '/connection-test', [
			'methods'             => 'POST',
			'callback'            => static function () {
				return new \WP_REST_Response(ConnectionTest::run(), 200);
			},
			'permission_callback' => [$this, 'can'],
		]);

		// Public: says only whether an Authorization header reached PHP, for the connection test.
		register_rest_route(self::NS, ConnectionTest::PROBE, [
			'methods'             => 'GET',
			'callback'            => static function (\WP_REST_Request $request) {
				return new \WP_REST_Response(['authorization' => '' !== (string) $request->get_header('authorization')], 200);
			},
			'permission_callback' => '__return_true',
		]);

		register_rest_route(self::NS, '/providers', [
			'methods'             => 'POST',
			'callback'            => [$this, 'save_providers'],
			'permission_callback' => [$this, 'can'],
		]);

		foreach (['regenerate-key', 'reset-oauth', 'revoke-sessions'] as $action) {
			register_rest_route(self::NS, '/' . $action, [
				'methods'             => 'POST',
				'callback'            => [$this, 'do_' . str_replace('-', '_', $action)],
				'permission_callback' => [$this, 'can'],
			]);
		}
	}

	/** As the panel's own routes (API\Middleware\AuthMiddleware): the network's admin on a multisite. */
	public function can(): bool
	{
		return (!is_multisite() || is_super_admin()) && current_user_can('manage_options');
	}

	public function get_settings(): \WP_REST_Response
	{
		$s = Settings::all();

		return new \WP_REST_Response([
			'enabled'                  => (bool) $s['enabled'],
			'allow_option_writes'      => (bool) $s['allow_option_writes'],
			'allow_theme_writes'       => (bool) $s['allow_theme_writes'],
			'ai_bridge_allow_writes'   => (bool) $s['ai_bridge_allow_writes'],
			'ai_bridge_available'      => $this->ai_bridge_available(),
			'access_token_ttl_seconds' => (int) $s['access_token_ttl_seconds'],
			'writable_options'         => array_values((array) $s['writable_options']),
			'api_key_hint'             => Settings::api_key_hint(),
			'api_key_level'            => Settings::access_level(Settings::API_KEY_CONNECTION),
			'approval_mode'            => Settings::approval_mode(),
			'abilities'                => array_values((array) $s['abilities']),
			'abilities_catalog'        => AbilityTools::catalog(),
			'ttl_choices'              => Settings::ACCESS_TOKEN_TTL_CHOICES,
			'mcp_url'                  => rest_url(MCP::REST_NAMESPACE . '/mcp'),
			'discovery_url'            => home_url('/.well-known/oauth-authorization-server'),
			'resource_url'             => home_url('/.well-known/oauth-protected-resource'),
			'undo_snapshots'           => UndoStore::count_active(),
			'clients'                  => array_map(static function ($client) {
				return $client + ['level' => Settings::access_level('oauth:' . $client['client_id'])];
			}, TokenStore::connected_clients()),
			'providers_catalog'        => Catalog::all(),
			'providers'                => array_values((array) $s['platforms']),
		], 200);
	}

	public function save_settings(\WP_REST_Request $request): \WP_REST_Response
	{
		$body = (array) $request->get_json_params();

		// PATCH semantics: only keys present in the request are touched, since the panel
		// saves one field at a time.
		$patch = [];

		foreach (['enabled', 'allow_option_writes', 'allow_theme_writes', 'ai_bridge_allow_writes'] as $flag) {
			if (array_key_exists($flag, $body)) {
				$patch[$flag] = !empty($body[$flag]);
			}
		}

		if (array_key_exists('access_token_ttl_seconds', $body)) {
			$ttl = (int) $body['access_token_ttl_seconds'];
			if (!in_array($ttl, Settings::ACCESS_TOKEN_TTL_CHOICES, true)) {
				$ttl = Settings::ACCESS_TOKEN_TTL_DEFAULT;
			}
			$patch['access_token_ttl_seconds'] = $ttl;
		}

		if (array_key_exists('approval_mode', $body) && in_array($body['approval_mode'], Settings::APPROVAL_MODES, true)) {
			$patch['approval_mode'] = $body['approval_mode'];
		}

		if (array_key_exists('abilities', $body) && is_array($body['abilities'])) {
			// Only names registered now: a stale or made-up one is dropped.
			$patch['abilities'] = array_values(array_intersect(array_column(AbilityTools::catalog(), 'name'), $body['abilities']));
		}

		if (array_key_exists('writable_options', $body)) {
			$lines = is_array($body['writable_options'])
				? $body['writable_options']
				: preg_split('/\r?\n/', (string) $body['writable_options']);
			$writable = [];
			foreach ((array) $lines as $line) {
				$clean = sanitize_key(trim((string) $line));
				if ('' !== $clean) {
					$writable[] = $clean;
				}
			}
			$patch['writable_options'] = array_values(array_unique($writable));
		}

		if (!empty($patch)) {
			Settings::update($patch);
		}

		// Toggling the server on/off changes whether the OAuth rewrites resolve.
		if (array_key_exists('enabled', $patch)) {
			MCP::flush_rewrites();
		}

		return $this->get_settings();
	}

	/**
	 * Whether the AI Assistant tool-bridge is on — i.e. whether the "allow
	 * write tools" toggle actually has an effect.
	 */
	private function ai_bridge_available(): bool
	{
		return \PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\AssistantSettings::is_enabled();
	}

	public function save_providers(\WP_REST_Request $request): \WP_REST_Response
	{
		$body      = (array) $request->get_json_params();
		$providers = Catalog::sanitize($body['providers'] ?? []);
		Settings::update(['platforms' => $providers]);
		return $this->get_settings();
	}

	public function get_logs(\WP_REST_Request $request): \WP_REST_Response
	{
		$per_page = 20;
		$page     = max(1, (int) $request->get_param('page'));
		$result   = LogStore::paginate($per_page, ($page - 1) * $per_page);

		foreach ($result['rows'] as $row) {
			$row->timestamp = gmdate('c', (int) strtotime($row->timestamp . ' UTC'));
		}

		return new \WP_REST_Response([
			'rows'     => $result['rows'],
			'total'    => $result['total'],
			'page'     => $page,
			'per_page' => $per_page,
			'pages'    => (int) ceil($result['total'] / $per_page),
		], 200);
	}

	/* AI Firewall */

	public function get_firewall(): \WP_REST_Response
	{
		$state = FirewallStore::all();

		$groups = [];
		foreach (BotCatalog::by_owner() as $owner => $bots) {
			$rows = [];
			foreach ($bots as $bot) {
				$rows[] = [
					'id'                   => (string) ($bot['id'] ?? ''),
					'name'                 => (string) ($bot['name'] ?? ''),
					'category'             => (string) ($bot['category'] ?? ''),
					'description'          => (string) ($bot['description'] ?? ''),
					'default_policy'       => (string) ($bot['default_policy'] ?? 'allow'),
					'effective_policy'     => FirewallStore::policy_for($bot),
					'blocking_consequence' => (string) ($bot['blocking_consequence'] ?? ''),
				];
			}
			$groups[] = ['owner' => $owner, 'bots' => $rows];
		}

		$hits = FirewallStore::recent_hits();
		$blocked = 0;
		foreach ($hits as $h) {
			if ('block' === ($h['action'] ?? '')) {
				$blocked++;
			}
		}

		return new \WP_REST_Response([
			'enabled'    => (bool) $state['enabled'],
			'bot_count'  => count(BotCatalog::all()),
			'groups'     => $groups,
			'hits'       => array_slice($hits, 0, 50),
			'stats'      => [
				'hits_24h'    => count($hits),
				'blocked_24h' => $blocked,
			],
		], 200);
	}

	public function save_firewall(\WP_REST_Request $request): \WP_REST_Response
	{
		$body = (array) $request->get_json_params();
		if (array_key_exists('enabled', $body)) {
			FirewallStore::update(['enabled' => !empty($body['enabled'])]);
		}
		return $this->get_firewall();
	}

	public function bulk_firewall(\WP_REST_Request $request): \WP_REST_Response
	{
		$action = (string) $request->get_param('action');
		if (in_array($action, ['allow', 'block', 'reset'], true)) {
			FirewallStore::bulk_set($action, BotCatalog::all());
		}
		return $this->get_firewall();
	}

	public function set_firewall_policy(\WP_REST_Request $request): \WP_REST_Response
	{
		$body   = (array) $request->get_json_params();
		$bot_id = isset($body['bot_id']) ? sanitize_text_field((string) $body['bot_id']) : '';
		$policy = isset($body['policy']) ? sanitize_text_field((string) $body['policy']) : '';
		if ('' !== $bot_id && '' !== $policy) {
			FirewallStore::set_policy($bot_id, $policy);
		}
		return $this->get_firewall();
	}

	/** Approval requests for the panel: who asked, from which client, what, and how it ended. */
	public function get_approvals(): \WP_REST_Response
	{
		$out = [];
		foreach (ApprovalStore::all() as $request) {
			$user   = get_userdata((int) $request['user_id']);
			$result = (array) ($request['result'] ?? []);
			$out[]  = [
				'id'         => $request['id'],
				'tool'       => $request['tool'],
				'args'       => $request['args'],
				'user'       => $user ? $user->display_name : '',
				'client'     => $this->connection_name((string) $request['connection']),
				'created_at' => gmdate('c', (int) $request['created_at']),
				'status'     => $request['status'],
				'result'     => (string) ($result['content'][0]['text'] ?? ''),
				'failed'     => !empty($result['isError']),
			];
		}
		return new \WP_REST_Response($out, 200);
	}

	public function decide_approval(\WP_REST_Request $request)
	{
		$body = (array) $request->get_json_params();
		if (!ApprovalStore::decide((string) $request['id'], !empty($body['approve']))) {
			return new \WP_Error('not_pending', 'This request is no longer waiting.', ['status' => 409]);
		}
		return $this->get_approvals();
	}

	/** The changes AI clients made that can still be undone, newest first. */
	public function get_changes(): \WP_REST_Response
	{
		$out = [];
		foreach (UndoStore::all() as $snapshot) {
			$out[] = [
				'token'      => (string) $snapshot['token'],
				'op'         => (string) ($snapshot['op'] ?? ''),
				'summary'    => (string) ($snapshot['summary'] ?? ''),
				'created_at' => gmdate('c', (int) $snapshot['created_at']),
				'expires_at' => gmdate('c', (int) $snapshot['expires_at']),
			];
		}
		return new \WP_REST_Response($out, 200);
	}

	public function undo_change(\WP_REST_Request $request)
	{
		$body   = (array) $request->get_json_params();
		$result = SiteTools::undo(['token' => (string) $request['token'], 'force' => !empty($body['force'])]);
		if (!empty($result['isError'])) {
			$data = (array) $result['structuredContent'];
			return new \WP_Error((string) $data['error'], (string) $data['message'], ['status' => 409, 'changed_since' => 'changed_since' === $data['error']]);
		}
		return $this->get_changes();
	}

	private function connection_name(string $connection): string
	{
		if (Settings::API_KEY_CONNECTION === $connection) {
			return 'API key';
		}
		$client = TokenStore::get_client(substr($connection, 6));
		return $client ? (string) $client['client_name'] : $connection;
	}

	/** Set a connection's access level: the API key, or a registered OAuth client. */
	public function set_access_level(\WP_REST_Request $request)
	{
		$body       = (array) $request->get_json_params();
		$connection = isset($body['connection']) ? (string) $body['connection'] : '';
		$level      = isset($body['level']) ? (string) $body['level'] : '';
		$known      = Settings::API_KEY_CONNECTION === $connection
			|| (0 === strpos($connection, 'oauth:') && TokenStore::get_client(substr($connection, 6)));
		if (!$known || !in_array($level, Settings::ACCESS_LEVELS, true)) {
			return new \WP_Error('invalid_access', 'Unknown connection or access level.', ['status' => 400]);
		}
		Settings::set_access_level($connection, $level);
		return $this->get_settings();
	}

	public function do_regenerate_key(): \WP_REST_Response
	{
		$key = Settings::generate_api_key(get_current_user_id());
		return new \WP_REST_Response(['api_key' => $key], 200);
	}

	public function do_reset_oauth(): \WP_REST_Response
	{
		$counts = TokenStore::reset_all_oauth_state();
		LogStore::log('OAuth Server', 'oauth:reset', [], $counts, 'success');
		return new \WP_REST_Response(['counts' => $counts], 200);
	}

	public function do_revoke_sessions(): \WP_REST_Response
	{
		$revoked = TokenStore::revoke_all_tokens();
		LogStore::log('OAuth Server', 'oauth:revoke_all', [], ['revoked' => $revoked], 'success');
		return new \WP_REST_Response(['revoked' => $revoked], 200);
	}
}
