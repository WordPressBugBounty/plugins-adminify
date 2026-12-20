<?php
/**
 * AI Assistant REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Controllers;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\AgentLoop;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\AssistantSettings;
use PXLBSAdminify\Inc\Admin\ApiKeys\AiModels;
use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ClaudeCliClient;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\CliSiteTools;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\ContextCollector;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\HistoryStore;
use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ProviderClient;
use WP_REST_Request;

/**
 * GET/POST /adminify/v2/ai/settings and POST /adminify/v2/ai/chat, registered only while on.
 */
class AssistantController extends BaseController
{
	/** Most history turns a single request may carry. */
	const MAX_MESSAGES = 24;

	/** Longest accepted message body, in characters. */
	const MAX_MESSAGE_LENGTH = 8000;

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void
	{
		register_rest_route(
			$this->namespace(),
			'/ai/settings',
			[
				[
					'methods'             => 'GET',
					'callback'            => [$this, 'get_settings'],
					'permission_callback' => [$this, 'permission_check'],
				],
				[
					'methods'             => 'POST',
					'callback'            => [$this, 'update_settings'],
					'permission_callback' => [$this, 'permission_check'],
				],
			]
		);

		// Off, only the settings route answers: enough to switch it back on.
		if (!AssistantSettings::is_enabled()) {
			return;
		}

		register_rest_route(
			$this->namespace(),
			'/ai/chat',
			[
				'methods'             => 'POST',
				'callback'            => [$this, 'chat'],
				'permission_callback' => [$this, 'permission_check'],
			]
		);

		register_rest_route(
			$this->namespace(),
			'/ai/test',
			[
				'methods'             => 'POST',
				'callback'            => [$this, 'test_connection'],
				'permission_callback' => [$this, 'permission_check'],
			]
		);

		register_rest_route(
			$this->namespace(),
			'/ai/conversations',
			[
				[
					'methods'             => 'GET',
					'callback'            => [$this, 'get_conversations'],
					'permission_callback' => [$this, 'permission_check'],
				],
				[
					'methods'             => 'POST',
					'callback'            => [$this, 'save_conversations'],
					'permission_callback' => [$this, 'permission_check'],
				],
			]
		);
	}

	/** The signed-in user's saved conversations (file-backed, cross-device). */
	public function get_conversations()
	{
		return $this->respond(['conversations' => HistoryStore::load(get_current_user_id())]);
	}

	/**
	 * Replace the signed-in user's conversation list. The widget sends the whole
	 * reconciled list; the store sanitizes and caps it, then echoes it back.
	 */
	public function save_conversations(WP_REST_Request $request)
	{
		$conversations = $request->get_param('conversations');
		if (!is_array($conversations)) {
			return new \WP_Error('ai_bad_request', __('Expected a conversations array.', 'adminify'), ['status' => 400]);
		}
		// Reject an absurd payload outright (the store also caps, but fail fast).
		if (count($conversations) > 500) {
			return new \WP_Error('ai_too_many', __('Too many conversations.', 'adminify'), ['status' => 413]);
		}

		$deleted = $request->get_param('deleted');
		$deleted = is_array($deleted) ? array_slice($deleted, 0, 500) : [];
		$replace = rest_sanitize_boolean($request->get_param('replace'));

		// A signed-in user only ever writes their OWN history — the file is keyed
		// to the current user id, never a client-supplied one.
		$saved = HistoryStore::save(get_current_user_id(), $conversations, $deleted, $replace);
		if (is_wp_error($saved)) {
			return $saved;
		}
		return $this->respond(['conversations' => $saved]);
	}

