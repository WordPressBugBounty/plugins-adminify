<?php
/**
 * HTTP client for the AI providers.
 *
 * @package PXLBSAdminify\Inc\Admin\ApiKeys
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\ApiKeys\Clients;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\AiModels;
use PXLBSAdminify\Inc\Admin\ApiKeys\ApiKeys;
use WP_Error;

/**
 * One completion call to the active provider with the owner's key; OpenAI, DeepSeek and xAI share one shape.
 * No streaming: the widget shows a typing indicator and gets the full reply at once.
 */
class ProviderClient
{
	const TIMEOUT = 90;

	/** Reply cap, applied to every provider. */
	const MAX_TOKENS = 2048;

	/** OpenAI-compatible chat-completions hosts. */
	const OPENAI_COMPATIBLE = [
		'openai'     => 'https://api.openai.com/v1/chat/completions', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
		'deepseek'   => 'https://api.deepseek.com/chat/completions', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
		'xai'        => 'https://api.x.ai/v1/chat/completions', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
		'openrouter' => 'https://openrouter.ai/api/v1/chat/completions', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
	];

	/** Providers that can be shown an image. DeepSeek cannot. */
	const VISION = ['openai', 'anthropic', 'google', 'xai', 'openrouter'];

	/**
	 * Ask the active provider about one image, reusing chat()'s transport with a per-provider image part.
	 * The image is sent as data, since a private or local site has no URL the provider could fetch.
	 *
	 * @param string $system  System prompt.
	 * @param string $prompt  What to ask about the image.
	 * @param string $base64  The image, base64 encoded.
	 * @param string $mime    Its mime type, e.g. image/jpeg.
	 * @param string $detail   'low' or 'high'; OpenAI only, and what it costs.
	 * @param string $provider Whose key to use.
	 * @param string $model    Which model; '' for the provider's first.
	 * @return string|WP_Error The reply, or why there is none.
	 */
	public static function look(string $system, string $prompt, string $base64, string $mime, string $detail, string $provider, string $model = '')
	{
		$api_key = ApiKeys::get($provider);

		if ('' === $api_key) {
			return new WP_Error('ai_not_configured', __('No API key for the chosen provider. Add one under Adminify Settings › API Keys.', 'adminify'), ['status' => 409]);
		}

		if (!in_array($provider, self::VISION, true)) {
			return new WP_Error(
				'ai_no_vision',
				sprintf(
					/* translators: %s: the provider's name, e.g. DeepSeek. */
					__('%s cannot be shown an image. Choose another provider.', 'adminify'),
					ucfirst($provider)
				),
				['status' => 409]
			);
		}

		$model = '' !== $model ? $model : self::default_model($provider);

		if ('anthropic' === $provider) {
			return self::anthropic($api_key, $model, $system, [[
				'role'    => 'user',
				'content' => [
					['type' => 'text', 'text' => $prompt],
					[
						'type'   => 'image',
						'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $base64],
					],
				],
			]]);
		}

		if ('google' === $provider) {
			return self::google($api_key, $model, $system, [[
				'role'    => 'user',
				'content' => [
					['text' => $prompt],
					['inline_data' => ['mime_type' => $mime, 'data' => $base64]],
				],
			]]);
		}

		return self::openai_compatible($provider, $api_key, $model, $system, [[
			'role'    => 'user',
			'content' => [
				['type' => 'text', 'text' => $prompt],
				[
					'type'      => 'image_url',
					'image_url' => [
						'url'    => 'data:' . $mime . ';base64,' . $base64,
						'detail' => 'high' === $detail ? 'high' : 'low',
					],
				],
			],
		]]);
	}

	/**
	 * Run one chat turn.
	 *
	 * @param string                                            $provider Whose key to use.
	 * @param string                                            $model    Which model; '' for the provider's first.
	 * @param string                                            $system   System prompt.
	 * @param array<int, array{role: string, content: string}>  $messages Conversation, oldest first.
	 * @return string|WP_Error Assistant reply text.
	 */
	public static function chat(string $provider, string $model, string $system, array $messages)
	{
		$api_key = ApiKeys::get($provider);

		if ('' === $api_key) {
			return new WP_Error('ai_not_configured', __('No API key for the chosen provider. Add one under Adminify Settings › API Keys.', 'adminify'), ['status' => 409]);
		}

		$model = '' !== $model ? $model : self::default_model($provider);

		if ('anthropic' === $provider) {
			return self::anthropic($api_key, $model, $system, $messages);
		}
		if ('google' === $provider) {
			return self::google($api_key, $model, $system, $messages);
		}
		return self::openai_compatible($provider, $api_key, $model, $system, $messages);
	}

	/** A provider's first listed text model. */
	private static function default_model(string $provider): string
	{
		return (string) array_key_first(AiModels::models()['text'][$provider] ?? []);
	}

	/**
	 * Verify a key works: one tiny completion against the provider.
	 *
	 * @param string $provider Provider id.
	 * @param string $api_key  Key to test (may be a not-yet-saved one).
	 * @param string $model    Model to test with.
	 * @return true|WP_Error
	 */
	public static function test(string $provider, string $api_key, string $model)
	{
		$system   = 'You are a connection test. Reply with exactly: OK';
		$messages = [['role' => 'user', 'content' => 'ping']];

		if ('anthropic' === $provider) {
			$reply = self::anthropic($api_key, $model, $system, $messages);
		} elseif ('google' === $provider) {
			$reply = self::google($api_key, $model, $system, $messages);
		} elseif (isset(self::OPENAI_COMPATIBLE[$provider])) {
			$reply = self::openai_compatible($provider, $api_key, $model, $system, $messages);
		} else {
			return new WP_Error('ai_bad_provider', __('Unknown provider.', 'adminify'), ['status' => 400]);
		}

		return is_wp_error($reply) ? $reply : true;
	}

