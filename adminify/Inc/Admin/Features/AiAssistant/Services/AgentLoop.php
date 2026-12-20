<?php
/**
 * The agent loop: chat with tools, halt on write actions.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ProviderClient;
use WP_Error;

/**
 * Runs one user turn as an agent: read tools run freely, a write tool halts for approval.
 * Returns a reply, a pending action with `state` to continue from, or a WP_Error.
 */
class AgentLoop
{
	const MAX_ITERATIONS = 6;

	/**
	 * @param string                                           $system   System prompt.
	 * @param array<int, array{role: string, content: string}> $messages Plain user/assistant turns.
	 * @param array<int, mixed>                                $state    Prior tool exchange (continuation only).
	 * @param array<string, mixed>|null                        $decision ['approve' => bool] (continuation only).
	 * @return array<string, mixed>|WP_Error
	 */
	public static function run(string $system, array $messages, array $state = [], $decision = null)
	{
		$settings = AssistantSettings::instance();
		$provider = $settings->provider();
		$api_key  = $settings->api_key($provider);

		if ('' === $api_key) {
			return new WP_Error('ai_not_configured', __('No API key for the chosen provider. Add one under Adminify Settings › API Keys.', 'adminify'), ['status' => 409]);
		}

		// Gemini speaks a different wire format (and its function calls carry
		// no ids), so it has its own loop with the same approval contract.
		if ('google' === $provider) {
			return self::run_google($api_key, $settings->model($provider), $system, $messages, $state, $decision);
		}

		$model     = $settings->model($provider);
		$anthropic = 'anthropic' === $provider;

		$convo = $anthropic
			? array_map(static fn($m) => ['role' => $m['role'], 'content' => $m['content']], $messages)
			: array_merge([['role' => 'system', 'content' => $system]], $messages);

		// Replay the sanitized exchange, then run only the call whose id the user approved,
		// so tampered state cannot make a different action run.
		if ($state) {
			$safe = self::sanitize_state($state, $anthropic);
			if (is_wp_error($safe)) {
				return $safe;
			}
			$convo = array_merge($convo, $safe['blocks']);

			$approved_id = is_array($decision) ? (string) ($decision['id'] ?? '') : '';
			$pending     = ('' !== $approved_id && isset($safe['pending_by_id'][$approved_id]))
				? $safe['pending_by_id'][$approved_id]
				: null;

			if (!$pending || !is_array($decision)) {
				return new WP_Error('ai_bad_state', __('That action is no longer awaiting approval.', 'adminify'), ['status' => 400]);
			}

			if (!empty($decision['approve'])) {
				$result  = Tools::execute($pending['name'], $pending['args']);
				$payload = is_wp_error($result) ? ['error' => $result->get_error_message()] : $result;
			} else {
				$payload = ['denied' => 'The user declined this action. Do not retry it; explain alternatives instead.'];
			}

			$convo[] = self::tool_result_message($anthropic, $approved_id, wp_json_encode($payload));
		}

		for ($i = 0; $i < self::MAX_ITERATIONS; $i++) {
			$data = $anthropic
				? self::call_anthropic($api_key, $model, $system, $convo)
				: self::call_openai($provider, $api_key, $model, $convo);

			if (is_wp_error($data)) {
				return $data;
			}

			$parsed = $anthropic ? self::parse_anthropic($data) : self::parse_openai($data);

			if (!$parsed['tool_calls']) {
				if ('' === $parsed['text']) {
					return new WP_Error('ai_empty', __('The AI returned an empty response.', 'adminify'), ['status' => 502]);
				}
				return ['reply' => $parsed['text']];
			}

			// Keep the assistant's tool-use message in the running exchange.
			$convo[] = $parsed['assistant_message'];

			// Run all read tools first, so the only unresolved calls left are writes.
			$writes = [];
			foreach ($parsed['tool_calls'] as $call) {
				if (Tools::needs_approval($call['name'])) {
					$writes[] = $call;
					continue;
				}
				$result  = Tools::execute($call['name'], $call['args']);
				$payload = is_wp_error($result) ? ['error' => $result->get_error_message()] : $result;
				$convo[] = self::tool_result_message($anthropic, $call['id'], wp_json_encode($payload));
			}

			if (!$writes) {
				continue; // reads only, feed results back for the next step
			}

			// More than one write in a turn is ambiguous to approve, so refuse and let the model
			// retry singly.
			if (count($writes) > 1) {
				foreach ($writes as $call) {
					$convo[] = self::tool_result_message(
						$anthropic,
						$call['id'],
						wp_json_encode(['error' => 'Request one action at a time so it can be approved individually.'])
					);
				}
				continue;
			}

			// Exactly one write: halt for approval, bound to its id.
			$call = $writes[0];
			return [
				'pending' => [
					'id'      => $call['id'],
					'name'    => $call['name'],
					'args'    => $call['args'],
					'summary' => Tools::describe($call['name'], $call['args']),
				],
				'state'   => self::state_since_messages($convo, count($messages), $anthropic),
			];
		}

		return new WP_Error('ai_loop_limit', __('The assistant used too many steps for one request, try a narrower question.', 'adminify'), ['status' => 502]);
	}