	/**
	 * Try one tiny completion to verify a key: the pasted one if given, else the stored one.
	 */
	public function test_connection(WP_REST_Request $request)
	{
		$settings = AssistantSettings::instance();

		// CLI (subscription) transport: the binary and token set up on Settings › API Keys.
		if ('claude_cli' === sanitize_key((string) $request->get_param('transport'))) {
			if (!$settings->cli_available()) {
				return new \WP_Error('ai_cli_missing', __('No Claude Code CLI found on this server.', 'adminify'), ['status' => 409]);
			}
			$result = ClaudeCliClient::from_settings()->with_model($settings->cli_model())->test();
			if (is_wp_error($result)) {
				return $result;
			}
			return $this->respond([
				'ok'      => true,
				'message' => __('Connected, Claude replied over your subscription.', 'adminify'),
			]);
		}

		$provider = sanitize_key((string) $request->get_param('provider'));
		if (!isset(AssistantSettings::providers()[$provider])) {
			return new \WP_Error('ai_bad_provider', __('Unknown provider.', 'adminify'), ['status' => 400]);
		}

		$api_key = trim(sanitize_text_field((string) $request->get_param('api_key')));
		if ('' === $api_key) {
			$api_key = $settings->api_key($provider);
		}
		if ('' === $api_key) {
			return new \WP_Error('ai_no_key', __('No API key for this provider, add one under Settings › API Keys.', 'adminify'), ['status' => 400]);
		}

		$model = trim(sanitize_text_field((string) $request->get_param('model')));
		if ('' === $model) {
			$model = $settings->model($provider);
		}

		$result = ProviderClient::test($provider, $api_key, $model);
		if (is_wp_error($result)) {
			return $result;
		}

		return $this->respond([
			'ok'      => true,
			/* translators: %s: model id. */
			'message' => sprintf(__('Connected, %s replied.', 'adminify'), $model),
		]);
	}

	/** Settings for the panel — keys themselves never leave the server. */
	public function get_settings()
	{
		$settings   = AssistantSettings::instance();
		$configured = $settings->configured_providers();

		$providers = [];
		foreach (AssistantSettings::providers() as $id => $meta) {
			$providers[] = [
				'id'            => $id,
				'label'         => $meta['label'],
				'keys_url'      => $meta['keys_url'],
				'default_model' => $meta['model'],
				'models'        => $meta['models'],
				'model'         => $settings->model($id),
				'has_api_key'   => !empty($configured[$id]),
			];
		}

		return $this->respond([
			'transport'           => $settings->transport(),
			'provider'            => $settings->provider(),
			'providers'           => $providers,
			// The shared provider and model list, the subscription included.
			'catalog'             => AiModels::catalog('text'),
			'is_configured'       => $settings->is_configured(),
			'cli'                 => [
				'available'    => $settings->cli_available(),
				'model'        => (string) ($settings->get('cli_model') ?: 'default'),
				'models'       => AssistantSettings::cli_models(),
				'use_tools'    => (bool) $settings->get('cli_use_tools'),
				'allow_writes' => (bool) $settings->get('cli_allow_writes'),
			],
			'enabled'             => AssistantSettings::is_enabled(),
			'share_site_context'  => (bool) $settings->get('share_site_context'),
			'share_page_data'     => (bool) $settings->get('share_page_data'),
			'custom_instructions' => $settings->get('custom_instructions'),
		]);
	}

	/**
	 * Save settings. Only known fields are accepted; keys are saved on
	 * Settings › API Keys.
	 */
	public function update_settings(WP_REST_Request $request)
	{
		$data = [];

		if (null !== $request->get_param('transport')) {
			$transport         = sanitize_key((string) $request->get_param('transport'));
			$data['transport'] = 'claude_cli' === $transport ? 'claude_cli' : 'api';
		}
		if (null !== $request->get_param('cli_model')) {
			$data['cli_model'] = sanitize_text_field((string) $request->get_param('cli_model'));
		}
		if (null !== $request->get_param('cli_use_tools')) {
			$data['cli_use_tools'] = rest_sanitize_boolean($request->get_param('cli_use_tools'));
		}
		if (null !== $request->get_param('cli_allow_writes')) {
			$data['cli_allow_writes'] = rest_sanitize_boolean($request->get_param('cli_allow_writes'));
		}

		if (null !== $request->get_param('provider')) {
			$provider = sanitize_key((string) $request->get_param('provider'));
			if (isset(AssistantSettings::providers()[$provider])) {
				$data['provider'] = $provider;
			}
		}
		if (is_array($request->get_param('models'))) {
			$models = [];
			foreach ($request->get_param('models') as $provider => $model) {
				if (is_scalar($model)) {
					$models[sanitize_key((string) $provider)] = sanitize_text_field((string) $model);
				}
			}
			$data['models'] = $models;
		}
		if (null !== $request->get_param('enabled')) {
			$data['enabled'] = rest_sanitize_boolean($request->get_param('enabled'));
		}
		if (null !== $request->get_param('share_site_context')) {
			$data['share_site_context'] = rest_sanitize_boolean($request->get_param('share_site_context'));
		}
		if (null !== $request->get_param('share_page_data')) {
			$data['share_page_data'] = rest_sanitize_boolean($request->get_param('share_page_data'));
		}
		if (null !== $request->get_param('custom_instructions')) {
			$data['custom_instructions'] = sanitize_textarea_field((string) $request->get_param('custom_instructions'));
		}

		$result = AssistantSettings::instance()->update($data);
		if (is_wp_error($result)) {
			return $result;
		}

		return $this->get_settings();
	}

