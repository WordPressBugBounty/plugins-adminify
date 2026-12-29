<?php
/**
 * Self-hosted MCP server so Claude, ChatGPT and other clients can use this site over OAuth 2.1.
 * Boots on every request from Admin::init(); serving is gated by the panel's `enabled` setting.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\Server as OAuthServer;
use PXLBSAdminify\Inc\Admin\Features\MCP\OAuth\TokenStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\SessionStore;
use PXLBSAdminify\Inc\Admin\Features\MCP\Server\Server as McpServer;
use PXLBSAdminify\Inc\Admin\Features\MCP\API\RestController;
use PXLBSAdminify\Inc\Admin\Features\MCP\Firewall\Firewall;

/**
 * MCP bootstrap.
 */
final class MCP
{
	/** REST namespace the MCP endpoint lives under. */
	const REST_NAMESPACE = 'adminify-mcp/v1';

	/** Query var carrying the OAuth action for the domain-root endpoints. */
	const OAUTH_QUERY_VAR = 'pxlbsadminify_mcp_oauth';

	/** Daily cron hook: prunes expired tokens, codes and sessions. */
	const CRON_HOOK = 'pxlbsadminify_mcp_cleanup';

	private static $instance = null;

	/**
	 * Boot once per request.
	 *
	 * @return self
	 */
	public static function instance(): self
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct()
	{
		// Heal the schema now (no activation hook), not on a hook that may already have fired.
		Install::maybe_install();

		// OAuth 2.1 endpoints served at domain root (not under /wp-json/).
		add_action('init', [$this, 'register_oauth_rewrites']);
		add_filter('query_vars', [$this, 'register_oauth_query_var']);
		add_action('parse_request', [$this, 'handle_oauth_request']);
		add_filter('option_rewrite_rules', [OAuthServer::class, 'strip_unclaimed_rules']);

		// The MCP transport + the admin control plane for the settings panes.
		add_action('rest_api_init', [$this, 'register_routes']);

		// Keep our JSON-RPC + OAuth namespace uncacheable and envelope-intact.
		add_filter('rest_post_dispatch', [$this, 'force_no_store'], 10, 3);
		add_filter('rest_pre_echo_response', [$this, 'force_jsonrpc_version'], 999, 3);

		// Scheduled cleanup of expired OAuth + session state.
		add_action(self::CRON_HOOK, [TokenStore::class, 'cleanup_expired']);
		add_action(self::CRON_HOOK, [SessionStore::class, 'cleanup_expired']);
		add_action(self::CRON_HOOK, [LogStore::class, 'cleanup_expired']);

		// AI Firewall — gate AI crawlers at the WordPress layer.
		(new Firewall())->register();
	}

	/**
	 * The streamable-HTTP MCP endpoint. Auth is enforced inside the handler on
	 * every request (API key or Bearer token), so the route itself is public.
	 */
	public function register_routes(): void
	{
		$server = new McpServer();

		register_rest_route(self::REST_NAMESPACE, '/mcp', [
			'methods'             => ['GET', 'POST', 'DELETE', 'OPTIONS'],
			'callback'            => [$server, 'handle'],
			'permission_callback' => '__return_true',
		]);

		// Claude Desktop occasionally strips the trailing path segment; accept
		// the namespace root as an alias for the same handler.
		register_rest_route('adminify-mcp', '/v1', [
			'methods'             => ['GET', 'POST', 'DELETE', 'OPTIONS'],
			'callback'            => [$server, 'handle'],
			'permission_callback' => '__return_true',
		]);

		// Admin control plane for the React MCP screen (manage_options + nonce).
		(new RestController())->register_routes();
	}

	/** Register the OAuth rewrites and persist them — used after enabling. */
	public static function flush_rewrites(): void
	{
		self::instance()->register_oauth_rewrites();
		flush_rewrite_rules(false);
	}

	// OAuth rewrite plumbing

	/**
	 * OAuth endpoint slugs, filterable for sites that already serve a page at
	 * one of the defaults (membership plugins commonly own /register).
	 *
	 * @return array<string,string> action => slug
	 */
	public static function oauth_rewrite_paths(): array
	{
		return apply_filters('pxlbsadminify_mcp_oauth_rewrite_paths', [
			'authorize' => 'authorize',
			'token'     => 'token',
			'register'  => 'register',
		]);
	}

	/** Register the domain-root rewrite rules for OAuth + discovery. */
	public function register_oauth_rewrites(): void
	{
		add_rewrite_rule('\.well-known/oauth-protected-resource(/.*)?$', 'index.php?' . self::OAUTH_QUERY_VAR . '=protected_resource', 'top');
		add_rewrite_rule('\.well-known/oauth-authorization-server/?$', 'index.php?' . self::OAUTH_QUERY_VAR . '=metadata', 'top');

		foreach (self::oauth_rewrite_paths() as $action => $slug) {
			$slug = ltrim(trim((string) $slug), '/');
			if ('' === $slug) {
				continue;
			}
			add_rewrite_rule($slug . '/?$', 'index.php?' . self::OAUTH_QUERY_VAR . '=' . $action, 'top');
		}
	}

	/**
	 * @param array $vars
	 * @return array
	 */
	public function register_oauth_query_var($vars)
	{
		$vars[] = self::OAUTH_QUERY_VAR;
		return $vars;
	}

	/**
	 * Intercept a matched OAuth request and hand it to the OAuth server.
	 *
	 * @param \WP $wp
	 */
	public function handle_oauth_request($wp): void
	{
		if (empty($wp->query_vars[self::OAUTH_QUERY_VAR])) {
			return;
		}

		$action = sanitize_text_field($wp->query_vars[self::OAUTH_QUERY_VAR]);

		// Discovery metadata is always served; everything else needs the server on.
		if ('metadata' !== $action && 'protected_resource' !== $action) {
			if (!Settings::is_enabled()) {
				status_header(503);
				header('Content-Type: application/json');
				echo wp_json_encode(['error' => 'server_error', 'error_description' => 'Adminify MCP is currently disabled.']);
				exit;
			}
		}

		(new OAuthServer())->dispatch($action);
		exit;
	}

	// Response integrity guards

	/**
	 * Force no-store on every response under our REST namespace so edge/host
	 * caches never key an authenticated response by URL and replay it.
	 *
	 * @param \WP_REST_Response $response
	 * @param \WP_REST_Server   $server
	 * @param \WP_REST_Request  $request
	 * @return \WP_REST_Response
	 */
	public function force_no_store($response, $server, $request)
	{
		if (!$response instanceof \WP_REST_Response) {
			return $response;
		}
		$route = $request->get_route();
		if (is_string($route) && 0 === strpos($route, '/adminify-mcp')) {
			$response->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
			$response->header('Pragma', 'no-cache');
		}
		return $response;
	}

	/**
	 * Re-assert jsonrpc:"2.0" after any upstream transformer that float-casts
	 * it to "2" (strict MCP clients reject the response otherwise).
	 *
	 * @param array|mixed      $result
	 * @param \WP_REST_Server  $server
	 * @param \WP_REST_Request $request
	 * @return array|mixed
	 */
	public function force_jsonrpc_version($result, $server, $request)
	{
		$route = $request->get_route();
		if (!is_string($route) || 0 !== strpos($route, '/adminify-mcp')) {
			return $result;
		}
		if (is_array($result) && isset($result['jsonrpc'])) {
			$result['jsonrpc'] = '2.0';
		}
		return $result;
	}
}