	/* Gemini */

	/**
	 * The agent loop against Gemini function calling.
	 * Gemini calls have no ids, so one is derived from position and recomputed on approval.
	 *
	 * @param array<int, array{role: string, content: string}> $messages
	 * @param array<int, mixed>                                $state
	 * @param array<string, mixed>|null                        $decision
	 * @return array<string, mixed>|WP_Error
	 */
	private static function run_google(string $api_key, string $model, string $system, array $messages, array $state = [], $decision = null)
	{
		$declarations = [];
		foreach (Tools::available() as $name => $def) {
			$declaration = ['name' => $name, 'description' => $def['description']];
			if (!empty((array) $def['params'])) {
				$declaration['parameters'] = [
					'type'       => 'object',
					'properties' => $def['params'],
					'required'   => $def['required'],
				];
			}
			$declarations[] = $declaration;
		}

		$contents = [];
		foreach ($messages as $message) {
			$contents[] = [
				'role'  => 'assistant' === $message['role'] ? 'model' : 'user',
				'parts' => [['text' => $message['content']]],
			];
		}
		$offset = count($contents); // state items are indexed from here

		if ($state) {
			$safe = self::sanitize_google_state($state);
			if (is_wp_error($safe)) {
				return $safe;
			}
			$contents = array_merge($contents, $safe['contents']);

			$approved_id = is_array($decision) ? (string) ($decision['id'] ?? '') : '';
			$pending     = ('' !== $approved_id && isset($safe['pending_by_id'][$approved_id]))
				? $safe['pending_by_id'][$approved_id]
				: null;

			if (!$pending || !is_array($decision)) {
				return new WP_Error('ai_bad_state', __('That action is no longer awaiting approval.', 'adminify'), ['status' => 400]);
			}

			if (!empty($decision['approve'])) {
				$result  = Tools::execute($pending['name'], $pending['args']);
				$payload = is_wp_error($result) ? ['error' => $result->get_error_message()] : $result;
			} else {
				$payload = ['denied' => 'The user declined this action. Do not retry it; explain alternatives instead.'];
			}

			// All calls of a model turn are answered in one user turn, which the approved call joins.
			$part = self::google_response_part($pending['name'], $payload);
			$last = count($contents) - 1;
			if ('user' === $contents[$last]['role'] && isset($contents[$last]['parts'][0]['functionResponse'])) {
				$contents[$last]['parts'][] = $part;
			} else {
				$contents[] = ['role' => 'user', 'parts' => [$part]];
			}
		}

		$body = [
			'system_instruction' => ['parts' => [['text' => $system]]],
			'generationConfig'   => ['maxOutputTokens' => ProviderClient::MAX_TOKENS],
		];
		if ($declarations) {
			$body['tools'] = [['functionDeclarations' => $declarations]];
		}

		$retried = false;
		for ($i = 0; $i < self::MAX_ITERATIONS; $i++) {
			$body['contents'] = $contents;

			$response = wp_remote_post(
				'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
				[
					'timeout' => ProviderClient::TIMEOUT,
					'headers' => [
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $api_key,
					],
					'body'    => wp_json_encode($body),
				]
			);

			$data = ProviderClient::unwrap($response, 'Google');
			if (is_wp_error($data)) {
				// One retry on a transient refusal (rate limit / overloaded
				// model): Gemini's "high demand" answers usually clear in seconds.
				$upstream = (int) (((array) $data->get_error_data())['upstream'] ?? 0);
				if (!$retried && in_array($upstream, [429, 503], true)) {
					$retried = true;
					usleep(1500000);
					$i--; // the retry does not count against the step limit
					continue;
				}
				return $data;
			}

			$content    = (array) ($data['candidates'][0]['content'] ?? []);
			$parts      = (array) ($content['parts'] ?? []);
			$turn_index = count($contents) - $offset; // where this model turn lands in the state
			$text       = '';
			$calls      = [];
			foreach ($parts as $part_index => &$part) {
				if (isset($part['text'])) {
					$text .= (string) $part['text'];
				}
				if (isset($part['functionCall']['name'])) {
					$args    = is_array($part['functionCall']['args'] ?? null) ? $part['functionCall']['args'] : [];
					$calls[] = [
						'id'   => self::google_call_id($turn_index, (int) $part_index),
						'name' => (string) $part['functionCall']['name'],
						'args' => $args,
					];
					// Empty args decode to [] and re-encode as a JSON list, which
					// the API rejects on echo-back; it must stay an object.
					$part['functionCall']['args'] = $args ? $args : (object) [];
				}
			}
			unset($part);

			if (!$calls) {
				if ('' === $text) {
					return new WP_Error('ai_empty', __('The AI returned an empty response.', 'adminify'), ['status' => 502]);
				}
				return ['reply' => $text];
			}

			// Echo the model turn back verbatim (parts may carry thought
			// signatures Gemini expects to see again).
			$contents[] = ['role' => 'model', 'parts' => $parts];

			$responses = [];
			$writes    = [];
			foreach ($calls as $call) {
				if (Tools::needs_approval($call['name'])) {
					$writes[] = $call;
					continue;
				}
				$result      = Tools::execute($call['name'], $call['args']);
				$payload     = is_wp_error($result) ? ['error' => $result->get_error_message()] : $result;
				$responses[] = self::google_response_part($call['name'], $payload);
			}

			if (count($writes) > 1) {
				foreach ($writes as $call) {
					$responses[] = self::google_response_part($call['name'], ['error' => 'Request one action at a time so it can be approved individually.']);
				}
				$writes = [];
			}

			if ($responses) {
				$contents[] = ['role' => 'user', 'parts' => $responses];
			}

			if (!$writes) {
				continue;
			}

			$call = $writes[0];
			return [
				'pending' => [
					'id'      => $call['id'],
					'name'    => $call['name'],
					'args'    => $call['args'],
					'summary' => Tools::describe($call['name'], $call['args']),
				],
				'state'   => array_slice($contents, $offset),
			];
		}

		return new WP_Error('ai_loop_limit', __('The assistant used too many steps for one request, try a narrower question.', 'adminify'), ['status' => 502]);
	}