	/** One chat turn: history in, assistant reply out. */
	public function chat(WP_REST_Request $request)
	{
		$messages = $this->sanitize_messages((array) $request->get_param('messages'));
		if (!$messages) {
			return new \WP_Error('ai_bad_request', __('No message to send.', 'adminify'), ['status' => 400]);
		}

		$screen = [];
		foreach ((array) $request->get_param('screen') as $key => $value) {
			if (in_array($key, ['id', 'base', 'title', 'url'], true) && is_scalar($value)) {
				$screen[$key] = sanitize_text_field((string) $value);
			}
		}
		// Admin URLs carry nonces and search terms in the query string — the
		// model only needs the path to know where the user is.
		if (!empty($screen['url'])) {
			$screen['url'] = strtok($screen['url'], '?');
		}

		$page_data = sanitize_textarea_field((string) $request->get_param('page_data'));

		// Continuation of a halted write: `state` (re-validated in AgentLoop) plus the user's decision.
		$state = is_array($request->get_param('state')) ? $request->get_param('state') : [];
		if (count($state) > 40) {
			return new \WP_Error('ai_bad_state', __('Conversation state too large.', 'adminify'), ['status' => 400]);
		}
		$decision = null;
		if (is_array($request->get_param('decision'))) {
			$raw      = $request->get_param('decision');
			$decision = [
				'approve' => rest_sanitize_boolean($raw['approve'] ?? false),
				'id'      => sanitize_text_field((string) ($raw['id'] ?? '')),
			];
		}

		$system = ContextCollector::system_prompt($screen, $page_data);

		// Claude CLI transport: Claude Code runs its own loop over an MCP stdio server.
		// Write tools only when enabled, since headless mode has no approval card.
		$settings = AssistantSettings::instance();
		if ('claude_cli' === $settings->transport()) {
			$client = ClaudeCliClient::from_settings()->with_model($settings->cli_model());
			if ($settings->get('cli_use_tools')) {
				CliSiteTools::attach($client, get_current_user_id(), (bool) $settings->get('cli_allow_writes'));
			}
			$reply = $client->chat($system, $messages);
			if (is_wp_error($reply)) {
				return $reply;
			}
			return $this->respond(['reply' => $reply, 'transport' => 'claude_cli']);
		}

		$result = AgentLoop::run($system, $messages, $state, $decision);

		if (is_wp_error($result)) {
			return $result;
		}

		return $this->respond($result);
	}

	/**
	 * Keep only well-formed user/assistant turns, newest MAX_MESSAGES of them.
	 *
	 * @param array<int, mixed> $raw Messages from the widget.
	 * @return array<int, array{role: string, content: string}>
	 */
	private function sanitize_messages(array $raw): array
	{
		$messages = [];
		foreach ($raw as $message) {
			if (!is_array($message) || !isset($message['content']) || !is_scalar($message['content'])) {
				continue;
			}
			$role = isset($message['role']) ? (string) $message['role'] : '';
			if (!in_array($role, ['user', 'assistant'], true)) {
				continue;
			}
			$content = sanitize_textarea_field((string) $message['content']);
			if ('' === trim($content)) {
				continue;
			}
			$messages[] = [
				'role'    => $role,
				'content' => mb_substr($content, 0, self::MAX_MESSAGE_LENGTH),
			];
		}

		return array_slice($messages, -self::MAX_MESSAGES);
	}
}