	/**
	 * @param array<int, array{role: string, content: string}> $messages
	 * @return string|WP_Error
	 */
	private static function anthropic(string $api_key, string $model, string $system, array $messages)
	{
		$response = wp_remote_post(
			'https://api.anthropic.com/v1/messages', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
			[
				'timeout' => self::TIMEOUT,
				'headers' => [
					'Content-Type'      => 'application/json',
					'x-api-key'         => $api_key,
					'anthropic-version' => '2023-06-01',
				],
				'body'    => wp_json_encode([
					'model'      => $model,
					'max_tokens' => self::MAX_TOKENS,
					'system'     => $system,
					'messages'   => $messages,
				]),
			]
		);

		$data = self::unwrap($response, 'Anthropic');
		if (is_wp_error($data)) {
			return $data;
		}

		$text = '';
		foreach ((array) ($data['content'] ?? []) as $block) {
			if (isset($block['type']) && 'text' === $block['type']) {
				$text .= (string) $block['text'];
			}
		}

		return self::text_or_error($text);
	}

	/**
	 * Google Gemini generateContent.
	 *
	 * @param array<int, array{role: string, content: string}> $messages
	 * @return string|WP_Error
	 */
	private static function google(string $api_key, string $model, string $system, array $messages)
	{
		$contents = [];
		foreach ($messages as $message) {
			$contents[] = [
				'role'  => 'assistant' === $message['role'] ? 'model' : 'user',
				// Already parts (an image turn from look()); otherwise the text.
				'parts' => is_array($message['content'])
					? $message['content']
					: [['text' => $message['content']]],
			];
		}

		$response = wp_remote_post(
			'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent', // phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- the site's own key, on any WordPress version.
			[
				'timeout' => self::TIMEOUT,
				'headers' => [
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $api_key,
				],
				'body'    => wp_json_encode([
					'system_instruction' => ['parts' => [['text' => $system]]],
					'contents'           => $contents,
					'generationConfig'   => ['maxOutputTokens' => self::MAX_TOKENS],
				]),
			]
		);

		$data = self::unwrap($response, 'Google');
		if (is_wp_error($data)) {
			return $data;
		}

		$text = '';
		foreach ((array) ($data['candidates'][0]['content']['parts'] ?? []) as $part) {
			if (isset($part['text'])) {
				$text .= (string) $part['text'];
			}
		}

		return self::text_or_error($text);
	}

	/**
	 * OpenAI, DeepSeek and xAI — same request/response shape.
	 *
	 * @param array<int, array{role: string, content: string}> $messages
	 * @return string|WP_Error
	 */
	private static function openai_compatible(string $provider, string $api_key, string $model, string $system, array $messages)
	{
		array_unshift($messages, ['role' => 'system', 'content' => $system]);

		$response = wp_remote_post(
			self::OPENAI_COMPATIBLE[$provider],
			[
				'timeout' => self::TIMEOUT,
				'headers' => [
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $api_key,
				],
				'body'    => wp_json_encode([
					'model'      => $model,
					'messages'   => $messages,
					'max_tokens' => self::MAX_TOKENS,
				]),
			]
		);

		$labels = ['openai' => 'OpenAI', 'deepseek' => 'DeepSeek', 'xai' => 'xAI', 'openrouter' => 'OpenRouter'];
		$data   = self::unwrap($response, $labels[$provider] ?? $provider);
		if (is_wp_error($data)) {
			return $data;
		}

		return self::text_or_error((string) ($data['choices'][0]['message']['content'] ?? ''));
	}

	/** @return string|WP_Error */
	private static function text_or_error(string $text)
	{
		return '' !== $text ? $text : new WP_Error('ai_empty', __('The AI returned an empty response.', 'adminify'), ['status' => 502]);
	}

	/**
	 * Shared transport/error handling. Public: AgentLoop reuses it for its
	 * tool-enabled requests.
	 *
	 * @param array|WP_Error $response wp_remote_post() result.
	 * @return array<string, mixed>|WP_Error Decoded body.
	 */
	public static function unwrap($response, string $provider_label)
	{
		if (is_wp_error($response)) {
			return new WP_Error('ai_transport', $response->get_error_message(), ['status' => 502]);
		}

		$code = (int) wp_remote_retrieve_response_code($response);
		$data = json_decode((string) wp_remote_retrieve_body($response), true);

		if ($code >= 400 || !is_array($data)) {
			$detail = '';
			if (is_array($data)) {
				// All five providers put a human message at error.message.
				$detail = (string) ($data['error']['message'] ?? '');
			}
			if ('' === $detail) {
				$detail = sprintf(
					/* translators: 1: provider name, 2: HTTP status code. */
					__('%1$s request failed with status %2$d.', 'adminify'),
					$provider_label,
					$code
				);
			}
			// `upstream` carries the provider's own status, so a caller can tell a
			// transient refusal (429 / 503) from a hard one.
			return new WP_Error('ai_provider', $detail, ['status' => 502, 'upstream' => $code]);
		}

		return $data;
	}
}