	/** Position-derived id for a Gemini function call: model turn + part. */
	private static function google_call_id(int $turn_index, int $part_index): string
	{
		return 'g' . $turn_index . '_' . $part_index;
	}

	/** @param array<string, mixed> $payload */
	private static function google_response_part(string $name, array $payload): array
	{
		return [
			'functionResponse' => [
				'name'     => $name,
				'response' => ['result' => $payload], // must be an object; tool results may be lists.
			],
		];
	}

	/**
	 * Gemini counterpart of sanitize_state(): rebuild the echoed contents from
	 * whitelisted fields only, and index the write calls still unanswered.
	 *
	 * @return array{contents: array, pending_by_id: array<string, array{name: string, args: array}>}|WP_Error
	 */
	private static function sanitize_google_state(array $state)
	{
		$contents = [];
		$writes   = []; // id => {name, args, key}
		$resolved = []; // "turn:name" => true

		if (count($state) > 40) {
			return new WP_Error('ai_bad_state', 'State too large.', ['status' => 400]);
		}

		foreach (array_values($state) as $turn_index => $item) {
			if (!is_array($item) || !in_array($item['role'] ?? '', ['model', 'user'], true)) {
				return new WP_Error('ai_bad_state', 'Malformed state.', ['status' => 400]);
			}

			$parts = [];
			foreach (array_values((array) ($item['parts'] ?? [])) as $part_index => $part) {
				if (!is_array($part)) {
					continue;
				}
				if (isset($part['text'])) {
					$parts[] = ['text' => (string) $part['text']];
				} elseif ('model' === $item['role'] && isset($part['functionCall']['name'])) {
					$name = (string) $part['functionCall']['name'];
					$args = is_array($part['functionCall']['args'] ?? null) ? $part['functionCall']['args'] : [];
					$safe = ['functionCall' => ['name' => $name, 'args' => $args ? $args : (object) []]];
					if (isset($part['thoughtSignature']) && is_string($part['thoughtSignature'])) {
						$safe['thoughtSignature'] = $part['thoughtSignature'];
					}
					$parts[] = $safe;
					if (Tools::needs_approval($name)) {
						$writes[self::google_call_id($turn_index, $part_index)] = [
							'name' => $name,
							'args' => $args,
							'key'  => $turn_index . ':' . $name,
						];
					}
				} elseif ('user' === $item['role'] && isset($part['functionResponse']['name'])) {
					$name    = (string) $part['functionResponse']['name'];
					$parts[] = [
						'functionResponse' => [
							'name'     => $name,
							'response' => (array) ($part['functionResponse']['response'] ?? []),
						],
					];
					// A response answers the call of the same name in the model
					// turn right before it.
					$resolved[($turn_index - 1) . ':' . $name] = true;
				}
			}
			$contents[] = ['role' => $item['role'], 'parts' => $parts];
		}

		$pending_by_id = [];
		foreach ($writes as $id => $write) {
			if (empty($resolved[$write['key']])) {
				$pending_by_id[$id] = ['name' => $write['name'], 'args' => $write['args']];
			}
		}

		return ['contents' => $contents, 'pending_by_id' => $pending_by_id];
	}

