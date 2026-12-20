<?php
/**
 * MCP stdio entry point spawned by the Claude Code CLI; never web-reachable.
 * Boots WordPress, checks the one-time secret from ClaudeCliClient, then runs CliMcpServer.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

// CLI only — never serve this over the web.
if ('cli' !== PHP_SAPI) {
	http_response_code(404);
	exit;
}

$secret = getenv('ADMINIFY_MCP_SECRET');
if (!is_string($secret) || '' === $secret) {
	fwrite(STDERR, "adminify-mcp: missing secret\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

// Locate and load WordPress.
$wp_load = getenv('ADMINIFY_WP_LOAD');
if (!is_string($wp_load) || '' === $wp_load || !is_file($wp_load)) {
	// Fallback: walk up from this file to find wp-load.php.
	$dir = __DIR__;
	for ($i = 0; $i < 12; $i++) {
		if (is_file($dir . '/wp-load.php')) {
			$wp_load = $dir . '/wp-load.php';
			break;
		}
		$parent = dirname($dir);
		if ($parent === $dir) {
			break;
		}
		$dir = $parent;
	}
}
if (!is_string($wp_load) || !is_file($wp_load)) {
	fwrite(STDERR, "adminify-mcp: could not locate wp-load.php\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

// MCP owns stdout: one PHP warning there corrupts the JSON-RPC stream, so errors go to stderr.
@ini_set('display_errors', 'stderr'); // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors, Squiz.PHP.DiscouragedFunctions.Discouraged -- CLI only, keeps errors off the JSON-RPC stdout

// Discard anything WordPress prints while loading, then send errors to stderr.
define('WP_USE_THEMES', false);
ob_start();
require $wp_load;
ob_end_clean();
if (!defined('ABSPATH')) {
	fwrite(STDERR, "adminify-mcp: WordPress did not load\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}
@ini_set('display_errors', 'stderr'); // phpcs:ignore PluginCheck.CodeAnalysis.PHPErrorReporting.IniDirectiveDisplay_errors, Squiz.PHP.DiscouragedFunctions.Discouraged -- CLI only, keeps errors off the JSON-RPC stdout

use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\CliMcpServer;

// The secret must match a one-time transient whose value is the acting user id,
// so the environment cannot pick another user.
$key    = 'adminify_ai_cli_mcp_' . hash('sha256', $secret);
$stored = get_transient($key);
delete_transient($key); // one-time use, regardless of outcome.

if (false === $stored) {
	fwrite(STDERR, "adminify-mcp: invalid or expired secret\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

$user_id = (int) $stored;
if ($user_id < 1) {
	fwrite(STDERR, "adminify-mcp: no user bound to secret\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

wp_set_current_user($user_id);
if (!current_user_can('manage_options')) {
	fwrite(STDERR, "adminify-mcp: user lacks manage_options\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

if (!class_exists(CliMcpServer::class)) {
	fwrite(STDERR, "adminify-mcp: server class not loaded\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes to the stderr stream, not a file
	exit(1);
}

$allow_writes = '1' === (string) getenv('ADMINIFY_MCP_ALLOW_WRITES');

$server = new CliMcpServer($allow_writes);
$server->serve(STDIN, STDOUT);
