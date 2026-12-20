<?php
/**
 * Claude Code CLI transport — subscription-backed, no API key.
 *
 * @package PXLBSAdminify\Inc\Admin\ApiKeys
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\ApiKeys\Clients;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\Subscription;
use WP_Error;

/**
 * Runs one chat turn through the local `claude` CLI in headless mode, on the owner's Claude subscription.
 * Every call is tool-locked: file/shell tools are disallowed, only the plugin's MCP tools via with_mcp().
 */
class ClaudeCliClient
{
	/** Hard wall-clock cap for a single turn, seconds. */
	const TIMEOUT = 120;

	/** Built-in Claude Code tools that must never run from a web request. */
	const BLOCKED_TOOLS = [
		'Bash', 'Edit', 'Write', 'Read', 'Glob', 'Grep', 'NotebookEdit',
		'WebFetch', 'WebSearch', 'Task', 'TodoWrite', 'KillShell', 'BashOutput',
	];

	/** @var string Absolute path to the claude binary. */
	private $binary;

	/** @var string Model alias or full id (empty = CLI default). */
	private $model;

	/** @var string OAuth token from `claude setup-token` (empty = ambient auth). */
	private $token;

	/** @var string|null MCP config JSON to expose the plugin's tools, or null for none. */
	private $mcp_config = null;

	/** @var array<int, string> MCP tool names to allow when mcp is wired. */
	private $mcp_allowed = [];

	public function __construct(string $binary, string $model = '', string $token = '')
	{
		$this->binary = $binary;
		$this->model  = $model;
		$this->token  = $token;
	}

	/**
	 * Build from the subscription set up on Settings › API Keys; pick the model with with_model().
	 */
	public static function from_settings(): self
	{
		return new self(Subscription::binary(), '', Subscription::token());
	}

	/**
	 * Opt this call into the plugin's MCP tools.
	 *
	 * @param string            $config_json {"mcpServers":{...}} pointing at the plugin's MCP endpoint.
	 * @param array<int,string> $allowed     Fully-qualified tool names, e.g. mcp__adminify__create_post.
	 */
	public function with_mcp(string $config_json, array $allowed): self
	{
		$this->mcp_config  = $config_json;
		$this->mcp_allowed = $allowed;
		return $this;
	}

	/**
	 * Is a usable claude binary present and executable?
	 */
	public static function detect_binary(string $configured = ''): string
	{
		$candidates = [];
		if ('' !== $configured) {
			$candidates[] = $configured;
		}
		// Common install locations (npm global, native installer, homebrew).
		$home = self::home_dir();
		if ('' !== $home) {
			$candidates[] = $home . '/.local/bin/claude';
			$candidates[] = $home . '/.claude/local/claude';
		}
		$candidates[] = '/usr/local/bin/claude';
		$candidates[] = '/opt/homebrew/bin/claude';

		foreach ($candidates as $path) {
			if ('' !== $path && @is_file($path) && @is_executable($path)) {
				return $path;
			}
		}

		// Fall back to PATH lookup via `command -v`.
		$found = self::which('claude');
		return '' !== $found ? $found : '';
	}

	/**
	 * Find a CLI php for the MCP stdio server; under php-fpm PHP_BINARY is the fpm binary, not a CLI.
	 */
	public static function detect_php_binary(string $configured = ''): string
	{
		$candidates = [];
		if ('' !== $configured) {
			$candidates[] = $configured;
		}
		if (defined('PHP_BINARY') && '' !== PHP_BINARY && false === stripos(PHP_BINARY, 'fpm')) {
			$candidates[] = PHP_BINARY;
			// A php-fpm sibling often has a `php` CLI next to it.
			$candidates[] = preg_replace('/php-fpm[\d.]*$/', 'php', PHP_BINARY);
		}
		$candidates[] = '/usr/local/bin/php';
		$candidates[] = '/opt/homebrew/bin/php';
		$candidates[] = '/usr/bin/php';

		foreach ($candidates as $path) {
			if (is_string($path) && '' !== $path && @is_file($path) && @is_executable($path)) {
				return $path;
			}
		}

		$found = self::which('php');
		return '' !== $found ? $found : '';
	}