	/* provider requests */

	/** @return array<string, mixed>|WP_Error */
	private static function call_anthropic(string $api_key, string $model, string $system, array $convo)
	{
		$tools = [];
		foreach (Tools::available() as $name => $def) {
			$tools[] = [
				'name'         => $name,
				'description'  => $def['description'],
				'input_schema' => [
					'type'       => 'object',
					'properties' => $def['params'],
					'required'   => $def['required'],
				],
			];
		}

		$response = wp_remote_post('https://api.anthropic.com/v1/messages', [ // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
			'timeout' => ProviderClient::TIMEOUT,
			'headers' => [
				'Content-Type'      => 'application/json',
				'x-api-key'         => $api_key,
				'anthropic-version' => '2023-06-01',
			],
			'body'    => wp_json_encode([
				'model'      => $model,
				'max_tokens' => ProviderClient::MAX_TOKENS,
				'system'     => $system,
				'messages'   => $convo,
				'tools'      => $tools,
			]),
		]);

		return ProviderClient::unwrap($response, 'Anthropic');
	}

	/** @return array<string, mixed>|WP_Error */
	private static function call_openai(string $provider, string $api_key, string $model, array $convo)
	{
		$tools = [];
		foreach (Tools::available() as $name => $def) {
			$tools[] = [
				'type'     => 'function',
				'function' => [
					'name'        => $name,
					'description' => $def['description'],
					'parameters'  => [
						'type'       => 'object',
						'properties' => $def['params'],
						'required'   => $def['required'],
					],
				],
			];
		}

		$labels   = ['openai' => 'OpenAI', 'deepseek' => 'DeepSeek', 'xai' => 'xAI', 'openrouter' => 'OpenRouter'];
		$response = wp_remote_post(ProviderClient::OPENAI_COMPATIBLE[$provider], [
			'timeout' => ProviderClient::TIMEOUT,
			'headers' => [
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $api_key,
			],
			'body'    => wp_json_encode([
				'model'      => $model,
				'messages'   => $convo,
				'max_tokens' => ProviderClient::MAX_TOKENS,
				'tools'      => $tools,
			]),
		]);

		return ProviderClient::unwrap($response, $labels[$provider] ?? $provider);
	}

	/* response parsing */

	/**
	 * @return array{text: string, tool_calls: array<int, array{id: string, name: string, args: array}>, assistant_message: array}
	 */
	private static function parse_anthropic(array $data): array
	{
		$text  = '';
		$calls = [];
		$blocks = (array) ($data['content'] ?? []);
		foreach ($blocks as $block) {
			if (('text' === ($block['type'] ?? '')) && isset($block['text'])) {
				$text .= (string) $block['text'];
			}
			if ('tool_use' === ($block['type'] ?? '')) {
				$calls[] = [
					'id'   => (string) $block['id'],
					'name' => (string) $block['name'],
					'args' => is_array($block['input'] ?? null) ? $block['input'] : [],
				];
			}
		}
		return [
			'text'              => $text,
			'tool_calls'        => $calls,
			'assistant_message' => ['role' => 'assistant', 'content' => $blocks],
		];
	}

	/**
	 * @return array{text: string, tool_calls: array<int, array{id: string, name: string, args: array}>, assistant_message: array}
	 */
	private static function parse_openai(array $data): array
	{
		$message = (array) ($data['choices'][0]['message'] ?? []);
		$calls   = [];
		foreach ((array) ($message['tool_calls'] ?? []) as $call) {
			$args = json_decode((string) ($call['function']['arguments'] ?? '{}'), true);
			$calls[] = [
				'id'   => (string) ($call['id'] ?? ''),
				'name' => (string) ($call['function']['name'] ?? ''),
				'args' => is_array($args) ? $args : [],
			];
		}
		return [
			'text'              => (string) ($message['content'] ?? ''),
			'tool_calls'        => $calls,
			'assistant_message' => $message ? $message : ['role' => 'assistant', 'content' => ''],
		];
	}

