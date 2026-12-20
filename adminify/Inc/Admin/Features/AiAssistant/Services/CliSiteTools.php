<?php
/**
 * The assistant's site tools, offered to a Claude subscription call.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ClaudeCliClient;

/**
 * The CLI client only runs a call; which tools it may use is the assistant's.
 */
class CliSiteTools
{
	/**
	 * Wire the plugin's tools into this call via the mcp-stdio.php server, authed by a one-time secret.
	 * Write tools only with $allow_writes, as headless CLI mode has no approval card.
	 *
	 * @param ClaudeCliClient $client       The call to wire them into.
	 * @param int             $user_id      Acting user (must have manage_options).
	 * @param bool            $allow_writes Offer write tools too.
	 * @return ClaudeCliClient
	 */
	public static function attach(ClaudeCliClient $client, int $user_id, bool $allow_writes = false): ClaudeCliClient
	{
		$php = ClaudeCliClient::detect_php_binary();
		if ('' === $php || $user_id < 1 || !function_exists('set_transient')) {
			return $client; // No usable php / user, fall back to a plain chat turn.
		}

		$entry = dirname(__DIR__) . '/mcp-stdio.php';
		if (!@is_file($entry)) {
			return $client;
		}

		// One-time secret → user id, valid briefly. The stdio server consumes it.
		$secret = bin2hex(random_bytes(32));
		set_transient('adminify_ai_cli_mcp_' . hash('sha256', $secret), $user_id, 3 * MINUTE_IN_SECONDS);

		$wp_load = defined('ABSPATH') ? ABSPATH . 'wp-load.php' : '';

		// Hand the child the DB socket that works in this SAPI; the CLI default may differ.
		$args   = [];
		$socket = (string) ini_get('mysqli.default_socket');
		if ('' !== $socket) {
			$args = ['-d', 'mysqli.default_socket=' . $socket, '-d', 'pdo_mysql.default_socket=' . $socket];
		}
		$args[] = $entry;

		$config = [
			'mcpServers' => [
				CliMcpServer::SERVER_NAME => [
					'command' => $php,
					'args'    => $args,
					'env'     => [
						'ADMINIFY_WP_LOAD'          => $wp_load,
						'ADMINIFY_MCP_SECRET'       => $secret,
						'ADMINIFY_MCP_ALLOW_WRITES' => $allow_writes ? '1' : '0',
					],
				],
			],
		];

		$allowed = [];
		foreach (Tools::available() as $name => $def) {
			if (!$allow_writes && 'write' === ($def['type'] ?? 'read')) {
				continue;
			}
			$allowed[] = 'mcp__' . CliMcpServer::SERVER_NAME . '__' . $name;
		}

		if (empty($allowed)) {
			return $client; // Nothing to offer (e.g. site-context consent off).
		}

		return $client->with_mcp((string) wp_json_encode($config), $allowed);
	}
}