	/**
	 * Run one chat turn.
	 *
	 * @param string                                           $system   System prompt.
	 * @param array<int, array{role: string, content: string}> $messages Conversation, oldest first.
	 * @return string|WP_Error Assistant reply text.
	 */
	public function chat(string $system, array $messages)
	{
		if ('' === $this->binary) {
			return new WP_Error('ai_cli_missing', __('The Claude Code CLI was not found on this server.', 'adminify'), ['status' => 409]);
		}
		if (!function_exists('proc_open')) {
			return new WP_Error('ai_cli_no_proc', __('This server disables proc_open, so the CLI transport cannot run.', 'adminify'), ['status' => 500]);
		}

		$prompt = self::flatten($messages);
		if ('' === trim($prompt)) {
			return new WP_Error('ai_bad_request', __('No message to send.', 'adminify'), ['status' => 400]);
		}

		[$cmd, $env] = $this->build_command($system);

		$result = $this->run($cmd, $env, $prompt);
		if (is_wp_error($result)) {
			return $result;
		}

		return $this->parse_json($result);
	}

	/**
	 * Use another model for this client's calls ('default' or '' for the CLI's).
	 */
	public function with_model(string $model): self
	{
		$this->model = 'default' === $model ? '' : $model;
		return $this;
	}

	/**
	 * Ask about one image, sent as a content block in a stream-json message, with no file on disk.
	 *
	 * @param string $system System prompt.
	 * @param string $prompt What to ask about it.
	 * @param string $base64 The image, base64 encoded.
	 * @param string $mime   Its mime type.
	 * @return string|WP_Error The reply.
	 */
	public function look(string $system, string $prompt, string $base64, string $mime)
	{
		if ('' === $this->binary) {
			return new WP_Error('ai_cli_missing', __('The Claude Code CLI was not found on this server.', 'adminify'), ['status' => 409]);
		}
		if (!function_exists('proc_open')) {
			return new WP_Error('ai_cli_no_proc', __('This server disables proc_open, so the CLI transport cannot run.', 'adminify'), ['status' => 500]);
		}

		[$cmd, $env] = $this->build_command($system);
		// In and out as stream-json: the image travels inside the message.
		$at = array_search('--output-format', $cmd, true);
		array_splice($cmd, (int) $at, 2, ['--input-format', 'stream-json', '--output-format', 'stream-json', '--verbose']);

		$message = wp_json_encode([
			'type'    => 'user',
			'message' => [
				'role'    => 'user',
				'content' => [
					['type' => 'text', 'text' => $prompt],
					['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $base64]],
				],
			],
		]);

		$out = $this->run($cmd, $env, $message . "\n");
		if (is_wp_error($out)) {
			return $out;
		}

		// One JSON object a line; the last, of type "result", is the answer.
		foreach (array_reverse(preg_split('/\R/', trim($out))) as $line) {
			if (false !== strpos($line, '"type":"result"')) {
				return $this->parse_json($line);
			}
		}

		return new WP_Error('ai_cli_empty', __('The Claude Code CLI returned nothing.', 'adminify'), ['status' => 502]);
	}

	/**
	 * Verify the binary + auth work with one tiny turn.
	 *
	 * @return true|WP_Error
	 */
	public function test()
	{
		$reply = $this->chat('You are a connection test. Reply with exactly: OK', [
			['role' => 'user', 'content' => 'ping'],
		]);
		return is_wp_error($reply) ? $reply : true;
	}

	/* command assembly */

	/**
	 * @return array{0: array<int,string>, 1: array<string,string>}
	 */
	private function build_command(string $system): array
	{
		$cmd = [
			$this->binary,
			'--print',
			'--output-format', 'json',
		];

		if ('' !== $this->model) {
			$cmd[] = '--model';
			$cmd[] = $this->model;
		}

		if ('' !== trim($system)) {
			$cmd[] = '--append-system-prompt';
			$cmd[] = $system;
		}

		// Lock the built-in tools out on every call.
		$cmd[] = '--disallowedTools';
		$cmd[] = implode(' ', self::BLOCKED_TOOLS);

		if (null !== $this->mcp_config) {
			// Only the plugin's MCP server; nothing the user's machine configures.
			$cmd[] = '--strict-mcp-config';
			$cmd[] = '--mcp-config';
			$cmd[] = $this->mcp_config;
			$cmd[] = '--permission-mode';
			$cmd[] = 'bypassPermissions'; // Approval is enforced plugin-side before enabling a write tool.
			if ($this->mcp_allowed) {
				$cmd[] = '--allowedTools';
				$cmd[] = implode(' ', $this->mcp_allowed);
			}
		} else {
			// No tools at all: strict empty MCP set + plan mode.
			$cmd[] = '--strict-mcp-config';
			$cmd[] = '--mcp-config';
			$cmd[] = '{"mcpServers":{}}';
		}

		$env = self::base_env();
		if ('' !== $this->token) {
			$env['CLAUDE_CODE_OAUTH_TOKEN'] = $this->token;
		}

		return [$cmd, $env];
	}

	/**
	 * Fold a conversation into a single prompt. Prior turns are labelled so the
	 * model keeps context; the final user turn is the live question.
	 *
	 * @param array<int, array{role: string, content: string}> $messages
	 */
	private static function flatten(array $messages): string
	{
		if (1 === count($messages)) {
			return (string) $messages[0]['content'];
		}
		$lines = [];
		foreach ($messages as $m) {
			$who     = 'assistant' === ($m['role'] ?? '') ? 'Assistant' : 'User';
			$lines[] = $who . ': ' . (string) ($m['content'] ?? '');
		}
		return implode("\n\n", $lines);
	}

	/* process */

	/**
	 * @param array<int,string>    $cmd
	 * @param array<string,string> $env
	 * @return string|WP_Error Raw stdout.
	 */
	private function run(array $cmd, array $env, string $stdin)
	{
		$descriptors = [
			0 => ['pipe', 'r'],
			1 => ['pipe', 'w'],
			2 => ['pipe', 'w'],
		];

		$cwd = self::working_dir();

		$process = @proc_open($cmd, $descriptors, $pipes, $cwd, $env); // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- runs the user's local claude CLI, admin-only opt-in
		if (!is_resource($process)) {
			return new WP_Error('ai_cli_spawn', __('Could not start the Claude Code CLI.', 'adminify'), ['status' => 500]);
		}

		fwrite($pipes[0], $stdin); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- process pipe, not a file
		fclose($pipes[0]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file

		stream_set_blocking($pipes[1], false);
		stream_set_blocking($pipes[2], false);

		$stdout   = '';
		$stderr   = '';
		$deadline = microtime(true) + self::TIMEOUT;

		do {
			$read   = [$pipes[1], $pipes[2]];
			$write  = null;
			$except = null;
			$left   = $deadline - microtime(true);
			if ($left <= 0) {
				proc_terminate($process, 9);
				fclose($pipes[1]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
				fclose($pipes[2]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
				proc_close($process);
				return new WP_Error('ai_cli_timeout', __('The Claude Code CLI timed out.', 'adminify'), ['status' => 504]);
			}

			$ready = @stream_select($read, $write, $except, (int) $left, 0);
			if (false === $ready) {
				break;
			}
			foreach ($read as $stream) {
				$chunk = fread($stream, 8192); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread -- process pipe, not a file
				if ('' === $chunk || false === $chunk) {
					continue;
				}
				if ($stream === $pipes[1]) {
					$stdout .= $chunk;
				} else {
					$stderr .= $chunk;
				}
			}

			$status = proc_get_status($process);
		} while ($status['running'] || !feof($pipes[1]) || !feof($pipes[2]));

		fclose($pipes[1]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
		fclose($pipes[2]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
		$exit = proc_close($process);

		if (0 !== $exit && '' === trim($stdout)) {
			$detail = trim($stderr);
			if ('' === $detail) {
				/* translators: %d: process exit code. */
				$detail = sprintf(__('The Claude Code CLI exited with code %d.', 'adminify'), $exit);
			}
			return new WP_Error('ai_cli_failed', $this->humanize($detail), ['status' => 502]);
		}

		return $stdout;
	}

	/**
	 * Pull the reply out of `--output-format json`.
	 *
	 * @return string|WP_Error
	 */
	private function parse_json(string $stdout)
	{
		$data = json_decode(trim($stdout), true);
		if (!is_array($data)) {
			// Some builds print plain text even with json; take it if non-empty.
			$text = trim($stdout);
			return '' !== $text ? $text : new WP_Error('ai_cli_empty', __('The Claude Code CLI returned nothing.', 'adminify'), ['status' => 502]);
		}

		if (!empty($data['is_error'])) {
			$msg = isset($data['result']) ? (string) $data['result'] : __('The Claude Code CLI reported an error.', 'adminify');
			return new WP_Error('ai_cli_error', $this->humanize($msg), ['status' => 502]);
		}

		$text = isset($data['result']) ? (string) $data['result'] : '';
		if ('' === trim($text)) {
			return new WP_Error('ai_cli_empty', __('Claude returned an empty response.', 'adminify'), ['status' => 502]);
		}

		// Headless mode cannot prompt, so name any denied tool rather than let the reply trail off.
		$denied = [];
		foreach ((array) ($data['permission_denials'] ?? []) as $denial) {
			if (is_array($denial) && !empty($denial['tool_name'])) {
				$denied[] = (string) $denial['tool_name'];
			}
		}
		if ($denied) {
			/* translators: %s: comma-separated tool names. */
			$text .= "\n\n_" . sprintf(__('Stopped: the assistant tried to use %s, which is not available in this chat.', 'adminify'), implode(', ', array_unique($denied))) . '_';
		}

		return $text;
	}

	/** Turn raw CLI/auth errors into something a site admin can act on. */
	private function humanize(string $detail): string
	{
		$low     = strtolower($detail);
		$signals = ['invalid api key', 'unauthorized', 'oauth', 'log in', 'logged in', '/login', 'authenticate', 'not authenticated', 'credentials'];
		foreach ($signals as $needle) {
			if (false !== strpos($low, $needle)) {
				return __('Claude Code is not authenticated for the web server. Run `claude setup-token` in a terminal on this server and paste the token into the Authentication token field above. (The server process cannot reach a normal `claude` login.)', 'adminify');
			}
		}
		return mb_substr($detail, 0, 300);
	}

	/* environment helpers */

	/**
	 * Inherit the parent environment and layer overrides on top; a restricted env breaks subscription auth.
	 *
	 * @return array<string,string>
	 */
	private static function base_env(): array
	{
		$env = [];
		$all = function_exists('getenv') ? getenv() : [];
		if (is_array($all)) {
			foreach ($all as $k => $v) {
				if (is_string($k) && is_scalar($v)) {
					$env[$k] = (string) $v;
				}
			}
		}

		$home = self::home_dir();
		if ('' !== $home) {
			$env['HOME'] = $home;
		} elseif (empty($env['HOME'])) {
			$env['HOME'] = sys_get_temp_dir();
		}
		if (empty($env['PATH'])) {
			$env['PATH'] = '/usr/local/bin:/usr/bin:/bin:/opt/homebrew/bin';
		}
		// Keep the CLI non-interactive: never open a browser or prompt.
		$env['CLAUDE_CODE_ENTRYPOINT'] = 'adminify-wp';

		return $env;
	}

	private static function home_dir(): string
	{
		$home = getenv('HOME');
		if (is_string($home) && '' !== $home) {
			return $home;
		}
		$user = wp_get_current_user();
		unset($user);
		return '';
	}

	private static function working_dir(): string
	{
		$dir = get_temp_dir();
		return is_string($dir) && '' !== $dir ? $dir : sys_get_temp_dir();
	}

	private static function which(string $bin): string
	{
		if (!function_exists('proc_open')) {
			return '';
		}
		$descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
		$process     = @proc_open(['command', '-v', $bin], $descriptors, $pipes, null, self::base_env()); // phpcs:ignore Generic.PHP.ForbiddenFunctions.Found -- runs the user's local claude CLI, admin-only opt-in
		if (!is_resource($process)) {
			return '';
		}
		$out = stream_get_contents($pipes[1]);
		fclose($pipes[1]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
		fclose($pipes[2]); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- process pipe, not a file
		proc_close($process);
		$path = trim((string) $out);
		return ('' !== $path && @is_executable($path)) ? $path : '';
	}
}