	/* state plumbing */

	/** The tool-exchange blocks added after the plain user/assistant turns. */
	private static function state_since_messages(array $convo, int $message_count, bool $anthropic): array
	{
		// OpenAI convo starts with the injected system message.
		$offset = $anthropic ? $message_count : $message_count + 1;
		return array_slice($convo, $offset);
	}

	/**
	 * Re-validate a client-echoed tool exchange and index the write calls still awaiting a result.
	 * run() executes only the approved id, so reordering or tampering cannot run another action.
	 *
	 * @return array{blocks: array, pending_by_id: array<string, array{name: string, args: array}>}|WP_Error
	 */
	private static function sanitize_state(array $state, bool $anthropic)
	{
		$blocks   = [];
		$writes   = []; // id => {name, args}
		$resolved = []; // id => true

		// Bound the replay — an authenticated admin should not be able to
		// push an unbounded exchange back through a provider request.
		if (count($state) > 40) {
			return new WP_Error('ai_bad_state', 'State too large.', ['status' => 400]);
		}

		foreach ($state as $item) {
			if (!is_array($item) || empty($item['role'])) {
				return new WP_Error('ai_bad_state', 'Malformed state.', ['status' => 400]);
			}

			if ($anthropic) {
				$content = [];
				foreach ((array) ($item['content'] ?? []) as $block) {
					$type = (string) ($block['type'] ?? '');
					if ('text' === $type) {
						$content[] = ['type' => 'text', 'text' => (string) ($block['text'] ?? '')];
					} elseif ('tool_use' === $type) {
						$id   = (string) ($block['id'] ?? '');
						$name = (string) ($block['name'] ?? '');
						$args = is_array($block['input'] ?? null) ? $block['input'] : [];
						$content[] = ['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $args];
						if ('' !== $id && Tools::needs_approval($name)) {
							$writes[$id] = ['name' => $name, 'args' => $args];
						}
					} elseif ('tool_result' === $type) {
						$rid       = (string) ($block['tool_use_id'] ?? '');
						$content[] = ['type' => 'tool_result', 'tool_use_id' => $rid, 'content' => (string) ($block['content'] ?? '')];
						if ('' !== $rid) {
							$resolved[$rid] = true;
						}
					}
				}
				$blocks[] = ['role' => 'assistant' === $item['role'] ? 'assistant' : 'user', 'content' => $content];
				continue;
			}

			// OpenAI-compatible shapes.
			if ('assistant' === $item['role']) {
				$message = ['role' => 'assistant', 'content' => (string) ($item['content'] ?? '')];
				$calls   = [];
				foreach ((array) ($item['tool_calls'] ?? []) as $call) {
					$id       = (string) ($call['id'] ?? '');
					$name     = (string) ($call['function']['name'] ?? '');
					$args_raw = (string) ($call['function']['arguments'] ?? '{}');
					$args     = json_decode($args_raw, true);
					$calls[]  = ['id' => $id, 'type' => 'function', 'function' => ['name' => $name, 'arguments' => $args_raw]];
					if ('' !== $id && Tools::needs_approval($name)) {
						$writes[$id] = ['name' => $name, 'args' => is_array($args) ? $args : []];
					}
				}
				if ($calls) {
					$message['tool_calls'] = $calls;
				}
				$blocks[] = $message;
			} elseif ('tool' === $item['role']) {
				$rid      = (string) ($item['tool_call_id'] ?? '');
				$blocks[] = ['role' => 'tool', 'tool_call_id' => $rid, 'content' => (string) ($item['content'] ?? '')];
				if ('' !== $rid) {
					$resolved[$rid] = true;
				}
			} else {
				return new WP_Error('ai_bad_state', 'Unexpected role in state.', ['status' => 400]);
			}
		}

		// Approvable = write tool_uses with no result yet.
		$pending_by_id = array_diff_key($writes, $resolved);

		return ['blocks' => $blocks, 'pending_by_id' => $pending_by_id];
	}

	/** @return array<string, mixed> */
	private static function tool_result_message(bool $anthropic, string $call_id, string $json)
	{
		if ($anthropic) {
			return [
				'role'    => 'user',
				'content' => [['type' => 'tool_result', 'tool_use_id' => $call_id, 'content' => $json]],
			];
		}
		return ['role' => 'tool', 'tool_call_id' => $call_id, 'content' => $json];
	}
}
