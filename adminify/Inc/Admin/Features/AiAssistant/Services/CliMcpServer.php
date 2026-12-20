<?php
/**
 * Minimal MCP (Model Context Protocol) stdio server exposing the AI
 * Assistant's WordPress tools to a locally-spawned Claude Code CLI.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}


/**
 * MCP stdio transport (newline JSON-RPC) exposing the same Tools to `claude -p --mcp-config`.
 * Write tools are withheld unless opted in: CLI mode is headless, with no approval card.
 */
class CliMcpServer
{
	const PROTOCOL_VERSION = '2024-11-05';
	const SERVER_NAME      = 'adminify';

	/** @var bool Whether write tools are offered this session. */
	private $allow_writes;

	public function __construct(bool $allow_writes = false)
	{
		$this->allow_writes = $allow_writes;
	}

	/**
	 * Read JSON-RPC messages from a stream until EOF, writing replies to
	 * another. One compact JSON object per line, no embedded newlines.
	 *
	 * @param resource $in  Readable stream (stdin).
	 * @param resource $out Writable stream (stdout).
	 */
	public function serve($in, $out): void
	{
		while (false !== ($line = fgets($in))) {
			$line = trim($line);
			if ('' === $line) {
				continue;
			}

			$request = json_decode($line, true);
			if (!is_array($request)) {
				$this->send($out, $this->error(null, -32700, 'Parse error'));
				continue;
			}

			$response = $this->dispatch($request);
			// Notifications (no id) get no response.
			if (null !== $response) {
				$this->send($out, $response);
			}
		}
	}

	/**
	 * @param array<string, mixed> $request
	 * @return array<string, mixed>|null Response, or null for a notification.
	 */
	public function dispatch(array $request)
	{
		$method = isset($request['method']) ? (string) $request['method'] : '';
		$id     = $request['id'] ?? null;
		$params = isset($request['params']) && is_array($request['params']) ? $request['params'] : [];

		// Notifications carry no id and expect no reply.
		if (null === $id && 0 === strpos($method, 'notifications/')) {
			return null;
		}

		switch ($method) {
			case 'initialize':
				return $this->result($id, $this->initialize($params));
			case 'ping':
				return $this->result($id, (object) []);
			case 'tools/list':
				return $this->result($id, ['tools' => $this->tools_list()]);
			case 'tools/call':
				return $this->result($id, $this->tools_call($params));
			default:
				if (null === $id) {
					return null; // Unknown notification, ignore.
				}
				return $this->error($id, -32601, 'Method not found: ' . $method);
		}
	}

	/**
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>
	 */
	private function initialize(array $params): array
	{
		$version = isset($params['protocolVersion']) && is_string($params['protocolVersion'])
			? $params['protocolVersion']
			: self::PROTOCOL_VERSION;

		return [
			'protocolVersion' => $version,
			'capabilities'    => ['tools' => (object) []],
			'serverInfo'      => [
				'name'    => self::SERVER_NAME,
				'version' => defined('PXLBSADMINIFY_VER') ? (string) PXLBSADMINIFY_VER : '1.0.0',
			],
		];
	}

	/**
	 * The tools offered, in MCP shape (name, description, inputSchema).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function tools_list(): array
	{
		$out = [];
		foreach (Tools::available() as $name => $def) {
			if (!$this->allow_writes && 'write' === ($def['type'] ?? 'read')) {
				continue;
			}
			$out[] = [
				'name'        => $name,
				'description' => (string) $def['description'],
				'inputSchema' => self::input_schema($def),
			];
		}
		return $out;
	}

	/**
	 * Build a JSON Schema object for a tool's parameters.
	 *
	 * @param array<string, mixed> $def
	 * @return array<string, mixed>
	 */
	private static function input_schema(array $def): array
	{
		$params = $def['params'] ?? [];
		$props  = [];
		if (is_array($params)) {
			foreach ($params as $key => $meta) {
				if (!is_array($meta)) {
					continue;
				}
				$props[$key] = [
					'type'        => (string) ($meta['type'] ?? 'string'),
					'description' => (string) ($meta['description'] ?? ''),
				];
			}
		}
		return [
			'type'       => 'object',
			'properties' => empty($props) ? (object) [] : $props,
			'required'   => array_values((array) ($def['required'] ?? [])),
		];
	}

	/**
	 * Execute one tool call and wrap the result in MCP content blocks.
	 *
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>
	 */
	private function tools_call(array $params): array
	{
		$name = isset($params['name']) ? (string) $params['name'] : '';
		$args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : [];

		if ('' === $name) {
			return $this->tool_error('No tool name given.');
		}

		// Guard: a withheld write tool must not run even if the model names it.
		if (!$this->allow_writes && Tools::needs_approval($name)) {
			return $this->tool_error('This tool is disabled. Enable write actions for the Claude subscription transport in AI Assistant settings.');
		}

		$result = Tools::execute($name, $args);
		if (is_wp_error($result)) {
			return $this->tool_error($result->get_error_message());
		}

		return [
			'content' => [[
				'type' => 'text',
				'text' => (string) wp_json_encode($result),
			]],
		];
	}

	/**
	 * @return array<string, mixed> MCP tool-call error result (not a JSON-RPC error).
	 */
	private function tool_error(string $message): array
	{
		return [
			'content' => [['type' => 'text', 'text' => $message]],
			'isError' => true,
		];
	}

	/* JSON-RPC envelope helpers */

	/**
	 * @param mixed $id
	 * @param mixed $result
	 * @return array<string, mixed>
	 */
	private function result($id, $result): array
	{
		return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
	}

	/**
	 * @param mixed $id
	 * @return array<string, mixed>
	 */
	private function error($id, int $code, string $message): array
	{
		return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
	}

	/**
	 * @param resource            $out
	 * @param array<string, mixed> $payload
	 */
	private function send($out, array $payload): void
	{
		fwrite($out, wp_json_encode($payload) . "\n"); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- writes JSON-RPC to the stdout stream
		fflush($out);
	}
}
